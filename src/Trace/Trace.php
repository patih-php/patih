<?php

declare(strict_types=1);

namespace Patih\Trace;

final readonly class Trace
{
    /**
     * @param list<Step> $steps
     * @param string|null $rounding human-readable rounding policy, null when computed at full precision
     */
    public function __construct(public array $steps, public ?string $rounding = null) {}
}
