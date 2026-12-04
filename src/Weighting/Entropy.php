<?php

declare(strict_types=1);

namespace Patih\Weighting;

use Patih\Domain\NumericMatrix;
use Patih\Exception\InvalidMatrix;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/**
 * Shannon entropy weights: p_ij = x_ij/Σx_j, e_j = -(1/ln m) Σ p_ij ln p_ij, d_j = 1 - e_j, w_j = d_j/Σd.
 * Objective weighting from the data itself; criterion type is irrelevant. Needs ≥ 2 alternatives and non-negative values.
 */
final readonly class Entropy implements WeightingMethod
{
    public function weigh(array $criteria, NumericMatrix $data, TraceRecorder $trace): array
    {
        $m = count($data->alternatives);
        if ($m < 2) {
            throw new InvalidMatrix('Entropy weighting needs at least two alternatives.');
        }

        $proportions = $data;
        $entropy = [];
        foreach ($criteria as $criterion) {
            $column = $data->column($criterion->code);
            if (min($column) < 0.0) {
                throw new InvalidMatrix(sprintf('Entropy weighting needs non-negative values (criterion "%s").', $criterion->code));
            }
            $sum = array_sum($column);
            if ($sum <= 0.0) {
                throw new InvalidMatrix(sprintf('Entropy weighting needs a positive column sum (criterion "%s").', $criterion->code));
            }
            $p = array_map(static fn(float $x): float => $x / $sum, $column);
            $p = array_map($trace->round(...), $p);
            $proportions = $proportions->withColumn($criterion->code, $p);

            $h = 0.0;
            foreach ($p as $value) {
                $h += $value > 0.0 ? $value * log($value) : 0.0;
            }
            $entropy[$criterion->code] = $trace->round(-$h / log($m));
        }
        $trace->recordMatrix('weights.entropy.p', $proportions);

        $divergence = array_map(static fn(float $e): float => 1.0 - $e, $entropy);
        $divergence = $trace->roundMap($divergence);
        $total = array_sum($divergence);
        if ($total <= 0.0) {
            throw new InvalidMatrix('Entropy weighting is undefined: every criterion has maximal entropy.');
        }
        $weights = $trace->roundMap(array_map(static fn(float $d): float => $d / $total, $divergence));

        $rows = [];
        foreach ($weights as $code => $w) {
            $rows[$code] = [$entropy[$code], $divergence[$code], $w];
        }
        $trace->record(new Step('weights.entropy', ['col.entropy', 'col.divergence', 'col.weight'], $rows));

        return $weights;
    }
}
