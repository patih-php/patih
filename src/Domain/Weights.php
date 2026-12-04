<?php

declare(strict_types=1);

namespace Patih\Domain;

use Patih\Exception\InvalidMatrix;

final readonly class Weights
{
    /** @param array<string, float> $values criterion code => weight */
    public function __construct(public array $values) {}

    /**
     * Scales any non-negative weights (0.25, 25, 1–5 …) so they sum to 1.
     *
     * @param array<string, float> $raw
     */
    public static function normalize(array $raw): self
    {
        foreach ($raw as $code => $w) {
            if ($w < 0.0 || !is_finite($w)) {
                throw new InvalidMatrix(sprintf('Weight of criterion "%s" must be a non-negative number.', $code));
            }
        }
        $sum = array_sum($raw);
        if ($sum <= 0.0) {
            throw new InvalidMatrix('Weights must not all be zero.');
        }

        return new self(array_map(static fn(float $w): float => $w / $sum, $raw));
    }

    public function get(string $criterion): float
    {
        return $this->values[$criterion]
            ?? throw new InvalidMatrix(sprintf('No weight for criterion "%s".', $criterion));
    }
}
