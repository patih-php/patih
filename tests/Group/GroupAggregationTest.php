<?php

declare(strict_types=1);

use Patih\Domain\CriterionType;
use Patih\Exception\InvalidMatrix;
use Patih\Exception\UnmappedValue;
use Patih\Group\GroupAggregation;
use Patih\Group\Mean;
use Patih\Patih;
use Patih\Scale\CategoricalScale;
use Patih\Weighting\AhpPairwise;

it('combines pairwise matrices with the geometric mean and keeps reciprocity', function () {
    $combined = GroupAggregation::pairwise([
        [[1, 2], [0.5, 1]],
        [[1, 8], [0.125, 1]],
    ]);

    expect($combined[0][1])->toEqualWithDelta(4.0, 1e-12)
        ->and($combined[1][0])->toEqualWithDelta(0.25, 1e-12)
        ->and($combined[0][0])->toEqualWithDelta(1.0, 1e-12);
});

it('feeds the group pairwise matrix into AHP weighting', function () {
    $combined = GroupAggregation::pairwise([[[1, 3], [1 / 3, 1]], [[1, 3], [1 / 3, 1]]]);
    $matrix = Patih::matrix()
        ->criterion('C1', 'a', CriterionType::Benefit)
        ->criterion('C2', 'b', CriterionType::Benefit)
        ->alternative('A1', [1, 0])
        ->alternative('A2', [0, 1])
        ->build();

    $result = Patih::method('saw')->weightedBy(new AhpPairwise($combined))->evaluate($matrix);

    expect(stepOf($result, 'weights.normalized')->rows['C1'][1])->toEqualWithDelta(0.75, 1e-9);
});

it('rejects group pairwise input of mismatched size or with non-positive judgments', function () {
    expect(fn() => GroupAggregation::pairwise([[[1, 2], [0.5, 1]], [[1]]]))->toThrow(InvalidMatrix::class, '#2');
    expect(fn() => GroupAggregation::pairwise([[[1, 0], [1, 1]]]))->toThrow(InvalidMatrix::class, 'positive');
    expect(fn() => GroupAggregation::pairwise([]))->toThrow(InvalidMatrix::class);
});

/**
 * @param array<int|string, int|float|string> $a1
 * @param array<int|string, int|float|string> $a2
 */
function expertMatrix(array $a1, array $a2): \Patih\Domain\DecisionMatrix
{
    return Patih::matrix()
        ->criterion('C1', 'Sikap', CriterionType::Benefit, 1, new CategoricalScale(['Kurang' => 1, 'Baik' => 3, 'Sangat Baik' => 5]))
        ->criterion('C2', 'Biaya', CriterionType::Cost, 1)
        ->alternative('A1', $a1)
        ->alternative('A2', $a2)
        ->build();
}

it('averages decision makers ratings, applying scales first', function () {
    $group = GroupAggregation::ratings([
        expertMatrix(['Baik', 10], ['Kurang', 20]),
        expertMatrix(['Sangat Baik', 30], ['Baik', 40]),
    ]);

    expect($group->value('A1', 'C1'))->toBe(4.0)
        ->and($group->value('A1', 'C2'))->toBe(20.0)
        ->and($group->value('A2', 'C1'))->toBe(2.0)
        ->and($group->criteria[0]->scale)->toBeNull()
        ->and($group->criteria[1]->type)->toBe(CriterionType::Cost);

    // the aggregated matrix is a normal DecisionMatrix
    expect(Patih::method('saw')->evaluate($group)->best())->toBe('A1');
});

it('supports the geometric mean and validates its input', function () {
    $group = GroupAggregation::ratings([
        expertMatrix(['Baik', 4], ['Baik', 1]),
        expertMatrix(['Baik', 9], ['Baik', 1]),
    ], Mean::Geometric);

    expect($group->value('A1', 'C2'))->toEqualWithDelta(6.0, 1e-12);

    expect(fn() => GroupAggregation::ratings([expertMatrix(['Buruk', 1], ['Baik', 1])]))->toThrow(UnmappedValue::class);
    expect(fn() => GroupAggregation::ratings([expertMatrix(['Baik', 0], ['Baik', 1])], Mean::Geometric))->toThrow(InvalidMatrix::class, 'positive');
    expect(fn() => GroupAggregation::ratings([
        expertMatrix(['Baik', 1], ['Baik', 1]),
        Patih::matrix()->criterion('X', 'x', CriterionType::Benefit)->alternative('A1', [1])->build(),
    ]))->toThrow(InvalidMatrix::class, 'different criteria');
});
