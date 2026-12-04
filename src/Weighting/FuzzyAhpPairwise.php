<?php

declare(strict_types=1);

namespace Patih\Weighting;

use Patih\Domain\NumericMatrix;
use Patih\Fuzzy\TriangularFuzzyNumber;
use Patih\Trace\TraceRecorder;

/**
 * Criteria weights from a fuzzy AHP pairwise matrix (rows/columns in criteria order). Cells: Saaty integers 1–9 or
 * reciprocals, [l, m, u] triples, TriangularFuzzyNumber, or null for "reciprocal of the opposite cell".
 */
final readonly class FuzzyAhpPairwise implements WeightingMethod
{
    /** @param array<array<int|float|TriangularFuzzyNumber|array<int|float>|null>> $matrix */
    public function __construct(
        private array $matrix,
        private FuzzyAhpMethod $method = FuzzyAhpMethod::Chang,
        private bool $allowInconsistent = false,
    ) {}

    public function weigh(array $criteria, NumericMatrix $data, TraceRecorder $trace): array
    {
        $codes = array_map(static fn($c): string => $c->code, $criteria);

        return FuzzyPairwiseSolver::solve($this->matrix, $codes, $this->method, $this->allowInconsistent, $trace, 'criteria');
    }

    public function allowInconsistent(): self
    {
        return new self($this->matrix, $this->method, true);
    }
}
