<?php

declare(strict_types=1);

use Patih\Exception\InvalidMatrix;
use Patih\Method\ElectreI;
use Patih\Method\Moora;
use Patih\Method\Preference;
use Patih\Method\PrometheeII;
use Patih\Method\Vikor;
use Patih\Patih;

it('MOORA matches pymcdm', function () {
    expectScores((new Moora())->evaluate(set2Matrix())->scores() ?? [], set2Fixture()['moora']);
});

it('VIKOR matches pymcdm (S, R, Q at v = 0.5 and 0.25)', function () {
    $f = set2Fixture()['vikor'];
    $result = (new Vikor())->evaluate(set2Matrix());

    $sr = stepOf($result, 'vikor.sr')->rows;
    expectScores(array_map(static fn(array $row): float => (float) $row[0], $sr), $f['s']);
    expectScores(array_map(static fn(array $row): float => (float) $row[1], $sr), $f['r']);
    expectScores($result->scores() ?? [], $f['q_0_5']);
    expectScores((new Vikor(0.25))->evaluate(set2Matrix())->scores() ?? [], $f['q_0_25']);
});

it('VIKOR ranks the lowest Q first and reports the acceptability conditions', function () {
    $result = (new Vikor())->evaluate(set2Matrix());
    $q = $result->scores() ?? [];
    $sorted = array_values($q);
    sort($sorted);

    expect($q['A1'])->toBe($sorted[0])
        ->and($result->best())->toBe('A1');

    $meta = stepOf($result, 'vikor.conditions')->meta;
    expect($meta['meta.dq'])->toEqualWithDelta(0.2, 1e-12)
        ->and($meta['meta.c1'])->toBeBool()
        ->and($meta['meta.c2'])->toBeTrue();
});

it('VIKOR validates v and the number of alternatives', function () {
    expect(fn() => new Vikor(1.5))->toThrow(InvalidMatrix::class);
    expect(fn() => (new Vikor())->evaluate(Patih::matrix()
        ->criterion('C1', 'a', \Patih\Domain\CriterionType::Benefit, 1)
        ->alternative('A1', [1])
        ->build()))->toThrow(InvalidMatrix::class, 'at least two');
});

/** @return array{p: float, q: float, s: float} thresholds shared by every criterion in the fixture */
function prometheeParams(): array
{
    $f = set2Fixture()['promethee_params'];

    return ['p' => $f['p'][0], 'q' => $f['q'][0], 's' => $f['gaussian_s'][0]];
}

/** @return array<string, Preference> */
function onAllCriteria(Preference $preference): array
{
    return array_fill_keys(['C1', 'C2', 'C3', 'C4'], $preference);
}

dataset('prometheeFunctions', fn() => [
    'usual' => ['usual', null],
    'ushape' => ['ushape', Preference::UShape(prometheeParams()['q'])],
    'vshape' => ['vshape', Preference::VShape(prometheeParams()['p'])],
    'level' => ['level', Preference::Level(prometheeParams()['q'], prometheeParams()['p'])],
    'linear' => ['linear', Preference::Linear(prometheeParams()['q'], prometheeParams()['p'])],
    'gaussian' => ['gaussian', Preference::Gaussian(prometheeParams()['s'])],
]);

it('PROMETHEE II net flows match pymcdm', function (string $name, ?Preference $preference) {
    $result = (new PrometheeII($preference === null ? [] : onAllCriteria($preference)))->evaluate(set2Matrix());

    expectScores($result->scores() ?? [], set2Fixture()['promethee'][$name]);
})->with('prometheeFunctions');

it('PROMETHEE II net flows sum to zero and are complete', function () {
    $result = (new PrometheeII())->evaluate(set2Matrix());

    expect(array_sum($result->scores() ?? []))->toEqualWithDelta(0.0, 1e-12)
        ->and($result->isCompleteRanking())->toBeTrue()
        ->and(array_keys(stepOf($result, 'promethee.flows')->rows))->toBe(['A1', 'A2', 'A3', 'A4', 'A5', 'A6']);
});

it('PROMETHEE II rejects unknown criteria and bad thresholds', function () {
    expect(fn() => (new PrometheeII(['C9' => Preference::Usual()]))->evaluate(set2Matrix()))
        ->toThrow(InvalidMatrix::class, 'unknown criterion "C9"');
    expect(fn() => Preference::Level(5.0, 2.0))->toThrow(InvalidMatrix::class, 'q < p');
    expect(fn() => Preference::VShape(0.0))->toThrow(InvalidMatrix::class);
});

