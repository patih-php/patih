<?php

declare(strict_types=1);

use Patih\Domain\CriterionType;
use Patih\Exception\InconsistentPairwise;
use Patih\Method\Ahp;
use Patih\Method\Saw;
use Patih\Patih;
use Patih\Weighting\AhpMethod;
use Patih\Weighting\AhpPairwise;
use Patih\Weighting\Roc;
use Patih\Weighting\RankSum;

/**
 * Saaty's textbook matrix: eigenvector ≈ (0.6370, 0.2583, 0.1047), λmax ≈ 3.0385, CR ≈ 0.033.
 *
 * @return array<array<float|int>>
 */
function saatyMatrix(): array
{
    return [[1, 3, 5], [1 / 3, 1, 3], [1 / 5, 1 / 3, 1]];
}

function threeCriteria(): \Patih\Builder\DecisionMatrixBuilder
{
    return Patih::matrix()
        ->criterion('C1', 'a', CriterionType::Benefit)
        ->criterion('C2', 'b', CriterionType::Benefit)
        ->criterion('C3', 'c', CriterionType::Benefit)
        ->alternative('A1', [10, 5, 1])
        ->alternative('A2', [5, 10, 8]);
}

it('derives eigenvector weights and a consistency ratio', function () {
    $r = Patih::method('saw')
        ->weightedBy(new AhpPairwise(saatyMatrix(), AhpMethod::Eigenvector))
        ->evaluate(threeCriteria()->build());

    $steps = array_column(array_map(static fn($s) => (array) $s, $r->trace()->steps), null, 'key');
    $weights = $steps['weights.normalized']['rows'];

    expect($weights['C1'][1])->toEqualWithDelta(0.6370, 1e-3)
        ->and($weights['C2'][1])->toEqualWithDelta(0.2583, 1e-3)
        ->and($weights['C3'][1])->toEqualWithDelta(0.1047, 1e-3)
        ->and($steps['ahp.consistency']['meta']['meta.lambda_max'])->toEqualWithDelta(3.0385, 1e-3)
        ->and($steps['ahp.consistency']['meta']['meta.cr'])->toEqualWithDelta(0.033, 1e-3);
});

it('column-mean AHP approximates the eigenvector', function () {
    $r = Patih::method('saw')
        ->weightedBy(new AhpPairwise(saatyMatrix()))
        ->evaluate(threeCriteria()->build());

    $steps = array_column(array_map(static fn($s) => (array) $s, $r->trace()->steps), null, 'key');
    expect($steps['weights.normalized']['rows']['C1'][1])->toEqualWithDelta(0.6370, 0.01);
});

it('throws on an inconsistent matrix unless allowed, then warns in the trace', function () {
    $bad = [[1, 9, 1 / 9], [1 / 9, 1, 9], [9, 1 / 9, 1]];
    $method = Patih::method('saw');

    expect(fn() => $method->weightedBy(new AhpPairwise($bad))->evaluate(threeCriteria()->build()))
        ->toThrow(InconsistentPairwise::class, 'CR =');

    $r = $method->weightedBy((new AhpPairwise($bad))->allowInconsistent())->evaluate(threeCriteria()->build());
    expect(array_map(static fn($s) => $s->key, $r->trace()->steps))->toContain('ahp.warning');
});

it('rejects malformed pairwise matrices', function () {
    $m = threeCriteria()->build();
    expect(fn() => Patih::method('saw')->weightedBy(new AhpPairwise([[1, 2], [0.5, 1]]))->evaluate($m))
        ->toThrow(\Patih\Exception\InvalidMatrix::class, '3 × 3');
    expect(fn() => Patih::method('saw')->weightedBy(new AhpPairwise([[2, 1, 1], [1, 1, 1], [1, 1, 1]]))->evaluate($m))
        ->toThrow(\Patih\Exception\InvalidMatrix::class, 'diagonal');
});

it('full AHP synthesizes global priorities from per-criterion alternative judgments', function () {
    $m = Patih::matrix()
        ->criterion('C1', 'a', CriterionType::Benefit)
        ->criterion('C2', 'b', CriterionType::Benefit)
        ->alternative('A1', [0, 0])
        ->alternative('A2', [0, 0])
        ->alternative('A3', [0, 0])
        ->build();

    $prefersA1 = [[1, 3, 5], [1 / 3, 1, 2], [1 / 5, 1 / 2, 1]];
    $prefersA3 = [[1, 1 / 2, 1 / 4], [2, 1, 1 / 2], [4, 2, 1]];

    $r = (new Ahp(['C1' => $prefersA1, 'C2' => $prefersA3], [[1, 3], [1 / 3, 1]], AhpMethod::Eigenvector))->evaluate($m);

    // weights ≈ (0.75, 0.25): A1 should win overall
    expect($r->best())->toBe('A1')
        ->and(array_sum($r->scores() ?? []))->toEqualWithDelta(1.0, 1e-6);
});

it('ROC and Rank Sum weights for 3 criteria', function () {
    $trace = new \Patih\Trace\TraceRecorder(\Patih\Trace\RoundingPolicy::none());
    $criteria = threeCriteria()->build();
    $numeric = new \Patih\Domain\NumericMatrix(['A1', 'A2'], ['C1', 'C2', 'C3'], ['A1' => ['C1' => 1.0, 'C2' => 1.0, 'C3' => 1.0], 'A2' => ['C1' => 1.0, 'C2' => 1.0, 'C3' => 1.0]]);

    $roc = (new Roc(['C1', 'C2', 'C3']))->weigh($criteria->criteria, $numeric, $trace);
    $rs = (new RankSum(['C1', 'C2', 'C3']))->weigh($criteria->criteria, $numeric, $trace);

    expect(array_values($roc))->toEqualWithDelta([0.61111, 0.27778, 0.11111], 1e-5)
        ->and(array_values($rs))->toEqualWithDelta([0.5, 1 / 3, 1 / 6], 1e-9);
});

it('requires every criterion in the importance order', function () {
    Patih::method('saw')->weightedBy(new Roc(['C1']))->evaluate(threeCriteria()->build());
})->throws(\Patih\Exception\InvalidMatrix::class, 'exactly once');

it('SAW can be configured without mutating the original', function () {
    $base = new Saw();
    $rounded = $base->roundEachStep(1);
    expect($rounded)->not->toBe($base);
});
