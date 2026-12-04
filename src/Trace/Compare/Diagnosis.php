<?php

declare(strict_types=1);

namespace Patih\Trace\Compare;

/** The explanation TraceComparator::diagnose() found for a reference calculation. */
final readonly class Diagnosis
{
    /**
     * @param int|null    $roundingDecimals decimals of the step rounding that reproduces the reference, if any
     * @param string|null $variant          name of the variant that reproduces the reference, if any
     * @param TraceComparison $comparison   the comparison that justifies the cause (for Unexplained: the full-precision one)
     */
    public function __construct(
        public DiscrepancyCause $cause,
        public TraceComparison $comparison,
        public ?int $roundingDecimals = null,
        public ?string $variant = null,
    ) {}

    public function reproduced(): bool
    {
        return $this->cause !== DiscrepancyCause::Unexplained;
    }
}
