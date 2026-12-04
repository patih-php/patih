<?php

declare(strict_types=1);

namespace Patih\Fuzzy;

use Patih\Exception\InvalidMatrix;
use Stringable;

/** Triangular fuzzy number (l, m, u) with l ≤ m ≤ u. Immutable. */
final readonly class TriangularFuzzyNumber implements Stringable
{
    public function __construct(public float $l, public float $m, public float $u)
    {
        if (!is_finite($l) || !is_finite($m) || !is_finite($u) || $l > $m || $m > $u) {
            throw new InvalidMatrix(sprintf('A triangular fuzzy number needs finite l ≤ m ≤ u, got (%s, %s, %s).', $l, $m, $u));
        }
    }

    public static function crisp(float $value): self
    {
        return new self($value, $value, $value);
    }

    /** @param array<mixed> $triple exactly three numbers [l, m, u] */
    public static function fromArray(array $triple): self
    {
        $values = array_values($triple);
        if (count($values) !== 3 || !is_numeric($values[0]) || !is_numeric($values[1]) || !is_numeric($values[2])) {
            throw new InvalidMatrix('A triangular fuzzy number needs exactly three numbers [l, m, u].');
        }

        return new self((float) $values[0], (float) $values[1], (float) $values[2]);
    }

    public function add(self $other): self
    {
        return new self($this->l + $other->l, $this->m + $other->m, $this->u + $other->u);
    }

    /** Component-wise product, the usual approximation for positive triangular numbers. */
    public function multiply(self $other): self
    {
        if ($this->l < 0.0 || $other->l < 0.0) {
            throw new InvalidMatrix('Fuzzy multiplication is defined here for non-negative numbers only.');
        }

        return new self($this->l * $other->l, $this->m * $other->m, $this->u * $other->u);
    }

    /** (1/u, 1/m, 1/l); needs l > 0. */
    public function reciprocal(): self
    {
        if ($this->l <= 0.0) {
            throw new InvalidMatrix('The reciprocal of a fuzzy number needs a strictly positive lower bound.');
        }

        return new self(1.0 / $this->u, 1.0 / $this->m, 1.0 / $this->l);
    }

    /**
     * Applies a monotone function to each component, e.g. rounding.
     *
     * @param callable(float): float $fn
     */
    public function map(callable $fn): self
    {
        return new self($fn($this->l), $fn($this->m), $fn($this->u));
    }

    /** Centroid (l + m + u) / 3. */
    public function defuzzify(): float
    {
        return ($this->l + $this->m + $this->u) / 3.0;
    }

    /** Degree of possibility V(this ≥ other) (Chang 1996). */
    public function possibilityGeq(self $other): float
    {
        if ($this->m >= $other->m) {
            return 1.0;
        }
        if ($other->l >= $this->u) {
            return 0.0;
        }

        return ($other->l - $this->u) / (($this->m - $this->u) - ($other->m - $other->l));
    }

    /** Vertex distance √(⅓ Σ (a_k − b_k)²) (Chen 2000). */
    public function distance(self $other): float
    {
        return sqrt((($this->l - $other->l) ** 2 + ($this->m - $other->m) ** 2 + ($this->u - $other->u) ** 2) / 3.0);
    }

    public function __toString(): string
    {
        $format = static fn(float $v): string => rtrim(rtrim(number_format($v, 6, '.', ''), '0'), '.');

        return '(' . $format($this->l) . ', ' . $format($this->m) . ', ' . $format($this->u) . ')';
    }
}
