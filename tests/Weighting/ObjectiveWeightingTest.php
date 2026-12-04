<?php

declare(strict_types=1);

use Patih\Exception\InvalidMatrix;
use Patih\Patih;
use Patih\Trace\RoundingPolicy;
use Patih\Trace\TraceRecorder;
use Patih\Weighting\Critic;
use Patih\Weighting\Entropy;

it('Entropy weights match pymcdm', function () {
    $matrix = set2Matrix();
    $weights = (new Entropy())->weigh($matrix->criteria, numericOf($matrix), new TraceRecorder(RoundingPolicy::none()));

    expectScores($weights, set2Fixture()['entropy']);
    expect(array_sum($weights))->toEqualWithDelta(1.0, 1e-12);
});

it('CRITIC weights match pymcdm on benefit-only data', function () {
    $matrix = set2Matrix(allBenefit: true);
    $weights = (new Critic())->weigh($matrix->criteria, numericOf($matrix), new TraceRecorder(RoundingPolicy::none()));

    expectScores($weights, set2Fixture()['critic_benefit_only']);
});

it('CRITIC weights honour cost criteria', function () {
    $matrix = set2Matrix();
    $weights = (new Critic())->weigh($matrix->criteria, numericOf($matrix), new TraceRecorder(RoundingPolicy::none()));

    expectScores($weights, set2Fixture()['critic_mixed']);
});

it('feeds objective weights into a method and records them', function () {
    $result = Patih::method('saw')->weightedBy(new Entropy())->evaluate(set2Matrix());

    $keys = array_map(static fn($s) => $s->key, $result->trace()->steps);
    expect($keys)->toContain('weights.entropy.p', 'weights.entropy', 'weights.normalized');
    expectScores(array_map(static fn(array $r): float => (float) $r[1], stepOf($result, 'weights.normalized')->rows), set2Fixture()['entropy']);

    $hybrid = Patih::method('topsis')->weightedBy(new Critic())->evaluate(set2Matrix());
    expect(array_map(static fn($s) => $s->key, $hybrid->trace()->steps))->toContain('weights.critic.corr', 'weights.critic');
});

it('rejects data the objective methods cannot handle', function () {
    $one = Patih::matrix()
        ->criterion('C1', 'a', \Patih\Domain\CriterionType::Benefit)
        ->alternative('A1', [3])
        ->build();
    $negative = Patih::matrix()
        ->criterion('C1', 'a', \Patih\Domain\CriterionType::Benefit)
        ->alternative('A1', [-1])
        ->alternative('A2', [2])
        ->build();
    $trace = new TraceRecorder(RoundingPolicy::none());

    expect(fn() => (new Entropy())->weigh($one->criteria, numericOf($one), $trace))->toThrow(InvalidMatrix::class, 'two alternatives');
    expect(fn() => (new Critic())->weigh($one->criteria, numericOf($one), $trace))->toThrow(InvalidMatrix::class, 'two alternatives');
    expect(fn() => (new Entropy())->weigh($negative->criteria, numericOf($negative), $trace))->toThrow(InvalidMatrix::class, 'non-negative');
});
