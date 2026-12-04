<?php

declare(strict_types=1);

use Patih\Builder\DecisionMatrixBuilder;
use Patih\Domain\CriterionType;
use Patih\Domain\DecisionMatrix;

/**
 * @return array{
 *     matrix: list<list<float>>, weights: list<float>, types: list<int>,
 *     normalizations: array<string, list<list<float>>>,
 *     saw_scores: list<float>, topsis_benefit_only: list<float>, topsis_mixed: list<float>,
 *     wp_s: list<float>, wp_v: list<float>
 * }
 */
function pymcdmFixture(): array
{
    $json = file_get_contents(__DIR__ . '/Fixtures/pymcdm.json');

    /** @var array{matrix: list<list<float>>, weights: list<float>, types: list<int>, normalizations: array<string, list<list<float>>>, saw_scores: list<float>, topsis_benefit_only: list<float>, topsis_mixed: list<float>, wp_s: list<float>, wp_v: list<float>} $data */
    $data = json_decode((string) $json, true, flags: JSON_THROW_ON_ERROR);

    return $data;
}

/** The fixture decision matrix (5 alternatives × 4 criteria; C1 is cost) with the fixture weights. */
function fixtureMatrix(): DecisionMatrix
{
    $f = pymcdmFixture();
    $builder = new DecisionMatrixBuilder();
    foreach ($f['types'] as $j => $type) {
        $builder->criterion('C' . ($j + 1), 'Criterion ' . ($j + 1), $type === 1 ? CriterionType::Benefit : CriterionType::Cost, $f['weights'][$j]);
    }
    foreach ($f['matrix'] as $i => $row) {
        $builder->alternative('A' . ($i + 1), $row);
    }

    return $builder->build();
}

/**
 * @param array<string, float> $actual
 * @param array<int, float>    $expected
 */
function expectScores(array $actual, array $expected, float $tolerance = 1e-9): void
{
    expect(array_values($actual))->toHaveCount(count($expected));
    foreach (array_values($actual) as $i => $score) {
        expect($score)->toEqualWithDelta($expected[$i], $tolerance);
    }
}
