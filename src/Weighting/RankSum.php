<?php

declare(strict_types=1);

namespace Patih\Weighting;

/** Rank Sum: w_i = 2(n + 1 - i) / (n(n + 1)). */
final readonly class RankSum extends AbstractRankWeighting
{
    protected function weightAt(int $rank, int $n): float
    {
        return 2.0 * ($n + 1 - $rank) / ($n * ($n + 1));
    }

    protected function stepKey(): string
    {
        return 'weights.ranksum';
    }
}
