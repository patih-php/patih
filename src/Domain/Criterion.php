<?php

declare(strict_types=1);

namespace Patih\Domain;

use Patih\Exception\InvalidMatrix;
use Patih\Scale\Scale;

final readonly class Criterion
{
    public function __construct(
        public string $code,
        public string $name,
        public CriterionType $type,
        public ?float $weight = null,
        public ?Scale $scale = null,
    ) {
        if ($code === '') {
            throw new InvalidMatrix('Criterion code must not be empty.');
        }
        if ($weight !== null && ($weight < 0.0 || !is_finite($weight))) {
            throw new InvalidMatrix(sprintf('Weight of criterion "%s" must be a non-negative number.', $code));
        }
    }

    public function isBenefit(): bool
    {
        return $this->type === CriterionType::Benefit;
    }
}
