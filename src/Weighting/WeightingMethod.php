<?php

declare(strict_types=1);

namespace Patih\Weighting;

use Patih\Domain\Criterion;
use Patih\Domain\NumericMatrix;
use Patih\Trace\TraceRecorder;

interface WeightingMethod
{
    /**
     * Returns raw, non-negative weights keyed by criterion code; the caller normalizes them to sum 1.
     *
     * @param list<Criterion> $criteria
     * @return array<string, float>
     */
    public function weigh(array $criteria, NumericMatrix $data, TraceRecorder $trace): array;
}
