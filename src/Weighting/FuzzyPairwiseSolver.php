<?php

declare(strict_types=1);

namespace Patih\Weighting;

use Patih\Exception\InvalidMatrix;
use Patih\Fuzzy\SaatyScale;
use Patih\Fuzzy\TriangularFuzzyNumber;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/**
 * Crisp priorities from one fuzzy pairwise comparison matrix.
 *
 * Judgments may be Saaty integers 1–9 (or their reciprocals), triples [l, m, u], or TriangularFuzzyNumber cells; a
 * `null` cell takes the reciprocal of its transposed cell, so only one triangle has to be filled in.
 * Consistency is checked on the matrix of modal values (m) with the crisp AHP test (column-mean, CR ≤ 0.1);
 * the fuzzy methods themselves have no consistency measure.
 *
 * @internal not covered by the 1.x backward-compatibility promise; use FuzzyAhpPairwise or FuzzyAhp
 */
final class FuzzyPairwiseSolver
{
    /**
     * @param array<array<mixed>> $judgments cells: Saaty numbers, [l, m, u] triples, TriangularFuzzyNumber or null (validated here)
     * @param list<string>        $codes
     * @return array<string, float> normalized priority by code
     */
    public static function solve(
        array $judgments,
        array $codes,
        FuzzyAhpMethod $method,
        bool $allowInconsistent,
        TraceRecorder $trace,
        ?string $subject = null,
    ): array {
        $n = count($codes);
        if ($n === 0 || $n > 15) {
            throw new InvalidMatrix('A pairwise matrix must compare between 1 and 15 items.');
        }
        $matrix = self::parse($judgments, $n, $subject);

        $trace->record(new Step(
            'fahp.pairwise',
            $codes,
            self::indexed($codes, array_map(static fn(array $row): array => array_map(static fn(TriangularFuzzyNumber $t): string => (string) $t, $row), $matrix)),
            [],
            $subject,
        ));
        self::checkConsistency($matrix, $codes, $allowInconsistent, $trace, $subject);

        return $method === FuzzyAhpMethod::Chang
            ? self::chang($matrix, $codes, $trace, $subject)
            : self::buckley($matrix, $codes, $trace, $subject);
    }

    /**
     * @param list<list<TriangularFuzzyNumber>> $matrix
     * @param list<string>                      $codes
     * @return array<string, float>
     */
    private static function chang(array $matrix, array $codes, TraceRecorder $trace, ?string $subject): array
    {
        $n = count($codes);
        $rowSums = array_map(static fn(array $row): TriangularFuzzyNumber => self::sum($row), $matrix);
        $total = self::sum($rowSums);
        $inverse = new TriangularFuzzyNumber(1.0 / $total->u, 1.0 / $total->m, 1.0 / $total->l);

        $synthetic = array_map(static fn(TriangularFuzzyNumber $s): TriangularFuzzyNumber => $s->multiply($inverse)->map($trace->round(...)), $rowSums);
        $trace->record(new Step('fahp.synthetic', ['col.l', 'col.m', 'col.u'], self::indexed($codes, array_map(
            static fn(TriangularFuzzyNumber $s): array => [$s->l, $s->m, $s->u],
            $synthetic,
        )), [], $subject));

        $possibility = [];
        $dPrime = [];
        foreach ($synthetic as $i => $si) {
            $row = [];
            $min = 1.0;
            foreach ($synthetic as $k => $sk) {
                if ($i === $k) {
                    $row[] = '-';

                    continue;
                }
                $v = $trace->round($si->possibilityGeq($sk));
                $row[] = $v;
                $min = min($min, $v);
            }
            $possibility[] = $row;
            $dPrime[] = $min;
        }
        $trace->record(new Step('fahp.possibility', $codes, self::indexed($codes, $possibility), [], $subject));

        $sum = array_sum($dPrime);
        $weights = array_map(static fn(float $d): float => $trace->round($d / $sum), $dPrime);
        $trace->record(new Step('fahp.weights', ['col.d_prime', 'col.priority'], self::indexed($codes, array_map(
            static fn(float $d, float $w): array => [$d, $w],
            $dPrime,
            $weights,
        )), [], $subject));

        return array_combine($codes, $weights);
    }

