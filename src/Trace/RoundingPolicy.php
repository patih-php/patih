<?php

declare(strict_types=1);

namespace Patih\Trace;

use InvalidArgumentException;

/** Opt-in per-step rounding; rounded values feed forward to reproduce hand calculations. */
final readonly class RoundingPolicy
{
    /** @param 1|2|3|4 $mode */
    private function __construct(public ?int $decimals, public int $mode) {}

    public static function none(): self
    {
        return new self(null, PHP_ROUND_HALF_UP);
    }

    /** @param 1|2|3|4 $mode one of PHP_ROUND_HALF_* */
    public static function decimals(int $decimals, int $mode = PHP_ROUND_HALF_UP): self
    {
        if ($decimals < 0) {
            throw new InvalidArgumentException('Decimals must be zero or greater.');
        }

        return new self($decimals, $mode);
    }

    public function apply(float $value): float
    {
        return $this->decimals === null ? $value : round($value, $this->decimals, $this->mode);
    }

    public function describe(): ?string
    {
        if ($this->decimals === null) {
            return null;
        }
        $mode = match ($this->mode) {
            PHP_ROUND_HALF_DOWN => 'HALF_DOWN',
            PHP_ROUND_HALF_EVEN => 'HALF_EVEN',
            PHP_ROUND_HALF_ODD => 'HALF_ODD',
            default => 'HALF_UP',
        };

        return sprintf('round(%d, %s)', $this->decimals, $mode);
    }
}
