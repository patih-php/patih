<?php

declare(strict_types=1);

namespace Patih\Normalization;

use Patih\Domain\CriterionType;
use Patih\Exception\InvalidMatrix;

/** Benefit x/max, cost 1 - x/max (same convention as pymcdm's max normalization). */
final class Max implements Normalizer
{
    public function normalize(array $column, CriterionType $type): array
    {
        $max = max($column);
        if ($max == 0.0) {
            throw new InvalidMatrix('Cannot max-normalize a criterion whose maximum is zero.');
        }

        return array_map(
            static fn(float $x): float => $type === CriterionType::Benefit ? $x / $max : 1.0 - $x / $max,
            $column,
        );
    }
}
