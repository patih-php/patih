<?php

declare(strict_types=1);

namespace Patih\Scale;

/** Converts a raw cell value (salary, "Sangat Baik" …) into a crisp numeric score (konversi nilai). */
interface Scale
{
    /** @return float|null null when the value is not covered by the scale */
    public function convert(int|float|string $raw): ?float;

    /** @return array<string, float> human-readable rule => score, recorded in the trace */
    public function describe(): array;
}
