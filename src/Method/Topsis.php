<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Weights;
use Patih\Normalization\Vector;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/**
 * TOPSIS (Hwang & Yoon 1981; Kusumadewi et al. 2006). Vector normalization, weighted matrix,
 * ideal solutions (cost criteria swap max/min), Euclidean distances, V = D- / (D- + D+).
 * If every alternative is identical (D+ + D- = 0) the score is defined as 0.
 */
final class Topsis extends AbstractMethod
{
    protected function aggregate(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): array
    {
        $r = $this->normalizeAll($matrix, $numeric, new Vector(), $trace);

        $y = $r;
        foreach ($matrix->criteria as $criterion) {
            $w = $weights->get($criterion->code);
            $y = $y->withColumn($criterion->code, array_map(
                static fn(float $x): float => $x * $w,
                $r->column($criterion->code),
            ));
        }
        $y = $trace->roundMatrix($y);
        $trace->recordMatrix('matrix.weighted', $y);

        $plus = [];
        $minus = [];
        foreach ($matrix->criteria as $criterion) {
            $column = $y->column($criterion->code);
            $plus[$criterion->code] = $criterion->isBenefit() ? max($column) : min($column);
            $minus[$criterion->code] = $criterion->isBenefit() ? min($column) : max($column);
        }
        $trace->record(new Step('topsis.ideal', $y->criteria, ['A+' => array_values($plus), 'A-' => array_values($minus)]));

        $scores = [];
        $distanceRows = [];
        foreach ($y->alternatives as $a) {
            $dPlus = 0.0;
            $dMinus = 0.0;
            foreach ($y->criteria as $c) {
                $dPlus += ($y->get($a, $c) - $plus[$c]) ** 2;
                $dMinus += ($y->get($a, $c) - $minus[$c]) ** 2;
            }
            $dPlus = $trace->round(sqrt($dPlus));
            $dMinus = $trace->round(sqrt($dMinus));
            $distanceRows[$a] = [$dPlus, $dMinus];
            $total = $dPlus + $dMinus;
            $scores[$a] = $total > 0.0 ? $dMinus / $total : 0.0;
        }
        $trace->record(new Step('topsis.distance', ['col.dplus', 'col.dminus'], $distanceRows));

        return $this->recordScores('scores', $scores, $trace);
    }
}
