<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Weights;
use Patih\Exception\InvalidMatrix;
use Patih\Normalization\Linear;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/**
 * Weighted Product (Kusumadewi et al. 2006): S_i = Π x_ij^w_j, V_i = S_i / Σ S. The score is V.
 * All values must be strictly positive. `using()` has no effect: normalization is part of the formula.
 */
final class WeightedProduct extends AbstractMethod
{
    public function __construct(private readonly CostHandling $costHandling = CostHandling::NegativeExponent) {}

    protected function aggregate(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): array
    {
        foreach ($matrix->criteria as $criterion) {
            if (min($numeric->column($criterion->code)) <= 0.0) {
                throw new InvalidMatrix(sprintf('Weighted Product needs strictly positive values (criterion "%s").', $criterion->code));
            }
        }

        $base = $numeric;
        if ($this->costHandling === CostHandling::NormalizedRatio) {
            $linear = new Linear();
            foreach ($matrix->criteria as $criterion) {
                $base = $base->withColumn($criterion->code, $linear->normalize($numeric->column($criterion->code), $criterion->type));
            }
        }

        $s = [];
        foreach ($base->alternatives as $a) {
            $product = 1.0;
            foreach ($matrix->criteria as $criterion) {
                $exponent = $weights->get($criterion->code);
                if ($this->costHandling === CostHandling::NegativeExponent && !$criterion->isBenefit()) {
                    $exponent = -$exponent;
                }
                $product *= $base->get($a, $criterion->code) ** $exponent;
            }
            $s[$a] = $product;
        }
        $s = $trace->roundMap($s);
        $trace->record(new Step('wp.s', ['col.s'], array_map(static fn(float $v): array => [$v], $s)));

        $total = array_sum($s);
        if ($total <= 0.0) {
            throw new InvalidMatrix('Weighted Product vector S sums to zero; check weights and values.');
        }
        $v = array_map(static fn(float $x): float => $x / $total, $s);
        $v = $trace->roundMap($v);
        $trace->record(new Step('wp.v', ['col.v'], array_map(static fn(float $x): array => [$x], $v)));

        return $v;
    }
}
