<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Weights;
use Patih\Exception\InvalidMatrix;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;
use Patih\Weighting\AhpMethod;
use Patih\Weighting\AhpPairwise;
use Patih\Weighting\PairwiseSolver;

/**
 * Full AHP (Saaty 1980): criteria priorities, one pairwise matrix of alternatives per criterion,
 * global priority = Σ w_c · p_c(alternative).
 *
 * Alternatives are judged pairwise, so the cell values of the DecisionMatrix are ignored (put 0 in them).
 * Criteria weights come from $criteriaPairwise, or — when it is null — from weightedBy() / the criteria weights,
 * which gives the common AHP-weights-for-alternatives-from-pairwise hybrid.
 */
final class Ahp extends AbstractMethod
{
    /**
     * @param array<string, array<array<int|float>>>  $alternativePairwise criterion code => pairwise matrix (alternative order)
     * @param array<array<int|float>>|null            $criteriaPairwise    pairwise matrix of the criteria (criteria order)
     */
    public function __construct(
        private readonly array $alternativePairwise,
        private readonly ?array $criteriaPairwise = null,
        private readonly AhpMethod $ahpMethod = AhpMethod::ColumnMean,
        private readonly bool $allowInconsistent = false,
    ) {}

    public function allowInconsistent(): self
    {
        return new self($this->alternativePairwise, $this->criteriaPairwise, $this->ahpMethod, true);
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
        $priorities = (new AhpPairwise($this->criteriaPairwise, $this->ahpMethod, $this->allowInconsistent))
            ->weigh($matrix->criteria, $numeric, $trace);

        return new Weights($priorities);
    }

    protected function aggregate(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): array
    {
        $local = [];
        foreach ($numeric->criteria as $criterion) {
            $judgments = $this->alternativePairwise[$criterion]
                ?? throw new InvalidMatrix(sprintf('No alternative pairwise matrix for criterion "%s".', $criterion));
            $local[$criterion] = PairwiseSolver::solve(
                $judgments,
                $numeric->alternatives,
                $this->ahpMethod,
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
