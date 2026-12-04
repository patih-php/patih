<?php

declare(strict_types=1);

use Patih\Exception\InvalidMatrix;
use Patih\Fuzzy\LinguisticScale;
use Patih\Fuzzy\SaatyScale;
use Patih\Fuzzy\TriangularFuzzyNumber as Tfn;
use Patih\Patih;

it('validates the ordering l <= m <= u', function () {
    expect(fn() => new Tfn(3, 2, 4))->toThrow(InvalidMatrix::class)
        ->and(fn() => new Tfn(1, 2, NAN))->toThrow(InvalidMatrix::class)
        ->and(fn() => Tfn::fromArray([1, 2]))->toThrow(InvalidMatrix::class)
        ->and(Tfn::fromArray([1, 2, 3])->m)->toBe(2.0);
});

it('does fuzzy arithmetic', function () {
    $a = new Tfn(1, 2, 3);
    $b = new Tfn(2, 3, 4);

    expect((string) $a->add($b))->toBe('(3, 5, 7)')
        ->and((string) $a->multiply($b))->toBe('(2, 6, 12)')
        ->and((string) (new Tfn(1, 2, 4))->reciprocal())->toBe('(0.25, 0.5, 1)')
        ->and($a->defuzzify())->toBe(2.0)
        ->and((string) $a->map(static fn(float $x): float => $x * 10))->toBe('(10, 20, 30)')
        ->and(fn() => (new Tfn(0, 1, 2))->reciprocal())->toThrow(InvalidMatrix::class)
        ->and(fn() => (new Tfn(-1, 1, 2))->multiply($a))->toThrow(InvalidMatrix::class);
});

it('computes the degree of possibility V(M2 >= M1) per Chang', function () {
    $m1 = new Tfn(2, 4, 6);

    expect((new Tfn(3, 5, 7))->possibilityGeq($m1))->toBe(1.0)           // m2 >= m1
        ->and((new Tfn(0, 1, 2))->possibilityGeq($m1))->toBe(0.0)        // l1 >= u2
        ->and((new Tfn(1, 3, 5))->possibilityGeq($m1))->toBe(0.75);  // edges y=(5-x)/2 and y=(x-2)/2 cross at (3.5, 0.75)
});

it('uses the vertex distance of Chen', function () {
    expect(Tfn::crisp(1.0)->distance(Tfn::crisp(0.0)))->toEqualWithDelta(1.0, 1e-12)
        ->and((new Tfn(0, 0, 1))->distance(Tfn::crisp(0.0)))->toEqualWithDelta(sqrt(1 / 3), 1e-12);
});

it('fuzzifies Saaty judgments and their reciprocals', function () {
    expect((string) SaatyScale::fuzzify(1))->toBe('(1, 1, 1)')
        ->and((string) SaatyScale::fuzzify(3))->toBe('(2, 3, 4)')
        ->and((string) SaatyScale::fuzzify(9))->toBe('(9, 9, 9)')
        ->and(SaatyScale::fuzzify(1 / 3)->m)->toEqualWithDelta(1 / 3, 1e-12)
        ->and(SaatyScale::fuzzify(1 / 3)->l)->toEqualWithDelta(0.25, 1e-12)
        ->and(SaatyScale::fuzzify(1 / 3)->u)->toEqualWithDelta(0.5, 1e-12)
        ->and(fn() => SaatyScale::fuzzify(2.5))->toThrow(InvalidMatrix::class, 'integer 1–9')
        ->and(fn() => SaatyScale::fuzzify(10))->toThrow(InvalidMatrix::class)
        ->and(fn() => SaatyScale::fuzzify(0))->toThrow(InvalidMatrix::class);
});

it('converts linguistic terms case-insensitively, plus numbers and fuzzy numbers', function () {
    $scale = LinguisticScale::ratings('en');

    expect((string) $scale->convert(' very HIGH '))->toBe('(7, 9, 9)')
        ->and((string) $scale->convert(5))->toBe('(5, 5, 5)')
        ->and((string) $scale->convert('4.5'))->toBe('(4.5, 4.5, 4.5)')
        ->and($scale->convert('Excellent'))->toBeNull()
        ->and($scale->convert(new Tfn(1, 2, 3))?->m)->toBe(2.0)
        ->and(array_keys(LinguisticScale::importance('id')->terms()))->toBe(['Sangat Rendah', 'Rendah', 'Sedang', 'Tinggi', 'Sangat Tinggi'])
        ->and(fn() => new LinguisticScale([]))->toThrow(InvalidMatrix::class);
});

it('follows the process-wide locale for the default scales', function () {
    Patih::locale('en');
    $english = array_keys(LinguisticScale::ratings()->terms());
    Patih::locale('id');

    expect($english[0])->toBe('Very Low')
        ->and(array_keys(LinguisticScale::ratings()->terms())[0])->toBe('Sangat Rendah');
});

it('ships default scales identical to the reference tables', function () {
    $f = set3Fixture()['topsis'];
    foreach (['ratings_table' => LinguisticScale::ratings('en'), 'importance_table' => LinguisticScale::importance('en')] as $table => $scale) {
        foreach ($f[$table] as $label => $triple) {
            $tfn = $scale->convert($label);
            expect([$tfn?->l, $tfn?->m, $tfn?->u])->toEqual($triple);
        }
    }
});
