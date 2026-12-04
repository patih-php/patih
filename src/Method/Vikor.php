<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Weights;
use Patih\Exception\InvalidMatrix;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/**
 * VIKOR (Opricovic 1998). Utility S, regret R and compromise index Q = v·(S−S*)/(S⁻−S*) + (1−v)·(R−R*)/(R⁻−R*);
 * the LOWEST Q is best. v defaults to 0.5 (consensus). Acceptability conditions are evaluated and recorded
 * in the trace: C1 acceptable advantage (Q₂ − Q₁ ≥ 1/(m−1)), C2 acceptable stability (best by Q is also best by S or R).
 *
 * The (f* − f)/(f* − f⁻) scaling is part of the method, so `using()` has no effect. A criterion on which all
 * alternatives are equal contributes 0; a Q term whose range is zero is 0.
 */
final class Vikor extends AbstractMethod
{
    public function __construct(private readonly float $v = 0.5)
    {
        if ($v < 0.0 || $v > 1.0) {
            throw new InvalidMatrix('VIKOR weight v must lie between 0 and 1.');
        }
    }

    protected function higherIsBetter(): bool
    {
        return false;
    }

    protected function aggregate(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): array
    {
        $m = count($numeric->alternatives);
        if ($m < 2) {
            throw new InvalidMatrix('VIKOR needs at least two alternatives.');
        }

        $best = [];
        $worst = [];
        foreach ($matrix->criteria as $criterion) {
            $column = $numeric->column($criterion->code);
            $best[$criterion->code] = $criterion->isBenefit() ? max($column) : min($column);
            $worst[$criterion->code] = $criterion->isBenefit() ? min($column) : max($column);
        }
        $trace->record(new Step('vikor.best_worst', $numeric->criteria, ['f*' => array_values($best), 'f-' => array_values($worst)]));

        $s = [];
        $r = [];
        $sr = [];
        foreach ($numeric->alternatives as $a) {
            $sum = 0.0;
            $max = 0.0;
            foreach ($numeric->criteria as $c) {
                $range = $best[$c] - $worst[$c];
                $regret = $range == 0.0 ? 0.0 : $weights->get($c) * ($best[$c] - $numeric->get($a, $c)) / $range;
                $sum += $regret;
                $max = max($max, $regret);
            }
            $s[$a] = $trace->round($sum);
            $r[$a] = $trace->round($max);
            $sr[$a] = [$s[$a], $r[$a]];
        }
        $trace->record(new Step('vikor.sr', ['col.s_value', 'col.r_value'], $sr));

        $sStar = min($s);
        $sMinus = max($s);
        $rStar = min($r);
        $rMinus = max($r);
        $q = [];
        foreach ($numeric->alternatives as $a) {
            $sTerm = $sMinus == $sStar ? 0.0 : ($s[$a] - $sStar) / ($sMinus - $sStar);
            $rTerm = $rMinus == $rStar ? 0.0 : ($r[$a] - $rStar) / ($rMinus - $rStar);
            $q[$a] = $this->v * $sTerm + (1.0 - $this->v) * $rTerm;
        }
        $q = $this->recordScores('vikor.q', $q, $trace);

        $this->recordConditions($q, $s, $r, $sStar, $rStar, $m, $trace);

        return $q;
    }

    /**
     * @param array<string, float> $q
     * @param array<string, float> $s
     * @param array<string, float> $r
     */
    private function recordConditions(array $q, array $s, array $r, float $sStar, float $rStar, int $m, TraceRecorder $trace): void
    {
        $order = array_keys($q);
        usort($order, static fn(string $a, string $b): int => $q[$a] <=> $q[$b]);
        $first = $order[0];
        $dq = 1.0 / ($m - 1);

        $c1 = ($q[$order[1]] - $q[$first]) >= $dq - 1e-12;
        $c2 = abs($s[$first] - $sStar) < 1e-12 || abs($r[$first] - $rStar) < 1e-12;

        $trace->record(new Step('vikor.conditions', [], [], [
            'meta.dq' => $trace->round($dq),
            'meta.c1' => $c1,
            'meta.c2' => $c2,
        ]));
    }
}
