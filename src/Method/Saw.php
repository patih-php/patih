<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Weights;
use Patih\Normalization\Linear;
use Patih\Trace\TraceRecorder;

/**
 * Simple Additive Weighting. Default normalization: benefit x/max, cost min/x
 * (Kusumadewi, Hartati, Harjoko & Wardoyo, 2006, "Fuzzy Multi-Attribute Decision Making (Fuzzy MADM)").
 * Score V_i = Σ w_j · r_ij.
 */
final class Saw extends AbstractMethod
{
    protected function aggregate(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): array
    {
        $r = $this->normalizeAll($matrix, $numeric, new Linear(), $trace);

        $scores = [];
        foreach ($r->alternatives as $a) {
            $sum = 0.0;
            foreach ($r->criteria as $c) {
                $sum += $weights->get($c) * $r->get($a, $c);
            }
            $scores[$a] = $sum;
        }

        return $this->recordScores('scores', $scores, $trace);
    }
}
