<?php

declare(strict_types=1);

namespace Patih\Weighting;

use Patih\Exception\InconsistentPairwise;
use Patih\Exception\InvalidMatrix;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/**
 * Priority vector + consistency check for one AHP pairwise comparison matrix.
 *
 * @internal not covered by the 1.x backward-compatibility promise; use AhpPairwise or Ahp
 */
final class PairwiseSolver
{
    /** Saaty's random index by matrix order (index 1 = n of 1). */
    private const RI = [1 => 0.0, 2 => 0.0, 3 => 0.58, 4 => 0.90, 5 => 1.12, 6 => 1.24, 7 => 1.32, 8 => 1.41,
        9 => 1.45, 10 => 1.49, 11 => 1.51, 12 => 1.48, 13 => 1.56, 14 => 1.57, 15 => 1.59];

    /**
     * @param array<array<int|float>> $matrix judgments, rows/columns in the order of $codes
     * @param list<string>          $codes  labels of the compared items
     * @return array<string, float> priority by code (sums to 1 before rounding)
     */
    public static function solve(
        array $matrix,
        array $codes,
        AhpMethod $method,
        bool $allowInconsistent,
        TraceRecorder $trace,
        ?string $subject = null,
    ): array {
        $n = count($codes);
        if ($n === 0 || $n > 15) {
            throw new InvalidMatrix('A pairwise matrix must compare between 1 and 15 items.');
        }
        $a = self::validate($matrix, $n, $subject);

        $trace->record(new Step('ahp.pairwise', $codes, self::rows($codes, $a), [], $subject));

        $colSums = [];
        for ($j = 0; $j < $n; $j++) {
            $colSums[$j] = array_sum(array_column($a, $j));
        }

        if ($method === AhpMethod::ColumnMean) {
            $normalized = [];
            $priority = array_fill(0, $n, 0.0);
            foreach ($a as $i => $row) {
                foreach ($row as $j => $value) {
                    $normalized[$i][$j] = $trace->round($value / $colSums[$j]);
                    $priority[$i] += $normalized[$i][$j] / $n;
                }
            }
            $priority = array_map($trace->round(...), $priority);
            $rows = [];
            foreach ($codes as $i => $code) {
                $rows[$code] = [...$normalized[$i], $priority[$i]];
            }
            $trace->record(new Step('ahp.normalized', [...$codes, 'col.priority'], $rows, [], $subject));
            $lambda = 0.0;
            foreach ($priority as $j => $p) {
                $lambda += $colSums[$j] * $p;
            }
        } else {
            [$priority, $lambda] = self::eigenvector($a, $n);
            $priority = array_map($trace->round(...), $priority);
            $rows = [];
            foreach ($codes as $i => $code) {
                $rows[$code] = [$priority[$i]];
            }
            $trace->record(new Step('ahp.priority', ['col.priority'], $rows, [], $subject));
        }

        $lambda = $trace->round($lambda);
        $ci = $n > 1 ? $trace->round(($lambda - $n) / ($n - 1)) : 0.0;
        $ri = self::RI[$n];
        $cr = $ri > 0.0 ? $trace->round($ci / $ri) : 0.0;
        $consistent = $cr <= 0.1 + 1e-12;

        $trace->record(new Step('ahp.consistency', [], [], [
            'meta.lambda_max' => $lambda,
            'meta.ci' => $ci,
            'meta.ri' => $ri,
            'meta.cr' => $cr,
            'meta.consistent' => $consistent,
        ], $subject));

        if (!$consistent) {
            if (!$allowInconsistent) {
                throw InconsistentPairwise::for($cr, $ci, $ri, $subject);
            }
            $trace->record(new Step('ahp.warning', [], [], ['meta.cr' => $cr], $subject));
        }

        return array_combine($codes, $priority);
    }

    /**
     * @param array<array<int|float>> $matrix
     * @return list<list<float>>
     */
    private static function validate(array $matrix, int $n, ?string $subject): array
    {
        $where = $subject !== null ? ' of "' . $subject . '"' : '';
        if (count($matrix) !== $n) {
            throw new InvalidMatrix("Pairwise matrix$where must be $n × $n.");
        }
        $a = [];
        foreach (array_values($matrix) as $i => $row) {
            if (count($row) !== $n) {
                throw new InvalidMatrix("Pairwise matrix$where must be $n × $n.");
            }
            $line = [];
            foreach ($row as $value) {
                if ($value <= 0 || !is_finite((float) $value)) {
                    throw new InvalidMatrix("Pairwise matrix$where must contain only positive numbers.");
                }
                $line[] = (float) $value;
            }
            if (abs($line[$i] - 1.0) > 1e-9) {
                throw new InvalidMatrix("Pairwise matrix$where must have 1 on its diagonal.");
            }
            $a[] = $line;
        }

        return $a;
    }

    /**
     * @param list<list<float>> $a
     * @return array{0: list<float>, 1: float} priority, λmax
     */
    private static function eigenvector(array $a, int $n): array
    {
        $w = array_fill(0, $n, 1.0 / $n);
        for ($iter = 0; $iter < 1000; $iter++) {
            $next = self::multiply($a, $w);
            $sum = array_sum($next);
            $next = array_map(static fn(float $x): float => $x / $sum, $next);
            $delta = 0.0;
            foreach ($next as $i => $x) {
                $delta = max($delta, abs($x - $w[$i]));
            }
            $w = $next;
            if ($delta < 1e-13) {
                break;
            }
        }
        $lambda = 0.0;
        foreach (self::multiply($a, $w) as $i => $aw) {
            $lambda += $aw / $w[$i] / $n;
        }

        return [$w, $lambda];
    }

    /**
     * @param list<list<float>> $a
     * @param list<float>       $w
     * @return list<float>
     */
    private static function multiply(array $a, array $w): array
    {
        return array_map(
            static fn(array $row): float => array_sum(array_map(static fn(float $v, float $x): float => $v * $x, $row, $w)),
            $a,
        );
    }

    /**
     * @param list<string>      $codes
     * @param list<list<float>> $a
     * @return array<string, list<float>>
     */
    private static function rows(array $codes, array $a): array
    {
        $rows = [];
        foreach ($codes as $i => $code) {
            $rows[$code] = $a[$i];
        }

        return $rows;
    }
}
