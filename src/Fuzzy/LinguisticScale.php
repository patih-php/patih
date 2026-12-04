<?php

declare(strict_types=1);

namespace Patih\Fuzzy;

use Patih\Exception\InvalidMatrix;
use Patih\Lang\Lang;

/** Maps linguistic terms ("Baik", "Very High") to triangular fuzzy numbers; terms match case-insensitively. */
final readonly class LinguisticScale
{
    /** @var array<string, TriangularFuzzyNumber> */
    private array $lookup;

    /** @param array<string, TriangularFuzzyNumber> $terms label => fuzzy number, in ascending order of the label's strength */
    public function __construct(private array $terms)
    {
        if ($terms === []) {
            throw new InvalidMatrix('A linguistic scale needs at least one term.');
        }
        $lookup = [];
        foreach ($terms as $label => $tfn) {
            $lookup[self::key((string) $label)] = $tfn;
        }
        $this->lookup = $lookup;
    }

    /**
     * Five-level rating scale on 1–9: (1,1,3) (1,3,5) (3,5,7) (5,7,9) (7,9,9). Positive lower bounds, so it is safe
     * for cost criteria. Labels: id "Sangat Rendah … Sangat Tinggi", en "Very Low … Very High".
     */
    public static function ratings(?string $locale = null): self
    {
        return self::fiveLevel($locale, [[1, 1, 3], [1, 3, 5], [3, 5, 7], [5, 7, 9], [7, 9, 9]]);
    }

    /**
     * Five-level importance scale on [0, 1]: (0,0,.25) (0,.25,.5) (.25,.5,.75) (.5,.75,1) (.75,1,1), for criteria weights.
     */
    public static function importance(?string $locale = null): self
    {
        return self::fiveLevel($locale, [[0, 0, 0.25], [0, 0.25, 0.5], [0.25, 0.5, 0.75], [0.5, 0.75, 1], [0.75, 1, 1]]);
    }

    /**
     * @param string|int|float|TriangularFuzzyNumber $raw a term, a crisp number, or a fuzzy number
     * @return TriangularFuzzyNumber|null null when the term is unknown
     */
    public function convert(string|int|float|TriangularFuzzyNumber $raw): ?TriangularFuzzyNumber
    {
        if ($raw instanceof TriangularFuzzyNumber) {
            return $raw;
        }
        if (is_string($raw)) {
            return is_numeric($raw) ? TriangularFuzzyNumber::crisp((float) $raw) : ($this->lookup[self::key($raw)] ?? null);
        }

        return TriangularFuzzyNumber::crisp((float) $raw);
    }

    /** @return array<string, TriangularFuzzyNumber> */
    public function terms(): array
    {
        return $this->terms;
    }

    /** @param list<array{int|float, int|float, int|float}> $numbers */
    private static function fiveLevel(?string $locale, array $numbers): self
    {
        $labels = match ($locale ?? Lang::default()) {
            'en' => ['Very Low', 'Low', 'Medium', 'High', 'Very High'],
            default => ['Sangat Rendah', 'Rendah', 'Sedang', 'Tinggi', 'Sangat Tinggi'],
        };
        $terms = [];
        foreach ($labels as $i => $label) {
            $terms[$label] = TriangularFuzzyNumber::fromArray($numbers[$i]);
        }

        return new self($terms);
    }

    private static function key(string $label): string
    {
        return mb_strtolower(trim($label));
    }
}
