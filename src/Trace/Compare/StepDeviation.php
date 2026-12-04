<?php

declare(strict_types=1);

namespace Patih\Trace\Compare;

/** How far one reference table is from the same step in a trace. */
final readonly class StepDeviation
{
    /**
     * @param string      $key              the step key, e.g. 'matrix.normalized'
     * @param float       $maxAbsDeviation  largest absolute difference over the compared numeric cells (INF when structural)
     * @param string|null $worstCell        'row#column-index' of the largest difference, null when nothing was compared
     * @param bool        $structural       true when a reference row or cell has no counterpart in the trace
     * @param bool        $withinTolerance
     */
    public function __construct(
        public string $key,
        public float $maxAbsDeviation,
        public ?string $worstCell,
        public bool $structural,
        public bool $withinTolerance,
    ) {}
}
