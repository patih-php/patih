<?php

declare(strict_types=1);

namespace Patih\Domain;

use Patih\Exception\InvalidMatrix;

/** Immutable alternatives × criteria matrix of floats (after Scale conversion). */
final readonly class NumericMatrix
{
    /**
     * @param non-empty-list<string>             $alternatives alternative codes, in order
     * @param list<string>                     $criteria     criterion codes, in order
     * @param array<string, array<string, float>> $cells     alternative code => criterion code => value
     */
    public function __construct(
        public array $alternatives,
        public array $criteria,
        public array $cells,
    ) {}

    public function get(string $alternative, string $criterion): float
    {
        return $this->cells[$alternative][$criterion]
            ?? throw new InvalidMatrix(sprintf('No numeric value for "%s" / "%s".', $alternative, $criterion));
    }

    /** @return non-empty-list<float> values of one criterion, in alternative order */
    public function column(string $criterion): array
    {
        return array_map(fn(string $a): float => $this->get($a, $criterion), $this->alternatives);
    }

    /** @param list<float> $values aligned with {@see self::$alternatives} */
    public function withColumn(string $criterion, array $values): self
    {
        $cells = $this->cells;
        foreach ($this->alternatives as $i => $alternative) {
            $cells[$alternative][$criterion] = $values[$i];
        }

        return new self($this->alternatives, $this->criteria, $cells);
    }

    /** @param callable(float): float $fn */
    public function map(callable $fn): self
    {
        $cells = [];
        foreach ($this->alternatives as $a) {
            foreach ($this->criteria as $c) {
                $cells[$a][$c] = $fn($this->get($a, $c));
            }
        }

        return new self($this->alternatives, $this->criteria, $cells);
    }

    /** @return array<string, list<float>> alternative code => values in criteria order */
    public function rows(): array
    {
        $rows = [];
        foreach ($this->alternatives as $a) {
            $rows[$a] = array_map(fn(string $c): float => $this->get($a, $c), $this->criteria);
        }

        return $rows;
    }
}
