<?php

declare(strict_types=1);

namespace Patih\Normalization;

use Patih\Domain\CriterionType;
use Patih\Exception\InvalidMatrix;

/** x / sqrt(Σx²). Does not invert cost criteria: TOPSIS handles cost by swapping the ideal solutions. */
final class Vector implements Normalizer
{
    public function normalize(array $column, CriterionType $type): array
    {
        $norm = sqrt(array_sum(array_map(static fn(float $x): float => $x * $x, $column)));
        if ($norm == 0.0) {
            throw new InvalidMatrix('Cannot vector-normalize a criterion whose values are all zero.');
        }

        return array_map(static fn(float $x): float => $x / $norm, $column);
    }
}
