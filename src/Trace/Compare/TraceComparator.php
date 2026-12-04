<?php

declare(strict_types=1);

namespace Patih\Trace\Compare;

use InvalidArgumentException;
use Patih\Domain\DecisionMatrix;
use Patih\Method\Method;
use Patih\Trace\Step;
use Patih\Trace\Trace;

/**
 * Compares published step tables (a thesis's Chapter IV tables) with a calculation trace and explains differences.
 *
 * Reference tables are keyed by step key ('matrix.normalized', 'scores', ...), then by row label (alternative or
 * criterion code), then a list of numbers in column order. Only numeric reference cells are compared and only steps
 * present in the reference are examined, so a reference may cover just the tables a paper prints.
 */
final readonly class TraceComparator
{
    /** Absorbs binary floating-point noise at the tolerance boundary. */
    private const SLACK = 1e-12;

    /** @param float $tolerance largest accepted absolute difference per cell */
    public function __construct(public float $tolerance = 1e-9)
    {
        if (!is_finite($tolerance) || $tolerance < 0) {
            throw new InvalidArgumentException('Tolerance must be a finite number, zero or greater.');
        }
    }

    /** Tolerance for tables printed with the given number of decimals: half a unit in the last printed place. */
    public static function forPrintedDecimals(int $decimals): self
    {
        if ($decimals < 0 || $decimals > 15) {
            throw new InvalidArgumentException('Printed decimals must be between 0 and 15.');
        }

        return new self(0.5 * 10 ** -$decimals);
    }

    /** @param array<string, array<string, array<int|float|string>>> $reference */
    public function compare(Trace $trace, array $reference): TraceComparison
    {
        $deviations = [];
        $seen = [];
        foreach ($trace->steps as $step) {
            if (!isset($reference[$step->key]) || isset($seen[$step->key])) {
                continue;
            }
            $seen[$step->key] = true;
            $deviations[] = $this->deviation($step, $reference[$step->key]);
        }

        return new TraceComparison(
            $deviations,
            array_values(array_filter(array_keys($reference), static fn(string $key): bool => !isset($seen[$key]))),
            $this->tolerance,
        );
    }

    /**
     * Explains why a method does not reproduce the reference: at full precision it may already match, otherwise
     * step rounding (1..$maxDecimals decimals, rounded values fed forward) is tried, then each named variant at
     * full precision and with step rounding.
     *
     * @param array<string, array<string, array<int|float|string>>> $reference
     * @param array<string, Method>                                 $variants  name => alternative configuration of the method
     */
    public function diagnose(Method $method, DecisionMatrix $matrix, array $reference, array $variants = [], int $maxDecimals = 6): Diagnosis
    {
        if ($maxDecimals < 1 || $maxDecimals > 12) {
            throw new InvalidArgumentException('Max decimals must be between 1 and 12.');
        }

        $base = $this->compare($method->evaluate($matrix)->trace(), $reference);
        if ($base->matches()) {
            return new Diagnosis(DiscrepancyCause::None, $base);
        }
        for ($d = 1; $d <= $maxDecimals; $d++) {
            $rounded = $this->compare($method->roundEachStep($d)->evaluate($matrix)->trace(), $reference);
            if ($rounded->matches()) {
                return new Diagnosis(DiscrepancyCause::Rounding, $rounded, roundingDecimals: $d);
            }
        }
        foreach ($variants as $name => $variant) {
            $name = (string) $name;
            $comparison = $this->compare($variant->evaluate($matrix)->trace(), $reference);
            if ($comparison->matches()) {
                return new Diagnosis(DiscrepancyCause::Variant, $comparison, variant: $name);
            }
            for ($d = 1; $d <= $maxDecimals; $d++) {
                $rounded = $this->compare($variant->roundEachStep($d)->evaluate($matrix)->trace(), $reference);
                if ($rounded->matches()) {
                    return new Diagnosis(DiscrepancyCause::Variant, $rounded, roundingDecimals: $d, variant: $name);
                }
            }
        }

        return new Diagnosis(DiscrepancyCause::Unexplained, $base);
    }

    /** @param array<string, array<int|float|string>> $table */
    private function deviation(Step $step, array $table): StepDeviation
    {
        $max = 0.0;
        $worst = null;
        $structuralCell = null;
        foreach ($table as $row => $cells) {
            $actual = $step->rows[$row] ?? null;
            foreach (array_values($cells) as $i => $expected) {
                if (!is_int($expected) && !is_float($expected)) {
                    continue;
                }
                $value = $actual[$i] ?? null;
                if ($actual === null || (!is_int($value) && !is_float($value))) {
                    $max = INF;
                    $structuralCell ??= $row . '#' . $i;
                    continue;
                }
                $difference = abs($value - $expected);
                if ($difference > $max && $structuralCell === null) {
                    $max = $difference;
                    $worst = $row . '#' . $i;
                }
            }
        }

        $structural = $structuralCell !== null;

        return new StepDeviation($step->key, $max, $structuralCell ?? $worst, $structural, !$structural && $max <= $this->tolerance + self::SLACK);
    }
}
