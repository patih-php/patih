<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Outranking;
use Patih\Domain\Ranking;
use Patih\Domain\Result;
use Patih\Domain\Weights;
use Patih\Exception\InvalidMatrix;
use Patih\Normalization\Vector;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/**
 * ELECTRE I (Roy 1968) in the form used by Indonesian SPK texts: vector-normalized weighted matrix,
 * concordance index c_kl = Σ w_j over criteria where k is at least as good as l, discordance index
 * d_kl = largest weighted gap on the discordant criteria ÷ largest weighted gap overall, thresholds = the mean of
 * the off-diagonal entries (override with the constructor), k outranks l when c_kl ≥ c̄ and d_kl ≤ d̄.
 *
 * ELECTRE produces a partial order, not scores: `Result::scores()` is null, `isCompleteRanking()` is false and
 * `outranking()` holds the dominance relation and the kernel (alternatives nothing outranks). Ranks are
 * 1 + the number of alternatives that outrank the alternative. Values on a threshold are treated as meeting it
 * (1e-12 tolerance). A cyclic relation can leave the kernel empty.
 */
final class ElectreI extends AbstractMethod
{
    private const EPSILON = 1e-12;

    public function __construct(
        private readonly ?float $concordanceThreshold = null,
        private readonly ?float $discordanceThreshold = null,
    ) {}

    protected function conclude(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): Result
    {
        $alternatives = $numeric->alternatives;
        if (count($alternatives) < 2) {
            throw new InvalidMatrix('ELECTRE I needs at least two alternatives.');
        }

        $r = $this->normalizeAll($matrix, $numeric, new Vector(), $trace);
        $v = $r;
        foreach ($matrix->criteria as $criterion) {
            $w = $weights->get($criterion->code);
            $v = $v->withColumn($criterion->code, array_map(static fn(float $x): float => $x * $w, $r->column($criterion->code)));
        }
        $v = $trace->roundMatrix($v);
        $trace->recordMatrix('matrix.weighted', $v);

        $concordance = [];
        $discordance = [];
        foreach ($alternatives as $k) {
            foreach ($alternatives as $l) {
                if ($k === $l) {
                    continue;
                }
                $c = 0.0;
                $maxDiscordant = 0.0;
                $maxGap = 0.0;
                foreach ($matrix->criteria as $criterion) {
                    $diff = $v->get($k, $criterion->code) - $v->get($l, $criterion->code);
                    $gap = abs($diff);
                    $maxGap = max($maxGap, $gap);
                    $concordant = $criterion->isBenefit() ? $diff >= 0.0 : $diff <= 0.0;
                    if ($concordant) {
                        $c += $weights->get($criterion->code);
                    } else {
                        $maxDiscordant = max($maxDiscordant, $gap);
                    }
                }
                $concordance[$k][$l] = $trace->round($c);
                $discordance[$k][$l] = $trace->round($maxGap == 0.0 ? 0.0 : $maxDiscordant / $maxGap);
            }
        }
        $trace->record(new Step('electre.concordance', $alternatives, $this->square($alternatives, $concordance)));
        $trace->record(new Step('electre.discordance', $alternatives, $this->square($alternatives, $discordance)));

        $cBar = $this->concordanceThreshold ?? $trace->round($this->offDiagonalMean($concordance));
        $dBar = $this->discordanceThreshold ?? $trace->round($this->offDiagonalMean($discordance));
        $trace->record(new Step('electre.thresholds', [], [], ['meta.c_threshold' => $cBar, 'meta.d_threshold' => $dBar]));

        $f = [];
        $g = [];
        $e = [];
        $relation = [];
        foreach ($alternatives as $k) {
            $relation[$k] = [];
            foreach ($alternatives as $l) {
                if ($k === $l) {
                    continue;
                }
                $f[$k][$l] = $concordance[$k][$l] >= $cBar - self::EPSILON ? 1 : 0;
                $g[$k][$l] = $discordance[$k][$l] <= $dBar + self::EPSILON ? 1 : 0;
                $e[$k][$l] = $f[$k][$l] * $g[$k][$l];
                if ($e[$k][$l] === 1) {
                    $relation[$k][] = $l;
                }
            }
        }
        $trace->record(new Step('electre.f', $alternatives, $this->square($alternatives, $f)));
        $trace->record(new Step('electre.g', $alternatives, $this->square($alternatives, $g)));
        $trace->record(new Step('electre.e', $alternatives, $this->square($alternatives, $e)));

        $outranking = new Outranking($relation, []);
        $kernel = array_values(array_filter($alternatives, static fn(string $a): bool => $outranking->dominatedBy($a) === []));
        $outranking = new Outranking($relation, $kernel);
        $trace->record(new Step('electre.kernel', [], [], ['meta.kernel' => implode(', ', $kernel)]));

        $dominated = [];
        foreach ($alternatives as $a) {
            $dominated[$a] = (float) count($outranking->dominatedBy($a));
        }
        $ranking = new Ranking(Ranking::fromScores($dominated, false)->ranks, false);
        $rows = [];
        foreach ($alternatives as $a) {
            $rows[$a] = [$ranking->rankOf($a)];
        }
        $trace->record(new Step('ranking', ['col.rank'], $rows));

        return new Result(null, $ranking, $trace->trace(), $outranking);
    }

    /**
     * @param list<string>                            $codes
     * @param array<string, array<string, int|float>> $values off-diagonal entries only
     * @return array<string, list<int|float|string>>
     */
    private function square(array $codes, array $values): array
    {
        $rows = [];
        foreach ($codes as $k) {
            $rows[$k] = array_map(static fn(string $l): int|float|string => $k === $l ? '-' : $values[$k][$l], $codes);
        }

        return $rows;
    }

    /** @param array<string, array<string, float>> $values */
    private function offDiagonalMean(array $values): float
    {
        $sum = 0.0;
        $count = 0;
        foreach ($values as $row) {
            foreach ($row as $value) {
                $sum += $value;
                $count++;
            }
        }

        return $sum / $count;
    }
}
