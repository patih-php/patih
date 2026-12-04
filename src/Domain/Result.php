<?php

declare(strict_types=1);

namespace Patih\Domain;

use Patih\Trace\Trace;

final readonly class Result
{
    /** @param array<string, float>|null $scores null for methods that produce no scores (e.g. ELECTRE) */
    public function __construct(
        private ?array $scores,
        private Ranking $ranking,
        private Trace $trace,
    ) {}

    /** @return array<string, float>|null */
    public function scores(): ?array
    {
        return $this->scores;
    }

    public function ranking(): Ranking
    {
        return $this->ranking;
    }

    public function trace(): Trace
    {
        return $this->trace;
    }

    public function isCompleteRanking(): bool
    {
        return $this->ranking->complete;
    }

    /** Code of the top-ranked alternative (first one when tied). */
    public function best(): string
    {
        return $this->ranking->ordered()[0];
    }
}
