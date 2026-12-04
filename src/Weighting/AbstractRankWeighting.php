<?php

declare(strict_types=1);

namespace Patih\Weighting;

use Patih\Domain\NumericMatrix;
use Patih\Exception\InvalidMatrix;
use Patih\Trace\Step;
use Patih\Trace\TraceRecorder;

/** Weights derived from a ranking of criteria by importance (most important first). */
abstract readonly class AbstractRankWeighting implements WeightingMethod
{
    /** @param list<string> $order criterion codes, most important first */
    public function __construct(private array $order) {}

    final public function weigh(array $criteria, NumericMatrix $data, TraceRecorder $trace): array
    {
        $codes = array_map(static fn($c): string => $c->code, $criteria);
        $sorted = $this->order;
        sort($sorted);
        $expected = $codes;
        sort($expected);
        if ($sorted !== $expected) {
            throw new InvalidMatrix('The importance order must list every criterion exactly once.');
        }

        $n = count($this->order);
        $weights = [];
        $rows = [];
        foreach ($this->order as $i => $code) {
            $weights[$code] = $trace->round($this->weightAt($i + 1, $n));
            $rows[$code] = [$i + 1, $weights[$code]];
        }
        $trace->record(new Step($this->stepKey(), ['col.rank', 'col.weight'], $rows));

        return $weights;
    }

    /** @param int<1, max> $rank 1-based */
    abstract protected function weightAt(int $rank, int $n): float;

    abstract protected function stepKey(): string;
}
