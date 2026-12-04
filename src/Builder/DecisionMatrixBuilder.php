<?php

declare(strict_types=1);

namespace Patih\Builder;

use Patih\Domain\Alternative;
use Patih\Domain\Criterion;
use Patih\Domain\CriterionType;
use Patih\Domain\DecisionMatrix;
use Patih\Exception\InvalidMatrix;
use Patih\Scale\Scale;

final class DecisionMatrixBuilder
{
    /** @var list<Criterion> */
    private array $criteria = [];

    /** @var list<Alternative> */
    private array $alternatives = [];

    /** @var array<string, array<string, int|float|string>> */
    private array $values = [];

    public function criterion(string $code, string $name, CriterionType $type, ?float $weight = null, ?Scale $scale = null): self
    {
        $this->criteria[] = new Criterion($code, $name, $type, $weight, $scale);

        return $this;
    }

    /**
     * @param array<string, int|float|string>|list<int|float|string> $values keyed by criterion code, or positional in criterion order
     */
    public function alternative(string $code, array $values, string $name = ''): self
    {
        $codes = array_map(static fn(Criterion $c) => $c->code, $this->criteria);

        if (array_is_list($values)) {
            if (count($values) !== count($codes)) {
                throw new InvalidMatrix(sprintf(
                    'Alternative "%s" has %d values but %d criteria are defined.',
                    $code,
                    count($values),
                    count($codes),
                ));
            }
            $values = array_combine($codes, $values);
        }

        $byCode = [];
        foreach ($values as $criterionCode => $value) {
            $byCode[(string) $criterionCode] = $value;
        }

        $this->alternatives[] = new Alternative($code, $name);
        $this->values[$code] = $byCode;

        return $this;
    }

    public function build(): DecisionMatrix
    {
        if ($this->criteria === [] || $this->alternatives === []) {
            throw new InvalidMatrix('A decision matrix needs at least one criterion and one alternative.');
        }

        return new DecisionMatrix($this->criteria, $this->alternatives, $this->values);
    }
}
