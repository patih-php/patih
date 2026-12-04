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
 * @param array<int|string, int|float|string> $actual
 * @param array<int, float>                   $expected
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

/**
 * Fuzzy references (0.3).
 *
 * @return array{
 *     ahp_upper: list<list<int|null>>, ahp_chang: list<float>, ahp_chang_d: list<float>, ahp_chang_synthetic: list<list<float>>,
 *     ahp_buckley: list<float>, ahp_buckley_geometric: list<list<float>>, ahp_buckley_fuzzy: list<list<float>>,
 *     ahp_modal_consistency: array{lambda_max: float, ci: float, cr: float},
 *     ahp_zero_upper: list<list<int|null>>, ahp_zero_chang: list<float>, ahp_zero_d: list<float>,
 *     ahp_two_upper: list<list<int|null>>, ahp_two_chang: list<float>, ahp_two_buckley: list<float>,
 *     topsis: array{terms: list<list<string>>, weight_terms: list<string>, types: list<string>, cc: list<float>, d_star: list<float>, d_minus: list<float>, cc_crisp_weights: list<float>, ratings_table: array<string, list<float>>, importance_table: array<string, list<float>>}
 * }
 */
function set3Fixture(): array
{
    /** @var array{set3: array{ahp_upper: list<list<int|null>>, ahp_chang: list<float>, ahp_chang_d: list<float>, ahp_chang_synthetic: list<list<float>>, ahp_buckley: list<float>, ahp_buckley_geometric: list<list<float>>, ahp_buckley_fuzzy: list<list<float>>, ahp_modal_consistency: array{lambda_max: float, ci: float, cr: float}, ahp_zero_upper: list<list<int|null>>, ahp_zero_chang: list<float>, ahp_zero_d: list<float>, ahp_two_upper: list<list<int|null>>, ahp_two_chang: list<float>, ahp_two_buckley: list<float>, topsis: array{terms: list<list<string>>, weight_terms: list<string>, types: list<string>, cc: list<float>, d_star: list<float>, d_minus: list<float>, cc_crisp_weights: list<float>, ratings_table: array<string, list<float>>, importance_table: array<string, list<float>>}}} $data */
    $data = json_decode((string) file_get_contents(__DIR__ . '/Fixtures/pymcdm.json'), true, flags: JSON_THROW_ON_ERROR);

    return $data['set3'];
}

/** Criteria C1..Cn (alternatives A1..Am) holding placeholder ones: for methods that judge alternatives pairwise, or to host a weighting strategy. */
function pairwiseOnlyMatrix(int $criteria, int $alternatives): DecisionMatrix
{
    $builder = new DecisionMatrixBuilder();
    for ($c = 1; $c <= $criteria; $c++) {
        $builder->criterion("C$c", "Criterion $c", CriterionType::Benefit);
    }
    for ($a = 1; $a <= $alternatives; $a++) {
        $builder->alternative("A$a", array_fill(0, $criteria, 1));
    }

    return $builder->build();
}
