<?php

declare(strict_types=1);

namespace Patih\Normalization;

use Patih\Domain\CriterionType;
use Patih\Exception\InvalidMatrix;

/** Benefit (x-min)/(max-min), cost (max-x)/(max-min). */
final class MinMax implements Normalizer
{
    public function normalize(array $column, CriterionType $type): array
    {
        $min = min($column);
        $max = max($column);
        if ($max == $min) {
            throw new InvalidMatrix('Min-max normalization needs a criterion with at least two distinct values.');
        }
        $range = $max - $min;

        return array_map(
            static fn(float $x): float => $type === CriterionType::Benefit ? ($x - $min) / $range : ($max - $x) / $range,
            $column,
        );
    }
}
