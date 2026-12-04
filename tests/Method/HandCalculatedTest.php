<?php

declare(strict_types=1);

use Patih\Domain\CriterionType;
use Patih\Exception\UnmappedValue;
use Patih\Method\Saw;
use Patih\Method\WeightedProduct;
use Patih\Patih;
use Patih\Scale\CategoricalScale;
use Patih\Scale\RangeScale;

it('SAW: hand-computed example', function () {
    $m = Patih::matrix()
        ->criterion('C1', 'Kualitas', CriterionType::Benefit, 0.6)
        ->criterion('C2', 'Harga', CriterionType::Cost, 0.4)
        ->alternative('A1', [50, 10])
        ->alternative('A2', [100, 5])
        ->alternative('A3', [75, 20])
        ->build();

    $r = (new Saw())->evaluate($m);

    expectScores($r->scores() ?? [], [0.5, 1.0, 0.55]);
    expect($r->ranking()->ordered())->toBe(['A2', 'A3', 'A1'])
        ->and($r->best())->toBe('A2')
        ->and($r->isCompleteRanking())->toBeTrue();
});

it('WP: hand-computed example (S = 2 and 0.5, V = 0.8 and 0.2)', function () {
    $m = Patih::matrix()
        ->criterion('C1', 'b', CriterionType::Benefit, 0.5)
        ->criterion('C2', 'c', CriterionType::Cost, 0.5)
        ->alternative('A1', [4, 1])
        ->alternative('A2', [1, 4])
        ->build();

    expectScores((new WeightedProduct())->evaluate($m)->scores() ?? [], [0.8, 0.2]);
});

it('accepts percentage weights and normalizes them', function () {
    $m = Patih::matrix()
        ->criterion('C1', 'b', CriterionType::Benefit, 60)
        ->criterion('C2', 'c', CriterionType::Cost, 40)
        ->alternative('A1', [50, 10])
        ->alternative('A2', [100, 5])
        ->alternative('A3', [75, 20])
        ->build();

    expectScores((new Saw())->evaluate($m)->scores() ?? [], [0.5, 1.0, 0.55]);
});

it('rounding feeds forward so hand calculations are reproduced', function () {
    $m = Patih::matrix()
        ->criterion('C1', 'b', CriterionType::Benefit, 1)
        ->alternative('A1', [1])
        ->alternative('A2', [2])
        ->alternative('A3', [3])
        ->build();

    $exact = (new Saw())->evaluate($m);
    $rounded = (new Saw())->roundEachStep(2)->evaluate($m);

    expect($exact->scores()['A1'] ?? null)->toEqualWithDelta(1 / 3, 1e-12)
        ->and($rounded->scores()['A1'] ?? null)->toBe(0.33)
        ->and($rounded->trace()->rounding)->toBe('round(2, HALF_UP)')
        ->and($exact->trace()->rounding)->toBeNull();
});

it('converts values with range and categorical scales and records the conversion', function () {
    $m = Patih::matrix()
        ->criterion('C1', 'Gaji', CriterionType::Cost, 1, new RangeScale([[null, 1_000_000, 1], [1_000_000, 3_000_000, 2], [3_000_000, null, 3]]))
        ->criterion('C2', 'Sikap', CriterionType::Benefit, 1, new CategoricalScale(['Kurang' => 1, 'Baik' => 3, 'Sangat Baik' => 5]))
        ->alternative('A1', [900_000, 'baik'])
        ->alternative('A2', [3_500_000, ' Sangat Baik '])
        ->build();

    $r = (new Saw())->evaluate($m);
    $keys = array_map(static fn($s) => $s->key, $r->trace()->steps);

    expect($keys)->toContain('scale.table', 'matrix.converted')
        ->and($r->best())->toBe('A1');
});

it('names the cell that cannot be converted', function () {
    $m = Patih::matrix()
        ->criterion('C1', 'Sikap', CriterionType::Benefit, 1, new CategoricalScale(['Baik' => 3]))
        ->alternative('A1', ['Buruk'])
        ->build();

    (new Saw())->evaluate($m);
})->throws(UnmappedValue::class, 'Value \'Buruk\' of alternative "A1" on criterion "C1"');

it('rejects non-numeric raw values when no scale is set', function () {
    (new Saw())->evaluate(Patih::matrix()
        ->criterion('C1', 'x', CriterionType::Benefit, 1)
        ->alternative('A1', ['abc'])
        ->build());
})->throws(UnmappedValue::class);

it('lets a weighting strategy replace the criteria weights', function () {
    $m = Patih::matrix()
        ->criterion('C1', 'b', CriterionType::Benefit)
        ->criterion('C2', 'c', CriterionType::Benefit)
        ->alternative('A1', [10, 1])
        ->alternative('A2', [1, 10])
        ->build();

    $r = Patih::method('saw')->weightedBy(new \Patih\Weighting\Roc(['C2', 'C1']))->evaluate($m);

    expect($r->best())->toBe('A2');
});

it('resolves methods by name and supports custom registrations', function () {
    expect(Patih::method('TOPSIS'))->toBeInstanceOf(\Patih\Method\Topsis::class);
    \Patih\Registry\MethodRegistry::register('mine', static fn(array $o) => new Saw());
    expect(Patih::method('mine'))->toBeInstanceOf(Saw::class)
        ->and(\Patih\Registry\MethodRegistry::names())->toContain('saw', 'wp', 'topsis', 'ahp', 'mine');
    Patih::method('nope');
})->throws(InvalidArgumentException::class, 'Unknown method "nope"');
