<?php

declare(strict_types=1);

use Patih\Domain\CriterionType;
use Patih\Domain\DecisionMatrix;
use Patih\Method\CostHandling;
use Patih\Method\WeightedProduct;
use Patih\Patih;
use Patih\Trace\Compare\DiscrepancyCause;
use Patih\Trace\Compare\TraceComparator;
use Patih\Trace\Trace;

function comparatorMatrix(): DecisionMatrix
{
    return Patih::matrix()
        ->criterion('C1', 'Quality', CriterionType::Benefit, 40)
        ->criterion('C2', 'Price', CriterionType::Cost, 60)
        ->alternative('A1', [7.5, 120])
        ->alternative('A2', [6, 95])
        ->alternative('A3', [9, 150])
        ->build();
}

/**
 * Reference tables for the given step keys, taken from a trace.
 *
 * @param list<string> $keys
 *
 * @return array<string, array<string, list<float>>>
 */
function referenceFrom(Trace $trace, array $keys): array
{
    $reference = [];
    foreach ($trace->steps as $step) {
        if (in_array($step->key, $keys, true)) {
            $reference[$step->key] = array_map(
                static fn(array $cells): array => array_map(static fn(int|float|string $cell): float => (float) $cell, array_values($cells)),
                $step->rows,
            );
        }
    }

    return $reference;
}

it('finds no discrepancy when the reference is the method\'s own full-precision trace', function () {
    $matrix = comparatorMatrix();
    $reference = referenceFrom(Patih::method('saw')->evaluate($matrix)->trace(), ['matrix.normalized', 'scores']);

    $diagnosis = (new TraceComparator())->diagnose(Patih::method('saw'), $matrix, $reference);

    expect($diagnosis->cause)->toBe(DiscrepancyCause::None)
        ->and($diagnosis->comparison->matches())->toBeTrue()
        ->and($diagnosis->comparison->firstDivergence())->toBeNull()
        ->and($diagnosis->reproduced())->toBeTrue();
});

it('attributes a mismatch to step rounding and reports the decimals', function () {
    $matrix = comparatorMatrix();
    $printed = Patih::method('topsis')->roundEachStep(2)->evaluate($matrix)->trace();
    $reference = referenceFrom($printed, ['matrix.normalized', 'matrix.weighted', 'scores']);

    $strict = new TraceComparator(1e-9);
    expect($strict->compare(Patih::method('topsis')->evaluate($matrix)->trace(), $reference)->matches())->toBeFalse();

    $diagnosis = $strict->diagnose(Patih::method('topsis'), $matrix, $reference);

    expect($diagnosis->cause)->toBe(DiscrepancyCause::Rounding)
        ->and($diagnosis->roundingDecimals)->toBe(2)
        ->and($diagnosis->variant)->toBeNull();
});

it('attributes a mismatch to another method variant, with or without rounding', function () {
    $matrix = comparatorMatrix();
    $ratio = new WeightedProduct(CostHandling::NormalizedRatio);
    $variants = ['wp-normalized-ratio' => $ratio];
    $comparator = new TraceComparator(1e-9);

    $exact = referenceFrom($ratio->evaluate($matrix)->trace(), ['wp.s', 'wp.v']);
    $diagnosis = $comparator->diagnose(Patih::method('wp'), $matrix, $exact, $variants);
    expect($diagnosis->cause)->toBe(DiscrepancyCause::Variant)
        ->and($diagnosis->variant)->toBe('wp-normalized-ratio')
        ->and($diagnosis->roundingDecimals)->toBeNull();

    $printed = referenceFrom($ratio->roundEachStep(3)->evaluate($matrix)->trace(), ['wp.s', 'wp.v']);
    $diagnosis = $comparator->diagnose(Patih::method('wp'), $matrix, $printed, $variants);
    expect($diagnosis->cause)->toBe(DiscrepancyCause::Variant)
        ->and($diagnosis->variant)->toBe('wp-normalized-ratio')
        ->and($diagnosis->roundingDecimals)->toBe(3);
});

