<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Domain\DecisionMatrix;
use Patih\Domain\NumericMatrix;
use Patih\Domain\Weights;
use Patih\Exception\InvalidMatrix;
use Patih\Exception\UnmappedValue;
use Patih\Fuzzy\LinguisticScale;
use Patih\Fuzzy\TriangularFuzzyNumber;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/**
 * Fuzzy TOPSIS (Chen 2000, Fuzzy Sets and Systems 114(1)): linear fuzzy normalization (benefit: divide by the largest
 * upper bound c*; cost: smallest lower bound a⁻ divided by u, m, l), weighted matrix, ideal solutions fixed at
 * (1,1,1) and (0,0,0), vertex distances, closeness coefficient CC = d⁻ / (d* + d⁻).
 *
 * Cells are linguistic terms of the ratings scale (default {@see LinguisticScale::ratings()}) or numbers, which become
 * crisp fuzzy numbers. Cost criteria need strictly positive lower bounds (the default scale has them). The criteria's
 * own Scale is ignored here. Criteria weights: linguistic terms / fuzzy numbers in $criteriaWeights (default scale
 * {@see LinguisticScale::importance()}, values in [0, 1]), otherwise the crisp weights from the usual pipeline
 * (criteria weights or weightedBy(), e.g. a FuzzyAhpPairwise). Objective weighting (Entropy, CRITIC) sees the
 * centroids of the ratings. A single decision maker is assumed; average experts' ratings beforehand.
 */
final class FuzzyTopsis extends AbstractMethod
{
    /** @param array<string, string|int|float|TriangularFuzzyNumber>|null $criteriaWeights criterion code => term or fuzzy number */
    public function __construct(
        private readonly ?LinguisticScale $ratings = null,
        private readonly ?array $criteriaWeights = null,
        private readonly ?LinguisticScale $importance = null,
    ) {}

    protected function convert(DecisionMatrix $matrix, TraceRecorder $trace): NumericMatrix
    {
        $this->recordRawMatrix($matrix, $trace);
        $trace->record($this->scaleStep('fuzzy.scale.ratings', $this->ratingScale()));

        $fuzzy = $this->fuzzyMatrix($matrix);
        $criteria = array_map(static fn($c): string => $c->code, $matrix->criteria);
        $alternatives = array_map(static fn($a): string => $a->code, $matrix->alternatives);

        $trace->record(new Step('fuzzy.matrix', $criteria, $this->tfnRows($alternatives, $criteria, $fuzzy)));

        $cells = [];
        foreach ($fuzzy as $a => $row) {
            foreach ($row as $c => $tfn) {
                $cells[$a][$c] = $tfn->defuzzify();
            }
        }

        return new NumericMatrix($alternatives, $criteria, $cells);
    }

    protected function resolveWeights(DecisionMatrix $matrix, NumericMatrix $numeric, TraceRecorder $trace): Weights
    {
        if ($this->criteriaWeights === null) {
            return parent::resolveWeights($matrix, $numeric, $trace);
        }

        $trace->record($this->scaleStep('fuzzy.scale.importance', $this->importanceScale()));
        $fuzzy = array_map(static fn(TriangularFuzzyNumber $w): TriangularFuzzyNumber => $w->map($trace->round(...)), $this->fuzzyWeights($matrix));

        $rows = [];
        foreach ($fuzzy as $code => $w) {
            $rows[$code] = [$w->l, $w->m, $w->u];
        }
        $trace->record(new Step('fuzzy.weights', ['col.l', 'col.m', 'col.u'], $rows));

        return Weights::normalize(array_map(static fn(TriangularFuzzyNumber $w): float => $w->defuzzify(), $fuzzy));
    }

