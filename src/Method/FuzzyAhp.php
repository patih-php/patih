<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Weights;
use Patih\Exception\InvalidMatrix;
use Patih\Fuzzy\TriangularFuzzyNumber;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;
use Patih\Weighting\FuzzyAhpMethod;
use Patih\Weighting\FuzzyAhpPairwise;
use Patih\Weighting\FuzzyPairwiseSolver;

/**
 * Fuzzy AHP: like {@see Ahp} but with fuzzy pairwise judgments. Default priorities by Chang's extent analysis
 * (Chang 1996; can yield zero weights) or Buckley's fuzzy geometric mean (Buckley 1985). Alternatives are judged
 * pairwise per criterion, so the DecisionMatrix cell values are ignored (put 0 in them).
 *
 * Criteria weights come from $criteriaPairwise, or — when null — from weightedBy() / the criteria weights.
 */
final class FuzzyAhp extends AbstractMethod
{
    /**
     * @param array<string, array<array<int|float|TriangularFuzzyNumber|array<int|float>|null>>> $alternativePairwise criterion code => fuzzy pairwise matrix
     * @param array<array<int|float|TriangularFuzzyNumber|array<int|float>|null>>|null            $criteriaPairwise
     */
    public function __construct(
        private readonly array $alternativePairwise,
        private readonly ?array $criteriaPairwise = null,
        private readonly FuzzyAhpMethod $fuzzyMethod = FuzzyAhpMethod::Chang,
        private readonly bool $allowInconsistent = false,
    ) {}

    public function allowInconsistent(): self
    {
        return new self($this->alternativePairwise, $this->criteriaPairwise, $this->fuzzyMethod, true);
    }

    protected function convert(DecisionMatrix $matrix, TraceRecorder $trace): NumericMatrix
    {
        $criteria = array_map(static fn($c): string => $c->code, $matrix->criteria);
        $alternatives = array_map(static fn($a): string => $a->code, $matrix->alternatives);
        $cells = [];
        foreach ($alternatives as $a) {
            foreach ($criteria as $c) {
                $cells[$a][$c] = 0.0;
            }
        }

        return new NumericMatrix($alternatives, $criteria, $cells);
    }

    protected function resolveWeights(DecisionMatrix $matrix, NumericMatrix $numeric, TraceRecorder $trace): Weights
    {
        if ($this->criteriaPairwise === null) {
            return parent::resolveWeights($matrix, $numeric, $trace);
        }

        return new Weights((new FuzzyAhpPairwise($this->criteriaPairwise, $this->fuzzyMethod, $this->allowInconsistent))
            ->weigh($matrix->criteria, $numeric, $trace));
    }

    protected function aggregate(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): array
    {
        $local = [];
        foreach ($numeric->criteria as $criterion) {
            $judgments = $this->alternativePairwise[$criterion]
                ?? throw new InvalidMatrix(sprintf('No alternative pairwise matrix for criterion "%s".', $criterion));
            $local[$criterion] = FuzzyPairwiseSolver::solve(
                $judgments,
                $numeric->alternatives,
                $this->fuzzyMethod,
                $this->allowInconsistent,
                $trace,
                $criterion,
            );
        }

        $rows = [];
        $scores = [];
        foreach ($numeric->alternatives as $a) {
            $sum = 0.0;
            $row = [];
            foreach ($numeric->criteria as $c) {
                $row[] = $local[$c][$a];
                $sum += $weights->get($c) * $local[$c][$a];
            }
            $scores[$a] = $trace->round($sum);
            $rows[$a] = [...$row, $scores[$a]];
        }
        $trace->record(new Step('ahp.synthesis', [...$numeric->criteria, 'col.score'], $rows));

        return $scores;
    }
}
