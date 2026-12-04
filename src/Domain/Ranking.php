<?php

declare(strict_types=1);

namespace Patih\Domain;

use Patih\Exception\InvalidMatrix;

/** Standard competition ranking (1, 2, 2, 4); input order breaks ties for ordering. */
final readonly class Ranking
{
    private const EPSILON = 1e-12;

    /** @param array<string, int> $ranks alternative code => rank */
    public function __construct(public array $ranks, public bool $complete = true) {}

    /** @param array<string, float> $scores */
    public static function fromScores(array $scores, bool $higherIsBetter = true): self
    {
        $codes = array_keys($scores);
        usort($codes, static fn(string $a, string $b): int => $higherIsBetter
            ? $scores[$b] <=> $scores[$a]
            : $scores[$a] <=> $scores[$b]);

        $ranks = [];
        $previous = null;
        $rank = 0;
        foreach ($codes as $i => $code) {
            if ($previous === null || abs($scores[$code] - $previous) >= self::EPSILON) {
                $rank = $i + 1;
                $previous = $scores[$code];
            }
            $ranks[(string) $code] = $rank;
        }

        // restore input order in the map; ordered() sorts by rank
        $inInputOrder = [];
        foreach (array_keys($scores) as $code) {
            $inInputOrder[(string) $code] = $ranks[(string) $code];
        }

        return new self($inInputOrder);
    }

    public function rankOf(string $alternative): int
    {
        return $this->ranks[$alternative]
            ?? throw new InvalidMatrix(sprintf('Unknown alternative "%s".', $alternative));
    }

    /** @return list<string> alternative codes best first (ties keep input order) */
    public function ordered(): array
    {
        $codes = array_keys($this->ranks);
        usort($codes, fn(string $a, string $b): int => $this->ranks[$a] <=> $this->ranks[$b]);

        return $codes;
    }

    public function hasTies(): bool
    {
        return count(array_unique($this->ranks)) < count($this->ranks);
    }

    public function isTied(string $alternative): bool
    {
        return count(array_keys($this->ranks, $this->rankOf($alternative), true)) > 1;
    }
}
