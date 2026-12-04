<?php

declare(strict_types=1);

namespace Patih\Domain;

use Patih\Exception\InvalidMatrix;

/**
 * Immutable alternatives × criteria matrix. Cells are raw values (int|float|string);
 * numeric conversion happens later in the Scale step.
 */
final readonly class DecisionMatrix
{
    /**
     * @param non-empty-list<Criterion>      $criteria
     * @param non-empty-list<Alternative>    $alternatives
     * @param array<string, array<string, int|float|string>> $values alternative code => criterion code => raw value
     */
    public function __construct(
        public array $criteria,
        public array $alternatives,
        public array $values,
    ) {
        if ($criteria === [] || $alternatives === []) {
            throw new InvalidMatrix('A decision matrix needs at least one criterion and one alternative.');
        }
        self::assertUnique(array_map(static fn(Criterion $c) => $c->code, $criteria), 'criterion');
        self::assertUnique(array_map(static fn(Alternative $a) => $a->code, $alternatives), 'alternative');

        foreach ($alternatives as $alternative) {
            foreach ($criteria as $criterion) {
                if (!isset($values[$alternative->code]) || !array_key_exists($criterion->code, $values[$alternative->code])) {
                    throw new InvalidMatrix(sprintf(
                        'Missing value for alternative "%s" on criterion "%s".',
                        $alternative->code,
                        $criterion->code,
                    ));
                }
            }
        }
    }

    public function value(string $alternative, string $criterion): int|float|string
    {
        return $this->values[$alternative][$criterion]
            ?? throw new InvalidMatrix(sprintf('No value for "%s" / "%s".', $alternative, $criterion));
    }

    /** @param list<string> $codes */
    private static function assertUnique(array $codes, string $what): void
    {
        $duplicates = array_keys(array_filter(array_count_values($codes), static fn(int $n) => $n > 1));
        if ($duplicates !== []) {
            throw new InvalidMatrix(sprintf('Duplicate %s code(s): %s.', $what, implode(', ', $duplicates)));
        }
    }
}
