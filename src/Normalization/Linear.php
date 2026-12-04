<?php

declare(strict_types=1);

namespace Patih\Normalization;

use Patih\Domain\CriterionType;
use Patih\Exception\InvalidMatrix;

/** SAW ratio normalization (Kusumadewi et al. 2006): benefit x/max, cost min/x. */
final class Linear implements Normalizer
{
    public function normalize(array $column, CriterionType $type): array
    {
        if ($type === CriterionType::Benefit) {
            $max = max($column);
            if ($max == 0.0) {
                throw new InvalidMatrix('Cannot normalize a benefit criterion whose maximum is zero.');
            }

            return array_map(static fn(float $x): float => $x / $max, $column);
        }

        $min = min($column);
        if ($min <= 0.0) {
            throw new InvalidMatrix('Cost criteria must have strictly positive values for min/x normalization.');
        }

        return array_map(static fn(float $x): float => $min / $x, $column);
    }
}
