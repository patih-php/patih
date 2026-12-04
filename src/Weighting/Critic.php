<?php

declare(strict_types=1);

namespace Patih\Weighting;

use Patih\Domain\NumericMatrix;
use Patih\Exception\InvalidMatrix;
use Patih\Normalization\MinMax;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/**
 * CRITIC (Diakoulaki, Mavrotas & Papayannakis 1995): min-max normalize (honouring benefit/cost), then
 * C_j = σ_j · Σ_k (1 - r_jk) with sample standard deviation and Pearson correlation; w_j = C_j / ΣC.
 * Needs ≥ 2 alternatives and a criterion with at least two distinct values.
 */
final readonly class Critic implements WeightingMethod
{
    public function weigh(array $criteria, NumericMatrix $data, TraceRecorder $trace): array
    {
        $n = count($data->alternatives);
        if ($n < 2) {
            throw new InvalidMatrix('CRITIC weighting needs at least two alternatives.');
        }

        $minMax = new MinMax();
        $normalized = $data;
        $columns = [];
        foreach ($criteria as $criterion) {
            $column = array_map($trace->round(...), $minMax->normalize($data->column($criterion->code), $criterion->type));
            $normalized = $normalized->withColumn($criterion->code, $column);
            $columns[$criterion->code] = $column;
        }
        $trace->recordMatrix('matrix.normalized', $normalized);

        $means = array_map(static fn(array $c): float => array_sum($c) / $n, $columns);
        $deviation = [];
        foreach ($columns as $code => $column) {
            $deviation[$code] = array_map(static fn(float $x): float => $x - $means[$code], $column);
        }
        $std = [];
        foreach ($deviation as $code => $d) {
            $std[$code] = $trace->round(sqrt(array_sum(array_map(static fn(float $x): float => $x * $x, $d)) / ($n - 1)));
        }

        $codes = array_keys($columns);
        $correlation = [];
        foreach ($codes as $a) {
            foreach ($codes as $b) {
                $cross = array_sum(array_map(static fn(float $x, float $y): float => $x * $y, $deviation[$a], $deviation[$b]));
                $norm = sqrt(array_sum(array_map(static fn(float $x): float => $x * $x, $deviation[$a]))
                    * array_sum(array_map(static fn(float $x): float => $x * $x, $deviation[$b])));
                $correlation[$a][$b] = $trace->round($a === $b ? 1.0 : $cross / $norm);
            }
        }
        $trace->record(new Step('weights.critic.corr', $codes, array_map(static fn(array $row): array => array_values($row), $correlation)));

        $information = [];
        $conflict = [];
        foreach ($codes as $a) {
            $conflict[$a] = $trace->round(array_sum(array_map(static fn(float $r): float => 1.0 - $r, $correlation[$a])));
            $information[$a] = $trace->round($std[$a] * $conflict[$a]);
        }
        $total = array_sum($information);
        if ($total <= 0.0) {
            throw new InvalidMatrix('CRITIC weighting is undefined: the criteria carry no information.');
        }
        $weights = $trace->roundMap(array_map(static fn(float $c): float => $c / $total, $information));

        $rows = [];
        foreach ($weights as $code => $w) {
            $rows[$code] = [$std[$code], $conflict[$code], $information[$code], $w];
        }
        $trace->record(new Step('weights.critic', ['col.std', 'col.conflict', 'col.information', 'col.weight'], $rows));

        return $weights;
    }
}
