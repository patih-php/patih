<?php

declare(strict_types=1);

namespace Patih\Registry;

use InvalidArgumentException;
use Patih\Method\Ahp;
use Patih\Method\CostHandling;
use Patih\Method\Method;
use Patih\Method\Saw;
use Patih\Method\Topsis;
use Patih\Method\WeightedProduct;

/** Factory/registry mapping names ('saw', 'wp', 'topsis', 'ahp') to Method instances; accepts custom methods. */
final class MethodRegistry
{
    /** @var array<string, callable(array<string, mixed>): Method>|null */
    private static ?array $factories = null;

    /** @param callable(array<string, mixed>): Method $factory */
    public static function register(string $name, callable $factory): void
    {
        self::$factories = [...self::factories(), self::key($name) => $factory];
    }

    /** @param array<string, mixed> $options */
    public static function create(string $name, array $options = []): Method
    {
        $factory = self::factories()[self::key($name)]
            ?? throw new InvalidArgumentException(sprintf(
                'Unknown method "%s". Available: %s.',
                $name,
                implode(', ', array_keys(self::factories())),
            ));

        return $factory($options);
    }

    /** @return list<string> */
    public static function names(): array
    {
        return array_keys(self::factories());
    }

    /** @return array<string, callable(array<string, mixed>): Method> */
    private static function factories(): array
    {
        return self::$factories ??= [
            'saw' => static fn(array $o): Method => new Saw(),
            'wp' => static fn(array $o): Method => new WeightedProduct(
                match ($o['cost'] ?? 'negative-exponent') {
                    'negative-exponent' => CostHandling::NegativeExponent,
                    'normalized-ratio' => CostHandling::NormalizedRatio,
                    default => throw new InvalidArgumentException('Option "cost" must be "negative-exponent" or "normalized-ratio".'),
                },
            ),
            'topsis' => static fn(array $o): Method => new Topsis(),
            'ahp' => static function (array $o): Method {
                /** @var array<string, array<array<int|float>>> $alternatives */
                $alternatives = $o['alternatives'] ?? throw new InvalidArgumentException('Method "ahp" needs the option "alternatives".');
                /** @var array<array<int|float>>|null $criteria */
                $criteria = $o['criteria'] ?? null;

                return new Ahp($alternatives, $criteria, allowInconsistent: (bool) ($o['allowInconsistent'] ?? false));
            },
        ];
    }

    private static function key(string $name): string
    {
        return strtolower(trim($name));
    }
}
