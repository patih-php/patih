<?php

declare(strict_types=1);

namespace Patih\Normalization;

use Patih\Domain\CriterionType;

interface Normalizer
{
    /**
     * @param non-empty-list<float> $column raw values of one criterion, in alternative order
     * @return non-empty-list<float>
     */
    public function normalize(array $column, CriterionType $type): array;
}
