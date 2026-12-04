<?php

declare(strict_types=1);

namespace Patih\Normalization;

use Patih\Domain\CriterionType;
use Patih\Exception\InvalidMatrix;

/** Benefit x/Σx, cost (1/x)/Σ(1/x). */
final class Sum implements Normalizer
{
    public function normalize(array $column, CriterionType $type): array
    {
        if ($type === CriterionType::Cost) {
            if (min($column) <= 0.0) {
                throw new InvalidMatrix('Cost criteria must have strictly positive values for sum normalization.');
            }
            $column = array_map(static fn(float $x): float => 1.0 / $x, $column);
        }
        $sum = array_sum($column);
        if ($sum == 0.0) {
            throw new InvalidMatrix('Cannot sum-normalize a criterion whose values sum to zero.');
        }

        return array_map(static fn(float $x): float => $x / $sum, $column);
    }
}
