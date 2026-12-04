<?php

declare(strict_types=1);

namespace Patih\Weighting;

use Patih\Domain\NumericMatrix;
use Patih\Trace\TraceRecorder;

/** Criteria weights from an AHP pairwise comparison matrix (rows/columns in criteria order). */
final readonly class AhpPairwise implements WeightingMethod
{
    /** @param array<array<int|float>> $matrix */
    public function __construct(
        private array $matrix,
        private AhpMethod $method = AhpMethod::ColumnMean,
        private bool $allowInconsistent = false,
    ) {}

    public function weigh(array $criteria, NumericMatrix $data, TraceRecorder $trace): array
    {
        $codes = array_map(static fn($c): string => $c->code, $criteria);

        return PairwiseSolver::solve($this->matrix, $codes, $this->method, $this->allowInconsistent, $trace, 'criteria');
    }

    public function allowInconsistent(): self
    {
        return new self($this->matrix, $this->method, true);
    }
}
