<?php

declare(strict_types=1);

use Patih\Exception\InconsistentPairwise;
use Patih\Exception\InvalidMatrix;
use Patih\Fuzzy\TriangularFuzzyNumber as Tfn;
use Patih\Method\FuzzyAhp;
use Patih\Patih;
use Patih\Weighting\FuzzyAhpMethod;
use Patih\Weighting\FuzzyAhpPairwise;

it('Chang: 2 x 2 hand calculation (V = 1 and 0.4444 give 0.6923 and 0.3077)', function () {
    $result = Patih::method('saw')
        ->weightedBy(new FuzzyAhpPairwise([[1, 2], [null, 1]]))
        ->evaluate(pairwiseOnlyMatrix(2, 2));
    $step = stepOf($result, 'fahp.weights');

    expect($step->rows['C1'][0])->toBe(1.0)
        ->and($step->rows['C2'][0])->toEqualWithDelta(0.44444, 1e-5)
        ->and($step->rows['C1'][1])->toEqualWithDelta(0.69231, 1e-5)
        ->and($step->rows['C2'][1])->toEqualWithDelta(0.30769, 1e-5);
});

it('Buckley: 2 x 2 hand calculation (0.6439 and 0.3561)', function () {
    $result = Patih::method('saw')
        ->weightedBy(new FuzzyAhpPairwise([[1, 2], [null, 1]], FuzzyAhpMethod::Buckley))
        ->evaluate(pairwiseOnlyMatrix(2, 2));
    $rows = stepOf($result, 'fahp.weights')->rows;

    expect($rows['C1'][4])->toEqualWithDelta(0.64385, 1e-5)
        ->and($rows['C2'][4])->toEqualWithDelta(0.35615, 1e-5)
        ->and($rows['C1'][0])->toEqualWithDelta(0.36603, 1e-5)   // l of the fuzzy weight
        ->and($rows['C1'][2])->toEqualWithDelta(1.09807, 1e-5);  // u
});

it('Chang matches the reference on a 4-criteria matrix, including zero weights', function () {
    $f = set3Fixture();
    $result = Patih::method('saw')
        ->weightedBy(new FuzzyAhpPairwise($f['ahp_upper']))
        ->evaluate(pairwiseOnlyMatrix(4, 2));

    $weights = array_values(array_map(static fn(array $row): float => (float) $row[1], stepOf($result, 'fahp.weights')->rows));
    expectScores($weights, $f['ahp_chang']);
    expect($weights[2])->toBe(0.0)->and($weights[3])->toBe(0.0);

    $synthetic = array_values(stepOf($result, 'fahp.synthetic')->rows);
    foreach ($f['ahp_chang_synthetic'] as $i => $triple) {
        expectScores($synthetic[$i], $triple);
    }
});

it('Chang gives the least important criterion weight 0 even when CR = 0 (known weakness)', function () {
    $f = set3Fixture();
    $result = Patih::method('saw')
        ->weightedBy(new FuzzyAhpPairwise($f['ahp_zero_upper']))
        ->evaluate(pairwiseOnlyMatrix(3, 2));

    expectScores(array_values(array_map(static fn(array $row): float => (float) $row[1], stepOf($result, 'fahp.weights')->rows)), $f['ahp_zero_chang']);
});

it('Buckley matches the reference (and pyDecision) and never yields zero', function () {
    $f = set3Fixture();
    $result = Patih::method('saw')
        ->weightedBy(new FuzzyAhpPairwise($f['ahp_upper'], FuzzyAhpMethod::Buckley))
        ->evaluate(pairwiseOnlyMatrix(4, 2));

    $rows = array_values(stepOf($result, 'fahp.weights')->rows);
    expectScores(array_map(static fn(array $row): float => (float) $row[4], $rows), $f['ahp_buckley']);
    foreach ($f['ahp_buckley_fuzzy'] as $i => $triple) {
        expectScores(array_slice($rows[$i], 0, 3), $triple);
    }
    $sorted = $f['ahp_buckley'];
    sort($sorted);
    expect($sorted[0])->toBeGreaterThan(0.0);
});

it('checks consistency on the modal matrix', function () {
    $f = set3Fixture();
    $meta = stepOf(
        Patih::method('saw')->weightedBy(new FuzzyAhpPairwise($f['ahp_upper']))->evaluate(pairwiseOnlyMatrix(4, 2)),
        'fahp.consistency',
    )->meta;

    expect($meta['meta.lambda_max'])->toEqualWithDelta($f['ahp_modal_consistency']['lambda_max'], 1e-9)
        ->and($meta['meta.cr'])->toEqualWithDelta($f['ahp_modal_consistency']['cr'], 1e-9)
        ->and($meta['meta.consistent'])->toBeTrue();
});

