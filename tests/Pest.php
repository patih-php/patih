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

/**
 * Second fixture matrix (6 × 4, mixed benefit/cost) with the 0.2 references.
 *
 * @return array{
 *     matrix: list<list<float>>, weights: list<float>, types: list<int>, moora: list<float>,
 *     vikor: array{s: list<float>, r: list<float>, q_0_5: list<float>, q_0_25: list<float>},
 *     promethee: array<string, list<float>>, promethee_params: array{p: list<float>, q: list<float>, gaussian_s: list<float>},
 *     entropy: list<float>, critic_benefit_only: list<float>, critic_mixed: list<float>,
 *     electre: array{concordance: list<list<float>>, discordance: list<list<float>>, c_threshold: float, d_threshold: float, outranks: list<list<int>>, kernel: list<int>}
 * }
 */
function set2Fixture(): array
{
    /** @var array{set2: array{matrix: list<list<float>>, weights: list<float>, types: list<int>, moora: list<float>, vikor: array{s: list<float>, r: list<float>, q_0_5: list<float>, q_0_25: list<float>}, promethee: array<string, list<float>>, promethee_params: array{p: list<float>, q: list<float>, gaussian_s: list<float>}, entropy: list<float>, critic_benefit_only: list<float>, critic_mixed: list<float>, electre: array{concordance: list<list<float>>, discordance: list<list<float>>, c_threshold: float, d_threshold: float, outranks: list<list<int>>, kernel: list<int>}}} $data */
    $data = json_decode((string) file_get_contents(__DIR__ . '/Fixtures/pymcdm.json'), true, flags: JSON_THROW_ON_ERROR);

    return $data['set2'];
}

function set2Matrix(bool $allBenefit = false): DecisionMatrix
{
    $f = set2Fixture();
    $builder = new DecisionMatrixBuilder();
    foreach ($f['types'] as $j => $type) {
        $builder->criterion('C' . ($j + 1), 'Criterion ' . ($j + 1), $allBenefit || $type === 1 ? CriterionType::Benefit : CriterionType::Cost, $f['weights'][$j]);
    }
    foreach ($f['matrix'] as $i => $row) {
        $builder->alternative('A' . ($i + 1), $row);
    }

    return $builder->build();
}

function numericOf(DecisionMatrix $matrix): \Patih\Domain\NumericMatrix
{
    $alternatives = array_map(static fn($a): string => $a->code, $matrix->alternatives);
    $criteria = array_map(static fn($c): string => $c->code, $matrix->criteria);
    $cells = [];
    foreach ($alternatives as $a) {
        foreach ($criteria as $c) {
            $cells[$a][$c] = (float) $matrix->value($a, $c);
        }
    }

    return new \Patih\Domain\NumericMatrix($alternatives, $criteria, $cells);
}

function stepOf(\Patih\Domain\Result $result, string $key): \Patih\Trace\Step
{
    foreach ($result->trace()->steps as $step) {
        if ($step->key === $key) {
            return $step;
        }
    }
    throw new RuntimeException("No trace step \"$key\".");
}
