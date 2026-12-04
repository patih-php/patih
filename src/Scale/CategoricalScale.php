<?php

declare(strict_types=1);

namespace Patih\Scale;

use Patih\Exception\InvalidMatrix;

/** Labels to scores, matched case-insensitively after trimming. */
final readonly class CategoricalScale implements Scale
{
    /** @var array<string, float> */
    private array $map;

    /** @param array<string, int|float> $labels label => score */
    public function __construct(private array $labels)
    {
        if ($labels === []) {
            throw new InvalidMatrix('A categorical scale needs at least one label.');
        }
        $map = [];
        foreach ($labels as $label => $score) {
            $map[self::key((string) $label)] = (float) $score;
        }
        $this->map = $map;
    }

    public function convert(int|float|string $raw): ?float
    {
        return $this->map[self::key((string) $raw)] ?? null;
    }

    public function describe(): array
    {
        return array_map(static fn(int|float $s): float => (float) $s, $this->labels);
    }

    private static function key(string $label): string
    {
        return mb_strtolower(trim($label));
    }
}
