<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Weights;
use Patih\Normalization\Vector;
use Patih\Trace\TraceRecorder;

/**
 * MOORA ratio system (Brauers & Zavadskas 2006): vector normalization, weighted matrix,
 * y_i = Σ_benefit w_j·r_ij − Σ_cost w_j·r_ij.
 */
final class Moora extends AbstractMethod
{
    protected function aggregate(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): array
    {
        $r = $this->normalizeAll($matrix, $numeric, new Vector(), $trace);

        $y = $r;
        foreach ($matrix->criteria as $criterion) {
            $w = $weights->get($criterion->code);
            $y = $y->withColumn($criterion->code, array_map(static fn(float $x): float => $x * $w, $r->column($criterion->code)));
        }
        $y = $trace->roundMatrix($y);
        $trace->recordMatrix('matrix.weighted', $y);

        $scores = [];
        foreach ($y->alternatives as $a) {
            $sum = 0.0;
            foreach ($matrix->criteria as $criterion) {
                $sum += ($criterion->isBenefit() ? 1.0 : -1.0) * $y->get($a, $criterion->code);
            }
            $scores[$a] = $sum;
        }

        return $this->recordScores('scores', $scores, $trace);
    }
}
