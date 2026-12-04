<?php

declare(strict_types=1);

namespace Patih;

use Patih\Builder\DecisionMatrixBuilder;
use Patih\Lang\Lang;
use Patih\Method\Method;
use Patih\Registry\MethodRegistry;

/** Entry point: `Patih::matrix()`, `Patih::method('topsis')`, `Patih::locale('en')`. */
final class Patih
{
    public static function matrix(): DecisionMatrixBuilder
    {
        return new DecisionMatrixBuilder();
    }

    /** @param array<string, mixed> $options */
    public static function method(string $name, array $options = []): Method
    {
        return MethodRegistry::create($name, $options);
    }

    /** Sets (when given) and returns the default trace locale: 'id' (default) or 'en'. */
    public static function locale(?string $locale = null): string
    {
        return Lang::default($locale);
    }
}
