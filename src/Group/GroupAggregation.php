<?php

declare(strict_types=1);

namespace Patih\Group;

use Patih\Domain\Alternative;
use Patih\Domain\Criterion;
use Patih\Domain\DecisionMatrix;
use Patih\Exception\InvalidMatrix;
use Patih\Exception\UnmappedValue;

/**
 * Combines the judgments of several decision makers before weighting/evaluation.
 *
 * - {@see pairwise()}: AHP pairwise matrices by the element-wise geometric mean (Aggregation of Individual
 *   Judgments; Forman & Peniwati 1998), which preserves reciprocity.
 * - {@see ratings()}: decision matrices of several decision makers by arithmetic or geometric mean.
 */
final class GroupAggregation
{
    /**
     * @param list<array<array<int|float>>> $matrices one pairwise matrix per decision maker, all n × n
     * @return list<list<float>>
     */
    public static function pairwise(array $matrices): array
    {
        if ($matrices === []) {
            throw new InvalidMatrix('Group aggregation needs at least one pairwise matrix.');
        }
        $n = count($matrices[0]);
        $k = count($matrices);

        $result = [];
        for ($i = 0; $i < $n; $i++) {
            $row = [];
            for ($j = 0; $j < $n; $j++) {
                $logSum = 0.0;
                foreach ($matrices as $index => $matrix) {
                    $values = array_values($matrix);
                    $line = isset($values[$i]) ? array_values($values[$i]) : [];
                    if (count($values) !== $n || count($line) !== $n) {
                        throw new InvalidMatrix(sprintf('Pairwise matrix #%d of the group must be %d × %d.', $index + 1, $n, $n));
                    }
                    if ($line[$j] <= 0) {
                        throw new InvalidMatrix(sprintf('Pairwise matrix #%d of the group must contain only positive numbers.', $index + 1));
                    }
                    $logSum += log((float) $line[$j]);
                }
                $row[] = exp($logSum / $k);
            }
            $result[] = $row;
        }

        return $result;
    }

    /**
     * Aggregates decision makers' matrices (same criteria and alternatives) into one. Criterion scales are applied
     * first, so linguistic ratings can be averaged; the result's criteria carry no scale. The first matrix supplies
     * names, types and weights.
     *
     * @param list<DecisionMatrix> $matrices
     */
    public static function ratings(array $matrices, Mean $mean = Mean::Arithmetic): DecisionMatrix
    {
        if ($matrices === []) {
            throw new InvalidMatrix('Group aggregation needs at least one decision matrix.');
        }
        $first = $matrices[0];
        foreach ($matrices as $index => $matrix) {
            if (self::codes($matrix) !== self::codes($first)) {
                throw new InvalidMatrix(sprintf('Decision matrix #%d of the group has different criteria or alternatives.', $index + 1));
            }
        }

        $values = [];
        foreach ($first->alternatives as $alternative) {
            foreach ($first->criteria as $criterion) {
                $numbers = [];
                foreach ($matrices as $matrix) {
                    $numbers[] = self::number($matrix, $alternative->code, $criterion->code, $mean);
                }
                $values[$alternative->code][$criterion->code] = $mean === Mean::Arithmetic
                    ? array_sum($numbers) / count($numbers)
                    : exp(array_sum(array_map('log', $numbers)) / count($numbers));
            }
        }

        $criteria = array_map(
            static fn(Criterion $c): Criterion => new Criterion($c->code, $c->name, $c->type, $c->weight),
            $first->criteria,
        );

        return new DecisionMatrix($criteria, array_map(static fn(Alternative $a): Alternative => $a, $first->alternatives), $values);
    }

    /** @return array{list<string>, list<string>} */
    private static function codes(DecisionMatrix $matrix): array
    {
        return [
            array_map(static fn(Criterion $c): string => $c->code . ':' . $c->type->value, $matrix->criteria),
            array_map(static fn(Alternative $a): string => $a->code, $matrix->alternatives),
        ];
    }

    private static function number(DecisionMatrix $matrix, string $alternative, string $criterion, Mean $mean): float
    {
        $raw = $matrix->value($alternative, $criterion);
        $definition = null;
        foreach ($matrix->criteria as $c) {
            if ($c->code === $criterion) {
                $definition = $c;
            }
        }
        $value = $definition?->scale !== null ? $definition->scale->convert($raw) : (is_numeric($raw) ? (float) $raw : null);
        if ($value === null) {
            throw UnmappedValue::for($alternative, $criterion, $raw);
        }
        if ($mean === Mean::Geometric && $value <= 0.0) {
            throw new InvalidMatrix(sprintf('The geometric mean needs positive ratings (alternative "%s", criterion "%s").', $alternative, $criterion));
        }

        return $value;
    }
}
