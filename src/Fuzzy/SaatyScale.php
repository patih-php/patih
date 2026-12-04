<?php

declare(strict_types=1);

namespace Patih\Fuzzy;

use Patih\Exception\InvalidMatrix;

/**
 * Saaty's 1–9 judgments as triangular fuzzy numbers: 1 → (1,1,1), x → (x−1, x, x+1) for 2…8, 9 → (9,9,9);
 * a judgment 1/x becomes the reciprocal of the number for x. This is the convention most Indonesian fuzzy-AHP
 * theses use; supply TriangularFuzzyNumber cells instead to use any other table.
 */
final class SaatyScale
{
    /** @var array<int, array{int, int, int}> */
    private const TABLE = [
        1 => [1, 1, 1], 2 => [1, 2, 3], 3 => [2, 3, 4], 4 => [3, 4, 5], 5 => [4, 5, 6],
        6 => [5, 6, 7], 7 => [6, 7, 8], 8 => [7, 8, 9], 9 => [9, 9, 9],
    ];

    public static function fuzzify(int|float $judgment): TriangularFuzzyNumber
    {
        if ($judgment <= 0) {
            throw new InvalidMatrix(sprintf('A Saaty judgment must be positive, got %s.', $judgment));
        }
        $reciprocal = $judgment < 1;
        $step = (int) round($reciprocal ? 1.0 / $judgment : (float) $judgment);
        $exact = $reciprocal ? 1.0 / $judgment : (float) $judgment;
        if ($step < 1 || $step > 9 || abs($exact - $step) > 1e-9) {
            throw new InvalidMatrix(sprintf('A Saaty judgment must be an integer 1–9 or its reciprocal, got %s; give a TriangularFuzzyNumber instead.', $judgment));
        }

        $tfn = TriangularFuzzyNumber::fromArray(self::TABLE[$step]);

        return $reciprocal ? $tfn->reciprocal() : $tfn;
    }
}
