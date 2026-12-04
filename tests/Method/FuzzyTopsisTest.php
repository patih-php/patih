<?php

declare(strict_types=1);

use Patih\Domain\CriterionType;
use Patih\Domain\DecisionMatrix;
use Patih\Exception\InvalidMatrix;
use Patih\Exception\UnmappedValue;
use Patih\Fuzzy\LinguisticScale;
use Patih\Fuzzy\TriangularFuzzyNumber as Tfn;
use Patih\Method\FuzzyTopsis;
use Patih\Patih;
use Patih\Trace\Export\MarkdownExporter;
use Patih\Weighting\Entropy;
use Patih\Weighting\FuzzyAhpMethod;
use Patih\Weighting\FuzzyAhpPairwise;

/**
 * The fixture's linguistic decision matrix (5 alternatives × 4 criteria, C1 is cost).
 *
 * @param list<float>|null $criterionWeights
 */
function linguisticMatrix(?array $criterionWeights = null): DecisionMatrix
{
    $f = set3Fixture()['topsis'];
    $builder = Patih::matrix();
    foreach ($f['types'] as $j => $type) {
        $builder->criterion('C' . ($j + 1), 'Criterion ' . ($j + 1), $type === 'benefit' ? CriterionType::Benefit : CriterionType::Cost, $criterionWeights[$j] ?? null);
    }
    foreach ($f['terms'] as $i => $row) {
        $builder->alternative('A' . ($i + 1), $row);
    }

    return $builder->build();
}

/** @return array<string, string> */
function fixtureWeightTerms(): array
{
    $terms = [];
    foreach (set3Fixture()['topsis']['weight_terms'] as $j => $term) {
        $terms['C' . ($j + 1)] = $term;
    }

    return $terms;
}

/** @param array<string, string|int|float|Tfn>|null $weights */
function englishFuzzyTopsis(?array $weights = null): FuzzyTopsis
{
    return new FuzzyTopsis(LinguisticScale::ratings('en'), $weights, LinguisticScale::importance('en'));
}

it('hand calculation with crisp numbers: closeness 0.5 and 1', function () {
    $matrix = Patih::matrix()
        ->criterion('C1', 'a', CriterionType::Benefit, 1)
        ->alternative('A1', [2])
        ->alternative('A2', [4])
        ->build();

    // r = (0.5, 0.5, 0.5) and (1, 1, 1); d* = 0.5 and 0; d- = 0.5 and 1
    expectScores((new FuzzyTopsis())->evaluate($matrix)->scores() ?? [], [0.5, 1.0]);
});

it('matches the Chen (2000) reference with linguistic fuzzy weights', function () {
    $f = set3Fixture()['topsis'];
    $result = englishFuzzyTopsis(fixtureWeightTerms())->evaluate(linguisticMatrix());

    expectScores($result->scores() ?? [], $f['cc']);
    $distance = array_values(stepOf($result, 'fuzzy.distance')->rows);
    expectScores(array_map(static fn(array $r): float => (float) $r[0], $distance), $f['d_star']);
    expectScores(array_map(static fn(array $r): float => (float) $r[1], $distance), $f['d_minus']);
    expect($result->isCompleteRanking())->toBeTrue();
});

it('matches the reference with crisp weights from the usual pipeline', function () {
    $f = set3Fixture()['topsis'];
    $importance = LinguisticScale::importance('en');
    $weights = array_map(static fn(string $t): float => $importance->convert($t)?->defuzzify() ?? 0.0, $f['weight_terms']);

    $result = englishFuzzyTopsis()->evaluate(linguisticMatrix($weights));

    expectScores($result->scores() ?? [], $f['cc_crisp_weights']);
});

it('takes crisp weights from a fuzzy AHP weighting strategy (hybrid)', function () {
    $f = set3Fixture();
    $result = englishFuzzyTopsis()
        ->weightedBy(new FuzzyAhpPairwise($f['ahp_upper'], FuzzyAhpMethod::Buckley))
        ->evaluate(linguisticMatrix());

    $keys = array_map(static fn($s) => $s->key, $result->trace()->steps);
    expect($keys)->toContain('fahp.weights', 'weights.normalized', 'fuzzy.distance')
        ->and(array_sum($result->scores() ?? []))->toBeGreaterThan(0.0);
});

it('lets objective weighting see the centroids of the ratings', function () {
    $result = englishFuzzyTopsis()->weightedBy(new Entropy())->evaluate(linguisticMatrix());

    expect(stepOf($result, 'weights.entropy')->rows)->toHaveCount(4);
});

