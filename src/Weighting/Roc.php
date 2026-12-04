<?php

declare(strict_types=1);

namespace Patih\Weighting;

/** Rank Order Centroid: w_i = (1/n) Σ_{k=i..n} 1/k (Barron & Barrett 1996). */
final readonly class Roc extends AbstractRankWeighting
{
    protected function weightAt(int $rank, int $n): float
    {
        $sum = 0.0;
        for ($k = $rank; $k <= $n; $k++) {
            $sum += 1.0 / $k;
        }

        return $sum / $n;
    }

    protected function stepKey(): string
    {
        return 'weights.roc';
    }
}