it('names the first diverging step when nothing explains the difference', function () {
    $matrix = comparatorMatrix();
    $reference = referenceFrom(Patih::method('saw')->evaluate($matrix)->trace(), ['matrix.normalized', 'scores']);
    $reference['scores']['A2'][0] += 0.05;   // an arithmetic slip in the printed score

    $diagnosis = (new TraceComparator())->diagnose(Patih::method('saw'), $matrix, $reference);

    expect($diagnosis->cause)->toBe(DiscrepancyCause::Unexplained)
        ->and($diagnosis->reproduced())->toBeFalse()
        ->and($diagnosis->comparison->firstDivergence())->toBe('scores')
        ->and($diagnosis->comparison->deviations[0]->withinTolerance)->toBeTrue()      // matrix.normalized agrees
        ->and($diagnosis->comparison->deviations[1]->worstCell)->toBe('A2#0')
        ->and($diagnosis->comparison->deviations[1]->maxAbsDeviation)->toEqualWithDelta(0.05, 1e-9);
});

it('reports the earliest step in calculation order, not in reference order', function () {
    $matrix = comparatorMatrix();
    $trace = Patih::method('saw')->evaluate($matrix)->trace();
    $reference = referenceFrom($trace, ['scores', 'matrix.normalized']);   // reference lists scores first
    $reference['matrix.normalized']['A1'][1] += 0.1;
    $reference['scores']['A1'][0] += 0.1;

    expect((new TraceComparator())->compare($trace, $reference)->firstDivergence())->toBe('matrix.normalized');
});

it('flags structural problems: missing rows, missing cells and steps the method does not produce', function () {
    $trace = Patih::method('saw')->evaluate(comparatorMatrix())->trace();
    $comparator = new TraceComparator();

    $missingRow = $comparator->compare($trace, ['scores' => ['A1' => [0.9], 'A9' => [0.5]]]);
    expect($missingRow->matches())->toBeFalse()
        ->and($missingRow->deviations[0]->structural)->toBeTrue()
        ->and($missingRow->deviations[0]->worstCell)->toBe('A9#0');

    $missingCell = $comparator->compare($trace, ['scores' => ['A1' => [0.9, 0.1]]]);
    expect($missingCell->deviations[0]->structural)->toBeTrue();

    $unknown = $comparator->compare($trace, ['topsis.ideal' => ['best' => [1.0]]]);
    expect($unknown->matches())->toBeFalse()
        ->and($unknown->unmatchedKeys)->toBe(['topsis.ideal'])
        ->and($unknown->firstDivergence())->toBe('topsis.ideal');
});

it('ignores non-numeric reference cells and steps absent from the reference', function () {
    $trace = Patih::method('saw')->evaluate(comparatorMatrix())->trace();
    $scores = referenceFrom($trace, ['scores'])['scores'];
    $mixed = ['scores' => [...$scores, 'A1' => ['n/a']]];

    $comparison = (new TraceComparator())->compare($trace, $mixed);

    expect($comparison->deviations)->toHaveCount(1)
        ->and($comparison->matches())->toBeTrue();
});

it('derives the tolerance of printed tables and validates its arguments', function () {
    expect(TraceComparator::forPrintedDecimals(2)->tolerance)->toBe(0.005)
        ->and(TraceComparator::forPrintedDecimals(0)->tolerance)->toBe(0.5);

    // a score printed as 0.87 matches 0.8718 at two printed decimals, and not at four
    $trace = Patih::method('saw')->evaluate(comparatorMatrix())->trace();
    $actual = referenceFrom($trace, ['scores'])['scores']['A2'][0];
    $printed = ['scores' => ['A2' => [round($actual, 2)]]];
    expect(TraceComparator::forPrintedDecimals(2)->compare($trace, $printed)->matches())->toBeTrue()
        ->and(TraceComparator::forPrintedDecimals(6)->compare($trace, $printed)->matches())->toBeFalse();

    expect(fn() => new TraceComparator(-1.0))->toThrow(InvalidArgumentException::class)
        ->and(fn() => new TraceComparator(NAN))->toThrow(InvalidArgumentException::class)
        ->and(fn() => TraceComparator::forPrintedDecimals(-1))->toThrow(InvalidArgumentException::class)
        ->and(fn() => (new TraceComparator())->diagnose(Patih::method('saw'), comparatorMatrix(), [], [], 0))
        ->toThrow(InvalidArgumentException::class);
});