    protected function aggregate(DecisionMatrix $matrix, NumericMatrix $numeric, Weights $weights, TraceRecorder $trace): array
    {
        $fuzzy = $this->fuzzyMatrix($matrix);
        $criteria = $numeric->criteria;
        $alternatives = $numeric->alternatives;

        $fuzzyWeights = $this->criteriaWeights === null
            ? array_map(static fn(float $w): TriangularFuzzyNumber => TriangularFuzzyNumber::crisp($w), $weights->values)
            : array_map(static fn(TriangularFuzzyNumber $w): TriangularFuzzyNumber => $w->map($trace->round(...)), $this->fuzzyWeights($matrix));

        $normalized = [];
        foreach ($matrix->criteria as $criterion) {
            $column = array_map(static fn(string $a): TriangularFuzzyNumber => $fuzzy[$a][$criterion->code], $alternatives);
            if ($criterion->isBenefit()) {
                $cStar = max(array_map(static fn(TriangularFuzzyNumber $t): float => $t->u, $column));
                if ($cStar <= 0.0) {
                    throw new InvalidMatrix(sprintf('Fuzzy TOPSIS cannot normalize benefit criterion "%s": every upper bound is zero.', $criterion->code));
                }
                foreach ($alternatives as $i => $a) {
                    $t = $column[$i];
                    $normalized[$a][$criterion->code] = (new TriangularFuzzyNumber($t->l / $cStar, $t->m / $cStar, $t->u / $cStar))->map($trace->round(...));
                }
            } else {
                $aMinus = min(array_map(static fn(TriangularFuzzyNumber $t): float => $t->l, $column));
                if ($aMinus <= 0.0) {
                    throw new InvalidMatrix(sprintf(
                        'Fuzzy TOPSIS needs strictly positive lower bounds on cost criterion "%s"; use a scale such as LinguisticScale::ratings().',
                        $criterion->code,
                    ));
                }
                foreach ($alternatives as $i => $a) {
                    $t = $column[$i];
                    $normalized[$a][$criterion->code] = (new TriangularFuzzyNumber($aMinus / $t->u, $aMinus / $t->m, $aMinus / $t->l))->map($trace->round(...));
                }
            }
        }
        $trace->record(new Step('fuzzy.normalized', $criteria, $this->tfnRows($alternatives, $criteria, $normalized)));

        $weighted = [];
        foreach ($alternatives as $a) {
            foreach ($criteria as $c) {
                $weighted[$a][$c] = $normalized[$a][$c]->multiply($fuzzyWeights[$c])->map($trace->round(...));
            }
        }
        $trace->record(new Step('fuzzy.weighted', $criteria, $this->tfnRows($alternatives, $criteria, $weighted)));

        $positive = TriangularFuzzyNumber::crisp(1.0);
        $negative = TriangularFuzzyNumber::crisp(0.0);
        $scores = [];
        $distances = [];
        foreach ($alternatives as $a) {
            $dStar = 0.0;
            $dMinus = 0.0;
            foreach ($criteria as $c) {
                $dStar += $weighted[$a][$c]->distance($positive);
                $dMinus += $weighted[$a][$c]->distance($negative);
            }
            $dStar = $trace->round($dStar);
            $dMinus = $trace->round($dMinus);
            $distances[$a] = [$dStar, $dMinus];
            $total = $dStar + $dMinus;
            $scores[$a] = $total > 0.0 ? $dMinus / $total : 0.0;
        }
        $trace->record(new Step('fuzzy.distance', ['col.dplus', 'col.dminus'], $distances));

        return $this->recordScores('scores', $scores, $trace);
    }

    private function ratingScale(): LinguisticScale
    {
        return $this->ratings ?? LinguisticScale::ratings();
    }

    private function importanceScale(): LinguisticScale
    {
        return $this->importance ?? LinguisticScale::importance();
    }

    /** @return array<string, array<string, TriangularFuzzyNumber>> alternative => criterion => rating */
    private function fuzzyMatrix(DecisionMatrix $matrix): array
    {
        $scale = $this->ratingScale();
        $fuzzy = [];
        foreach ($matrix->alternatives as $alternative) {
            foreach ($matrix->criteria as $criterion) {
                $raw = $matrix->value($alternative->code, $criterion->code);
                $fuzzy[$alternative->code][$criterion->code] = $scale->convert($raw)
                    ?? throw UnmappedValue::for($alternative->code, $criterion->code, $raw);
            }
        }

        return $fuzzy;
    }

    /** @return array<string, TriangularFuzzyNumber> */
    private function fuzzyWeights(DecisionMatrix $matrix): array
    {
        $scale = $this->importanceScale();
        $weights = [];
        foreach ($matrix->criteria as $criterion) {
            $raw = ($this->criteriaWeights ?? [])[$criterion->code]
                ?? throw new InvalidMatrix(sprintf('No fuzzy weight given for criterion "%s".', $criterion->code));
            $weights[$criterion->code] = $scale->convert($raw)
                ?? throw new InvalidMatrix(sprintf('Unknown linguistic weight %s for criterion "%s".', var_export($raw, true), $criterion->code));
        }

        return $weights;
    }

    private function scaleStep(string $key, LinguisticScale $scale): Step
    {
        $rows = [];
        foreach ($scale->terms() as $label => $tfn) {
            $rows[$label] = [$tfn->l, $tfn->m, $tfn->u];
        }

        return new Step($key, ['col.l', 'col.m', 'col.u'], $rows);
    }

    /**
     * @param list<string>                                           $alternatives
     * @param list<string>                                           $criteria
     * @param array<string, array<string, TriangularFuzzyNumber>>    $cells
     * @return array<string, list<string>>
     */
    private function tfnRows(array $alternatives, array $criteria, array $cells): array
    {
        $rows = [];
        foreach ($alternatives as $a) {
            $rows[$a] = array_map(static fn(string $c): string => (string) $cells[$a][$c], $criteria);
        }

        return $rows;
    }
}
