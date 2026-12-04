<?php

declare(strict_types=1);

namespace Patih\Trace\Compare;

/** The outcome of comparing reference step tables with a trace. */
final readonly class TraceComparison
{
    /**
     * @param list<StepDeviation> $deviations   one entry per reference step found in the trace, in trace order
     * @param list<string>        $unmatchedKeys reference step keys the trace does not contain
     */
    public function __construct(
        public array $deviations,
        public array $unmatchedKeys,
        public float $tolerance,
    ) {}

    public function matches(): bool
    {
        if ($this->unmatchedKeys !== []) {
            return false;
        }
        foreach ($this->deviations as $deviation) {
            if (!$deviation->withinTolerance) {
                return false;
            }
        }

        return true;
    }

    /** The first step, in calculation order, that differs; unmatched reference keys come last. Null when everything matches. */
    public function firstDivergence(): ?string
    {
        foreach ($this->deviations as $deviation) {
            if (!$deviation->withinTolerance) {
                return $deviation->key;
            }
        }

        return $this->unmatchedKeys[0] ?? null;
    }
}
