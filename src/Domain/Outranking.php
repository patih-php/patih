<?php

declare(strict_types=1);

namespace Patih\Domain;

/** Outranking relation produced by methods that yield a partial order (ELECTRE I). */
final readonly class Outranking
{
    /**
     * @param array<string, list<string>> $relation alternative code => codes of the alternatives it outranks
     * @param list<string>                $kernel   non-dominated alternatives (nothing outranks them)
     */
    public function __construct(public array $relation, public array $kernel) {}

    public function outranks(string $a, string $b): bool
    {
        return in_array($b, $this->relation[$a] ?? [], true);
    }

    /** @return list<string> alternatives that outrank $alternative */
    public function dominatedBy(string $alternative): array
    {
        $dominators = [];
        foreach ($this->relation as $a => $outranked) {
            if (in_array($alternative, $outranked, true)) {
                $dominators[] = (string) $a;
            }
        }

        return $dominators;
    }
}
