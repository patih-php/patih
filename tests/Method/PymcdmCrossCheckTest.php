<?php

declare(strict_types=1);

use Patih\Domain\CriterionType;
use Patih\Domain\NumericMatrix;
use Patih\Method\Saw;
use Patih\Method\Topsis;
use Patih\Method\WeightedProduct;
use Patih\Normalization\Linear;
use Patih\Normalization\Max;
use Patih\Normalization\MinMax;
use Patih\Normalization\Normalizer;
use Patih\Normalization\Sum;
use Patih\Normalization\Vector;
use Patih\Patih;

dataset('normalizers', fn() => [
    'linear' => ['linear', new Linear()],
    'minmax' => ['minmax', new MinMax()],
    'max' => ['max', new Max()],
    'sum' => ['sum', new Sum()],
    'vector' => ['vector', new Vector()],
]);

it('normalizes like pymcdm', function (string $name, Normalizer $normalizer) {
    $f = pymcdmFixture();
    $expected = $f['normalizations'][$name];
    foreach ($f['types'] as $j => $type) {
        $column = [$f['matrix'][0][$j], ...array_slice(array_column($f['matrix'], $j), 1)];
        // Vector never inverts cost: pymcdm's fixture was generated with every column treated as benefit
        $result = $normalizer->normalize($column, $type === 1 ? CriterionType::Benefit : CriterionType::Cost);
        foreach ($result as $i => $value) {
            expect($value)->toEqualWithDelta($expected[$i][$j], 1e-9);
        }
    }
})->with('normalizers');

it('SAW matches pymcdm linear normalization × weights', function () {
    $result = (new Saw())->evaluate(fixtureMatrix());
    expectScores($result->scores() ?? [], pymcdmFixture()['saw_scores']);
});

it('TOPSIS matches the classic reference (cost via swapped ideals)', function () {
    $result = (new Topsis())->evaluate(fixtureMatrix());
    expectScores($result->scores() ?? [], pymcdmFixture()['topsis_mixed']);
});

it('Weighted Product matches the reference V vector', function () {
    $result = (new WeightedProduct())->evaluate(fixtureMatrix());
    expectScores($result->scores() ?? [], pymcdmFixture()['wp_v']);
});

it('Weighted Product ranks the same under both cost-handling variants', function () {
    $a = Patih::method('wp')->evaluate(fixtureMatrix());
    $b = Patih::method('wp', ['cost' => 'normalized-ratio'])->evaluate(fixtureMatrix());
    expect($b->ranking()->ordered())->toBe($a->ranking()->ordered());
});

it('TOPSIS equals pymcdm when every criterion is a benefit', function () {
    $f = pymcdmFixture();
    $builder = Patih::matrix();
    foreach ($f['weights'] as $j => $w) {
        $builder->criterion('C' . ($j + 1), 'c', CriterionType::Benefit, $w);
    }
    foreach ($f['matrix'] as $i => $row) {
        $builder->alternative('A' . ($i + 1), $row);
    }
    expectScores((new Topsis())->evaluate($builder->build())->scores() ?? [], $f['topsis_benefit_only']);
});

it('exposes numeric matrices', function () {
    $m = new NumericMatrix(['A'], ['C'], ['A' => ['C' => 2.0]]);
    expect($m->withColumn('C', [3.0])->get('A', 'C'))->toBe(3.0);
});
