<?php

declare(strict_types=1);

namespace Patih\Method;

use Patih\Exception\InvalidMatrix;

/**
 * PROMETHEE generalized preference functions P(d), d = advantage of a over b on one criterion (Brans & Vincke 1985).
 * Thresholds are in the criterion's own (numeric) units. Build with the static factories:
 * `Preference::Usual()`, `UShape(q)`, `VShape(p)`, `Level(q, p)`, `Linear(q, p)`, `Gaussian(s)`.
 */
final readonly class Preference
{
    private function __construct(
        private string $kind,
        private float $q = 0.0,
        private float $p = 0.0,
        private float $s = 0.0,
    ) {}

    /** P = 1 for any positive difference. */
    public static function Usual(): self
    {
        return new self('usual');
    }

    /** P = 0 up to the indifference threshold q, then 1. */
    public static function UShape(float $q): self
    {
        self::require($q >= 0.0, 'q must be zero or greater');

        return new self('ushape', q: $q);
    }

    /** P grows linearly from 0 to 1 over [0, p]. */
    public static function VShape(float $p): self
    {
        self::require($p > 0.0, 'p must be greater than zero');

        return new self('vshape', p: $p);
    }

    /** P = 0 up to q, 0.5 up to p, then 1. */
    public static function Level(float $q, float $p): self
    {
        self::require($q >= 0.0 && $p > $q, 'thresholds must satisfy 0 <= q < p');

        return new self('level', q: $q, p: $p);
    }

    /** V-shape with indifference: 0 up to q, linear between q and p, then 1. */
    public static function Linear(float $q, float $p): self
    {
        self::require($q >= 0.0 && $p > $q, 'thresholds must satisfy 0 <= q < p');

        return new self('linear', q: $q, p: $p);
    }

    /** P = 1 - exp(-d² / 2s²) for positive d. */
    public static function Gaussian(float $s): self
    {
        self::require($s > 0.0, 's must be greater than zero');

        return new self('gaussian', s: $s);
    }

    public function value(float $d): float
    {
        return match ($this->kind) {
            'usual' => $d > 0.0 ? 1.0 : 0.0,
            'ushape' => $d > $this->q ? 1.0 : 0.0,
            'vshape' => $d <= 0.0 ? 0.0 : min($d / $this->p, 1.0),
            'level' => $d <= $this->q ? 0.0 : ($d <= $this->p ? 0.5 : 1.0),
            'linear' => $d <= $this->q ? 0.0 : min(($d - $this->q) / ($this->p - $this->q), 1.0),
            default => $d <= 0.0 ? 0.0 : 1.0 - exp(-($d * $d) / (2.0 * $this->s * $this->s)),
        };
    }

    private static function require(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new InvalidMatrix('Invalid PROMETHEE preference function: ' . $message . '.');
        }
    }
}
