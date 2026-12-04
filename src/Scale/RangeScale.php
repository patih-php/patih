<?php

declare(strict_types=1);

namespace Patih\Scale;

use Patih\Exception\InvalidMatrix;

/** Numeric ranges to scores; each range is [from, to) and `null` leaves that side unbounded. */
final readonly class RangeScale implements Scale
{
    /** @param list<array{0: int|float|null, 1: int|float|null, 2: int|float}> $ranges [from, to, score] */
    public function __construct(private array $ranges)
    {
        if ($ranges === []) {
            throw new InvalidMatrix('A range scale needs at least one range.');
        }
    }

    public function convert(int|float|string $raw): ?float
    {
        if (!is_numeric($raw)) {
            return null;
        }
        $value = (float) $raw;
        foreach ($this->ranges as [$from, $to, $score]) {
            if (($from === null || $value >= $from) && ($to === null || $value < $to)) {
                return (float) $score;
            }
        }

        return null;
    }

    public function describe(): array
    {
        $rules = [];
        foreach ($this->ranges as [$from, $to, $score]) {
            $label = match (true) {
                $from === null => "< $to",
                $to === null => ">= $from",
                default => "$from – < $to",
            };
            $rules[$label] = (float) $score;
        }

        return $rules;
    }
}