it('ELECTRE I matches the reference indices, relation and kernel', function () {
    $f = set2Fixture()['electre'];
    $result = (new ElectreI())->evaluate(set2Matrix());

    $c = stepOf($result, 'electre.concordance')->rows;
    $d = stepOf($result, 'electre.discordance')->rows;
    foreach ($f['concordance'] as $k => $row) {
        foreach ($row as $l => $expected) {
            if ($k === $l) {
                expect($c['A' . ($k + 1)][$l])->toBe('-');

                continue;
            }
            expect($c['A' . ($k + 1)][$l])->toEqualWithDelta($expected, 1e-9)
                ->and($d['A' . ($k + 1)][$l])->toEqualWithDelta($f['discordance'][$k][$l], 1e-9);
        }
    }

    $meta = stepOf($result, 'electre.thresholds')->meta;
    expect($meta['meta.c_threshold'])->toEqualWithDelta($f['c_threshold'], 1e-9)
        ->and($meta['meta.d_threshold'])->toEqualWithDelta($f['d_threshold'], 1e-9);

    $outranking = $result->outranking();
    expect($outranking)->not->toBeNull();
    foreach ($f['outranks'] as $k => $row) {
        foreach ($row as $l => $flag) {
            expect($outranking?->outranks('A' . ($k + 1), 'A' . ($l + 1)))->toBe($flag === 1);
        }
    }
    expect($outranking?->kernel)->toBe(array_map(static fn(int $i): string => 'A' . ($i + 1), $f['kernel']));
});

it('ELECTRE I yields a partial order without scores', function () {
    $result = (new ElectreI())->evaluate(set2Matrix());

    expect($result->scores())->toBeNull()
        ->and($result->isCompleteRanking())->toBeFalse()
        ->and($result->ranking()->rankOf('A1'))->toBe(1)
        ->and($result->ranking()->rankOf('A6'))->toBe(1)
        ->and($result->ranking()->rankOf('A4'))->toBe(4)
        ->and($result->ranking()->rankOf('A3'))->toBe(5)
        ->and($result->ranking()->rankOf('A2'))->toBe(6)
        ->and($result->outranking()?->dominatedBy('A2'))->toBe(['A1', 'A3', 'A4', 'A5', 'A6']);
});

/** @return array<string, list<string>> */
function relationOf(\Patih\Domain\Result $result): array
{
    $outranking = $result->outranking();
    if ($outranking === null) {
        throw new RuntimeException('Expected an outranking relation.');
    }

    return $outranking->relation;
}

it('ELECTRE I accepts explicit thresholds; stricter ones can only remove outranking pairs', function () {
    $default = relationOf((new ElectreI())->evaluate(set2Matrix()));
    $strict = relationOf((new ElectreI(1.0, 0.0))->evaluate(set2Matrix()));

    foreach ($strict as $k => $outranked) {
        expect(array_diff($outranked, $default[$k] ?? []))->toBe([]);
    }
    expect(array_sum(array_map('count', $strict)))->toBeLessThanOrEqual(array_sum(array_map('count', $default)));

    // threshold 0 for concordance and 1 for discordance: every ordered pair outranks, so the kernel is empty
    $everything = (new ElectreI(0.0, 1.0))->evaluate(set2Matrix());
    expect(array_sum(array_map('count', relationOf($everything))))->toBe(30)
        ->and($everything->outranking()?->kernel)->toBe([]);
});

it('resolves the new methods by name', function () {
    expect(Patih::method('moora'))->toBeInstanceOf(Moora::class)
        ->and(Patih::method('vikor', ['v' => 0.25])->evaluate(set2Matrix())->scores()['A2'] ?? null)->toEqualWithDelta(set2Fixture()['vikor']['q_0_25'][1], 1e-9)
        ->and(Patih::method('promethee', ['preferences' => ['C1' => Preference::VShape(40.0)]]))->toBeInstanceOf(PrometheeII::class)
        ->and(Patih::method('electre', ['concordance' => 0.6]))->toBeInstanceOf(ElectreI::class);
});

it('exports outranking traces', function () {
    $result = (new ElectreI())->roundEachStep(4)->evaluate(set2Matrix());
    $md = (new \Patih\Trace\Export\MarkdownExporter('en'))->export($result->trace());

    expect($md)->toContain('### Concordance Matrix (C)', '### Aggregate Dominance Matrix (E)', '**Kernel**: A1, A5, A6');
});
