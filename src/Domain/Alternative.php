<?php

declare(strict_types=1);

namespace Patih\Domain;

use Patih\Exception\InvalidMatrix;

final readonly class Alternative
{
    public function __construct(
        public string $code,
        public string $name = '',
    ) {
        if ($code === '') {
            throw new InvalidMatrix('Alternative code must not be empty.');
        }
    }

    public function label(): string
    {
        return $this->name !== '' ? $this->name : $this->code;
    }
}