it('throws on an inconsistent matrix unless allowed, then warns in the trace', function () {
    $bad = [[1, 9, 1 / 9], [1 / 9, 1, 9], [9, 1 / 9, 1]];
    $method = Patih::method('saw');

    expect(fn() => $method->weightedBy(new FuzzyAhpPairwise($bad))->evaluate(pairwiseOnlyMatrix(3, 2)))
        ->toThrow(InconsistentPairwise::class, 'CR =');

    $result = $method->weightedBy((new FuzzyAhpPairwise($bad))->allowInconsistent())->evaluate(pairwiseOnlyMatrix(3, 2));
    expect(array_map(static fn($s) => $s->key, $result->trace()->steps))->toContain('ahp.warning', 'fahp.consistency');
});

it('accepts fuzzy numbers, triples and Saaty judgments with reciprocal-filled cells', function () {
    $matrix = [
        [1, new Tfn(1, 2, 4), [2, 3, 4]],
        [null, 1, 5],
        [null, 1 / 5, 1],
    ];
    // deliberately loose judgments: this test is about parsing, not consistency
    $result = Patih::method('saw')->weightedBy((new FuzzyAhpPairwise($matrix, FuzzyAhpMethod::Buckley))->allowInconsistent())->evaluate(pairwiseOnlyMatrix(3, 2));

    $pairwise = stepOf($result, 'fahp.pairwise')->rows;
    expect($pairwise['C1'][1])->toBe('(1, 2, 4)')
        ->and($pairwise['C2'][0])->toBe('(0.25, 0.5, 1)')   // reciprocal of (1, 2, 4)
        ->and($pairwise['C3'][0])->toBe('(0.25, 0.333333, 0.5)');
});

/**
 * @param array<array<int|float|Tfn|array<int|float>|null>> $matrix
 *
 * @return Closure(): mixed
 */
function weighingWith(array $matrix): Closure
{
    return static fn() => Patih::method('saw')->weightedBy(new FuzzyAhpPairwise($matrix))->evaluate(pairwiseOnlyMatrix(2, 2));
}

it('rejects malformed fuzzy matrices', function () {
    expect(weighingWith([[1, 2]]))->toThrow(InvalidMatrix::class, '2 × 2')
        ->and(weighingWith([[1, null], [null, 1]]))->toThrow(InvalidMatrix::class, 'no judgment')
        ->and(weighingWith([[2, 3], [null, 1]]))->toThrow(InvalidMatrix::class, 'diagonal')
        ->and(weighingWith([[1, 2.5], [null, 1]]))->toThrow(InvalidMatrix::class, 'integer 1–9');

    // the solver validates unsupported cell types at runtime
    expect(fn() => \Patih\Weighting\FuzzyPairwiseSolver::solve(
        [[1, 'x'], [null, 1]],
        ['C1', 'C2'],
        FuzzyAhpMethod::Chang,
        false,
        new \Patih\Trace\TraceRecorder(\Patih\Trace\RoundingPolicy::none()),
    ))->toThrow(InvalidMatrix::class, 'unsupported');
});

it('rounds each step when asked', function () {
    $result = Patih::method('saw')
        ->weightedBy(new FuzzyAhpPairwise(set3Fixture()['ahp_upper']))
        ->roundEachStep(2)
        ->evaluate(pairwiseOnlyMatrix(4, 2));

    foreach (stepOf($result, 'fahp.synthetic')->rows as $row) {
        foreach ($row as $value) {
            expect(round((float) $value, 2))->toBe((float) $value);
        }
    }
});

it('full fuzzy AHP synthesizes global priorities (Chang and Buckley)', function () {
    $prefersA1 = [[1, 3, 5], [null, 1, 2], [null, null, 1]];
    $prefersA3 = [[1, 2, 4], [null, 1, 2], [null, null, 1]];
    $reversed = [[1, 1 / 2, 1 / 4], [null, 1, 1 / 2], [null, null, 1]];

    foreach ([FuzzyAhpMethod::Chang, FuzzyAhpMethod::Buckley] as $variant) {
        $result = (new FuzzyAhp(['C1' => $prefersA1, 'C2' => $reversed], [[1, 3], [null, 1]], $variant))->evaluate(pairwiseOnlyMatrix(2, 3));

        expect($result->best())->toBe('A1')
            ->and(array_sum($result->scores() ?? []))->toEqualWithDelta(1.0, 1e-9);
    }

    expect(fn() => (new FuzzyAhp(['C1' => $prefersA1], [[1, 3], [null, 1]]))->evaluate(pairwiseOnlyMatrix(2, 3)))
        ->toThrow(InvalidMatrix::class, 'No alternative pairwise matrix for criterion "C2"');
});

it('resolves fuzzy-ahp by name', function () {
    $pair = [[1, 3], [null, 1]];
    $method = Patih::method('fuzzy-ahp', ['alternatives' => ['C1' => $pair, 'C2' => $pair], 'method' => 'buckley']);

    expect($method)->toBeInstanceOf(FuzzyAhp::class)
        ->and($method->using(new \Patih\Normalization\Linear()))->toBeInstanceOf(FuzzyAhp::class);
    expect(fn() => Patih::method('fuzzy-ahp', ['alternatives' => [], 'method' => 'nope']))->toThrow(InvalidArgumentException::class);
});
