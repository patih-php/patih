<?php

declare(strict_types=1);

use Patih\Builder\DecisionMatrixBuilder;
use Patih\Domain\CriterionType;
use Patih\Exception\InvalidMatrix;

it('builds a matrix with positional values', function () {
    $m = (new DecisionMatrixBuilder())
        ->criterion('C1', 'Harga', CriterionType::Cost, 0.3)
        ->criterion('C2', 'Kualitas', CriterionType::Benefit, 0.7)
        ->alternative('A1', [100, 'Baik'])
        ->build();

    expect($m->value('A1', 'C2'))->toBe('Baik')
        ->and($m->criteria[0]->isBenefit())->toBeFalse();
});

it('rejects a wrong number of positional values', function () {
    (new DecisionMatrixBuilder())
        ->criterion('C1', 'Harga', CriterionType::Cost)
        ->alternative('A1', [1, 2]);
})->throws(InvalidMatrix::class, 'has 2 values but 1 criteria');

it('rejects duplicate criterion codes', function () {
    (new DecisionMatrixBuilder())
        ->criterion('C1', 'a', CriterionType::Cost)
        ->criterion('C1', 'b', CriterionType::Cost)
        ->alternative('A1', [1, 2])
        ->build();
})->throws(InvalidMatrix::class, 'Duplicate criterion');

it('rejects negative weights', function () {
    (new DecisionMatrixBuilder())->criterion('C1', 'a', CriterionType::Cost, -1.0);
})->throws(InvalidMatrix::class);
