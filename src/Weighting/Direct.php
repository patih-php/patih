<?php

declare(strict_types=1);

namespace Patih\Weighting;

use Patih\Exception\InvalidMatrix;
use Patih\Domain\NumericMatrix;

/** Uses weights given on the criteria (or overridden here): decimals, percentages or 1–5 importance. */
final readonly class Direct implements WeightingMethod
{
    /** @param array<string, int|float>|null $weights criterion code => weight, overrides the criteria's own */
    public function __construct(private ?array $weights = null) {}

    public function weigh(array $criteria, NumericMatrix $data, \Patih\Trace\TraceRecorder $trace): array
    {
        $raw = [];
        foreach ($criteria as $criterion) {
            $w = $this->weights[$criterion->code] ?? $criterion->weight
                ?? throw new InvalidMatrix(sprintf('No weight given for criterion "%s".', $criterion->code));
            $raw[$criterion->code] = (float) $w;
        }

        return $raw;
    }
}