it('records the linguistic scale, fuzzy matrix, normalization and weights in the trace', function () {
    $result = englishFuzzyTopsis(fixtureWeightTerms())->roundEachStep(3)->evaluate(linguisticMatrix());
    $keys = array_map(static fn($s) => $s->key, $result->trace()->steps);

    expect($keys)->toBe([
        'matrix.raw', 'fuzzy.scale.ratings', 'fuzzy.matrix', 'fuzzy.scale.importance', 'fuzzy.weights',
        'fuzzy.normalized', 'fuzzy.weighted', 'fuzzy.distance', 'scores', 'ranking',
    ]);

    $markdown = (new MarkdownExporter('en'))->export($result->trace());
    expect($markdown)->toContain('### Fuzzy Decision Matrix', '### Weighted Normalized Fuzzy Matrix', '(7, 9, 9)', '_Rounding: round(3, HALF_UP)_');
    expect((new MarkdownExporter('id'))->export($result->trace()))->toContain('### Matriks Keputusan Fuzzy', '### Skala Linguistik Kepentingan');

    foreach (stepOf($result, 'fuzzy.distance')->rows as $row) {
        expect(round((float) $row[0], 3))->toBe((float) $row[0]);
    }
});

it('reads the default Indonesian scale and numeric cells', function () {
    $matrix = Patih::matrix()
        ->criterion('C1', 'Harga', CriterionType::Cost, 40)
        ->criterion('C2', 'Kualitas', CriterionType::Benefit, 60)
        ->alternative('A1', ['Tinggi', 'sangat tinggi'])
        ->alternative('A2', ['Rendah', 'Sedang'])
        ->alternative('A3', [4, 6])   // crisp numbers become crisp fuzzy numbers
        ->build();

    $result = (new FuzzyTopsis())->evaluate($matrix);

    expect($result->scores())->toHaveCount(3)
        ->and(array_keys(stepOf($result, 'fuzzy.scale.ratings')->rows))->toBe(['Sangat Rendah', 'Rendah', 'Sedang', 'Tinggi', 'Sangat Tinggi']);
});

it('accepts fuzzy numbers as criteria weights', function () {
    $matrix = linguisticMatrix();
    $weights = ['C1' => new Tfn(0.5, 0.7, 0.9), 'C2' => 'High', 'C3' => 0.5, 'C4' => new Tfn(0.1, 0.2, 0.3)];

    $result = englishFuzzyTopsis($weights)->evaluate($matrix);

    expect(stepOf($result, 'fuzzy.weights')->rows['C1'])->toBe([0.5, 0.7, 0.9])
        ->and(stepOf($result, 'fuzzy.weights')->rows['C3'])->toBe([0.5, 0.5, 0.5]);
});

it('rejects what Chen normalization cannot handle', function () {
    $zeroLower = new LinguisticScale(['bad' => new Tfn(0, 0, 1), 'good' => new Tfn(1, 2, 3)]);
    $cost = Patih::matrix()
        ->criterion('C1', 'a', CriterionType::Cost, 1)
        ->alternative('A1', ['bad'])
        ->alternative('A2', ['good'])
        ->build();

    expect(fn() => (new FuzzyTopsis($zeroLower))->evaluate($cost))->toThrow(InvalidMatrix::class, 'strictly positive lower bounds');

    $benefit = Patih::matrix()
        ->criterion('C1', 'a', CriterionType::Benefit, 1)
        ->alternative('A1', [0])
        ->alternative('A2', [0])
        ->build();
    expect(fn() => (new FuzzyTopsis())->evaluate($benefit))->toThrow(InvalidMatrix::class, 'upper bound is zero');
});

it('names unknown terms and missing weights', function () {
    $bad = Patih::matrix()
        ->criterion('C1', 'a', CriterionType::Benefit, 1)
        ->alternative('A1', ['Excellent'])
        ->build();
    expect(fn() => (new FuzzyTopsis(LinguisticScale::ratings('en')))->evaluate($bad))
        ->toThrow(UnmappedValue::class, 'Value \'Excellent\' of alternative "A1" on criterion "C1"');

    expect(fn() => englishFuzzyTopsis(['C1' => 'High'])->evaluate(linguisticMatrix()))
        ->toThrow(InvalidMatrix::class, 'No fuzzy weight given for criterion "C2"');
    expect(fn() => englishFuzzyTopsis(['C1' => 'High', 'C2' => 'Huge', 'C3' => 'Low', 'C4' => 'Low'])->evaluate(linguisticMatrix()))
        ->toThrow(InvalidMatrix::class, 'Unknown linguistic weight \'Huge\'');
});

it('resolves fuzzy-topsis by name', function () {
    $method = Patih::method('fuzzy-topsis', [
        'ratings' => LinguisticScale::ratings('en'),
        'importance' => LinguisticScale::importance('en'),
        'weights' => fixtureWeightTerms(),
    ]);

    expectScores($method->evaluate(linguisticMatrix())->scores() ?? [], set3Fixture()['topsis']['cc']);
});