    /**
     * @param list<list<TriangularFuzzyNumber>> $matrix
     * @param list<string>                      $codes
     * @return array<string, float>
     */
    private static function buckley(array $matrix, array $codes, TraceRecorder $trace, ?string $subject): array
    {
        $n = count($codes);
        $geometric = [];
        foreach ($matrix as $row) {
            $l = 1.0;
            $m = 1.0;
            $u = 1.0;
            foreach ($row as $cell) {
                $l *= $cell->l;
                $m *= $cell->m;
                $u *= $cell->u;
            }
            $geometric[] = (new TriangularFuzzyNumber($l ** (1.0 / $n), $m ** (1.0 / $n), $u ** (1.0 / $n)))->map($trace->round(...));
        }
        $trace->record(new Step('fahp.geometric', ['col.l', 'col.m', 'col.u'], self::indexed($codes, array_map(
            static fn(TriangularFuzzyNumber $r): array => [$r->l, $r->m, $r->u],
            $geometric,
        )), [], $subject));

        $total = self::sum($geometric);
        $inverse = new TriangularFuzzyNumber(1.0 / $total->u, 1.0 / $total->m, 1.0 / $total->l);
        $fuzzy = array_map(static fn(TriangularFuzzyNumber $r): TriangularFuzzyNumber => $r->multiply($inverse)->map($trace->round(...)), $geometric);
        $crisp = array_map(static fn(TriangularFuzzyNumber $w): float => $trace->round($w->defuzzify()), $fuzzy);
        $sum = array_sum($crisp);
        $weights = array_map(static fn(float $c): float => $trace->round($c / $sum), $crisp);

        $rows = [];
        foreach ($fuzzy as $i => $w) {
            $rows[] = [$w->l, $w->m, $w->u, $crisp[$i], $weights[$i]];
        }
        $trace->record(new Step('fahp.weights', ['col.l', 'col.m', 'col.u', 'col.crisp', 'col.priority'], self::indexed($codes, $rows), [], $subject));

        return array_combine($codes, $weights);
    }

    /**
     * @param list<list<TriangularFuzzyNumber>> $matrix
     * @param list<string>                      $codes
     */
    private static function checkConsistency(array $matrix, array $codes, bool $allowInconsistent, TraceRecorder $trace, ?string $subject): void
    {
        $modal = array_map(static fn(array $row): array => array_map(static fn(TriangularFuzzyNumber $t): float => $t->m, $row), $matrix);
        $scratch = $trace->fork();
        PairwiseSolver::solve($modal, $codes, AhpMethod::ColumnMean, $allowInconsistent, $scratch, $subject);

        foreach ($scratch->trace()->steps as $step) {
            if ($step->key === 'ahp.consistency') {
                $trace->record(new Step('fahp.consistency', $step->columns, $step->rows, $step->meta, $step->subject));
            } elseif ($step->key === 'ahp.warning') {
                $trace->record($step);
            }
        }
    }

    /**
     * @param array<array<mixed>> $judgments
     * @return list<list<TriangularFuzzyNumber>>
     */
    private static function parse(array $judgments, int $n, ?string $subject): array
    {
        $where = $subject !== null ? ' of "' . $subject . '"' : '';
        $rows = array_values($judgments);
        if (count($rows) !== $n) {
            throw new InvalidMatrix("Fuzzy pairwise matrix$where must be $n × $n.");
        }

        $cells = [];
        foreach ($rows as $i => $row) {
            $row = array_values($row);
            if (count($row) !== $n) {
                throw new InvalidMatrix("Fuzzy pairwise matrix$where must be $n × $n.");
            }
            foreach ($row as $j => $cell) {
                $cells[$i][$j] = self::cell($cell, $where);
            }
        }

        $matrix = [];
        for ($i = 0; $i < $n; $i++) {
            $line = [];
            for ($j = 0; $j < $n; $j++) {
                $cell = $cells[$i][$j] ?? null;
                if ($i === $j) {
                    $cell ??= TriangularFuzzyNumber::crisp(1.0);
                    if ($cell->l !== 1.0 || $cell->m !== 1.0 || $cell->u !== 1.0) {
                        throw new InvalidMatrix("Fuzzy pairwise matrix$where must have (1, 1, 1) on its diagonal.");
                    }
                } elseif ($cell === null) {
                    $mirror = $cells[$j][$i] ?? null;
                    if ($mirror === null) {
                        throw new InvalidMatrix("Fuzzy pairwise matrix$where has no judgment for items " . ($i + 1) . ' and ' . ($j + 1) . '.');
                    }
                    $cell = $mirror->reciprocal();
                }
                if ($cell->l <= 0.0) {
                    throw new InvalidMatrix("Fuzzy pairwise matrix$where must contain strictly positive numbers.");
                }
                $line[] = $cell;
            }
            $matrix[] = $line;
        }

        return $matrix;
    }

    private static function cell(mixed $cell, string $where): ?TriangularFuzzyNumber
    {
        return match (true) {
            $cell === null => null,
            $cell instanceof TriangularFuzzyNumber => $cell,
            is_int($cell) || is_float($cell) => SaatyScale::fuzzify($cell),
            is_array($cell) => TriangularFuzzyNumber::fromArray($cell),
            default => throw new InvalidMatrix("Fuzzy pairwise matrix$where holds an unsupported judgment."),
        };
    }

    /** @param list<TriangularFuzzyNumber> $numbers */
    private static function sum(array $numbers): TriangularFuzzyNumber
    {
        $total = TriangularFuzzyNumber::crisp(0.0);
        foreach ($numbers as $number) {
            $total = $total->add($number);
        }

        return $total;
    }

    /**
     * @param list<string>              $codes
     * @param list<list<mixed>>|array<int, list<int|float|string>> $rows
     * @return array<string, list<int|float|string>>
     */
    private static function indexed(array $codes, array $rows): array
    {
        $indexed = [];
        foreach ($codes as $i => $code) {
            /** @var list<int|float|string> $row */
            $row = $rows[$i];
            $indexed[$code] = $row;
        }

        return $indexed;
    }
}
