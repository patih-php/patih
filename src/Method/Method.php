<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\Result;
use Patih\Normalization\Normalizer;
use Patih\Weighting\WeightingMethod;

interface Method
{
    public function evaluate(DecisionMatrix $matrix): Result;

    /** Replace the default normalizer (ignored by methods whose formula fixes the normalization). */
    public function using(Normalizer $normalizer): static;

    /** Derive criteria weights with a strategy instead of the weights stored on the criteria. */
    public function weightedBy(WeightingMethod $weighting): static;

    /**
     * Round every intermediate result and feed the rounded value forward (reproduces hand calculations).
     *
     * @param 1|2|3|4 $mode one of PHP_ROUND_HALF_*
     */
    public function roundEachStep(int $decimals, int $mode = PHP_ROUND_HALF_UP): static;
}
