<?php

declare(strict_types=1);

namespace Patih\Input;

use Patih\Domain\Alternative;
use Patih\Domain\Criterion;
use Patih\Domain\DecisionMatrix;
use Patih\Exception\InvalidMatrix;

final readonly class ArrayAdapter implements Adapter
{
    /**
     * @param list<Criterion>                                       $criteria
     * @param array<string, array<string, int|float|string>>        $rows     alternative code => criterion code => value
     * @param array<string, string>                                 $names    optional alternative code => display name
     */
    public function __construct(private array $criteria, private array $rows, private array $names = []) {}

    public function toMatrix(): DecisionMatrix
    {
        if ($this->criteria === [] || $this->rows === []) {
            throw new InvalidMatrix('A decision matrix needs at least one criterion and one alternative.');
        }
        $alternatives = [];
        foreach (array_keys($this->rows) as $code) {
            $alternatives[] = new Alternative((string) $code, $this->names[$code] ?? '');
        }

        return new DecisionMatrix($this->criteria, $alternatives, $this->rows);
    }
}
