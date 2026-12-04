<?php

declare(strict_types=1);

namespace Patih\Registry;

use InvalidArgumentException;
use Patih\Method\Ahp;
use Patih\Method\CostHandling;
use Patih\Fuzzy\LinguisticScale;
use Patih\Fuzzy\TriangularFuzzyNumber;
use Patih\Method\ElectreI;
use Patih\Method\FuzzyAhp;
use Patih\Method\FuzzyTopsis;
use Patih\Method\Method;
use Patih\Method\Moora;
use Patih\Method\Preference;
use Patih\Method\PrometheeII;
use Patih\Method\Saw;
use Patih\Method\Topsis;
use Patih\Method\Vikor;
use Patih\Method\WeightedProduct;
use Patih\Weighting\FuzzyAhpMethod;

/** Factory/registry mapping names ('saw', 'wp', 'topsis', 'ahp', 'moora', 'vikor', 'promethee', 'electre', 'fuzzy-ahp', 'fuzzy-topsis') to Method instances; accepts custom methods. */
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
            'fuzzy-topsis' => static function (array $o): Method {
                /** @var array<string, string|int|float|TriangularFuzzyNumber>|null $weights */
                $weights = $o['weights'] ?? null;
                $ratings = $o['ratings'] ?? null;
                $importance = $o['importance'] ?? null;

                return new FuzzyTopsis(
                    $ratings instanceof LinguisticScale ? $ratings : null,
                    $weights,
                    $importance instanceof LinguisticScale ? $importance : null,
                );
            },
            'fuzzy-ahp' => static function (array $o): Method {
                /** @var array<string, array<array<int|float|TriangularFuzzyNumber|array<int|float>|null>>> $alternatives */
                $alternatives = $o['alternatives'] ?? throw new InvalidArgumentException('Method "fuzzy-ahp" needs the option "alternatives".');
                /** @var array<array<int|float|TriangularFuzzyNumber|array<int|float>|null>>|null $criteria */
                $criteria = $o['criteria'] ?? null;
                $variant = match ($o['method'] ?? 'chang') {
                    'chang' => FuzzyAhpMethod::Chang,
                    'buckley' => FuzzyAhpMethod::Buckley,
                    default => throw new InvalidArgumentException('Option "method" must be "chang" or "buckley".'),
                };

                return new FuzzyAhp($alternatives, $criteria, $variant, (bool) ($o['allowInconsistent'] ?? false));
            },
            'moora' => static fn(array $o): Method => new Moora(),
            'vikor' => static fn(array $o): Method => new Vikor(isset($o['v']) && is_numeric($o['v']) ? (float) $o['v'] : 0.5),
            'promethee' => static function (array $o): Method {
                /** @var array<string, Preference> $preferences */
                $preferences = $o['preferences'] ?? [];

                return new PrometheeII($preferences);
            },
            'electre' => static fn(array $o): Method => new ElectreI(
                isset($o['concordance']) && is_numeric($o['concordance']) ? (float) $o['concordance'] : null,
                isset($o['discordance']) && is_numeric($o['discordance']) ? (float) $o['discordance'] : null,
            ),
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
