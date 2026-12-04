<?php

declare(strict_types=1);

namespace Patih\Exception;

final class UnmappedValue extends PatihException
{
    public static function for(string $alternative, string $criterion, mixed $value): self
    {
        return new self(sprintf(
            'Value %s of alternative "%s" on criterion "%s" cannot be converted to a number; add it to the criterion scale.',
            var_export($value, true),
            $alternative,
            $criterion,
        ));
    }
}
