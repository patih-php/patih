<?php

declare(strict_types=1);

namespace Patih\Trace;

use Patih\Domain\NumericMatrix;

/** Observer that collects steps while a method runs and applies the rounding policy. */
final class TraceRecorder
{
    /** @var list<Step> */
    private array $steps = [];

    public function __construct(private readonly RoundingPolicy $rounding) {}

    public function record(Step $step): void
    {
        $this->steps[] = $step;
    }

    public function round(float $value): float
    {
        return $this->rounding->apply($value);
    }

    /**
     * @param array<string, float> $values
     * @return array<string, float>
     */
    public function roundMap(array $values): array
    {
        return array_map($this->round(...), $values);
    }

    public function roundMatrix(NumericMatrix $matrix): NumericMatrix
    {
        return $matrix->map($this->round(...));
    }

    public function recordMatrix(string $key, NumericMatrix $matrix, ?string $subject = null): void
    {
        $this->record(new Step($key, $matrix->criteria, $matrix->rows(), [], $subject));
    }

    /** A fresh recorder with the same rounding policy, for sub-computations whose steps are selectively re-recorded. */
    public function fork(): self
    {
        return new self($this->rounding);
    }

    public function trace(): Trace
    {
        return new Trace($this->steps, $this->rounding->describe());
    }
}
