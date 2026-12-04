<?php

declare(strict_types=1);

namespace Patih\Lang;

final class Lang
{
    private static string $default = 'id';

    /** @var array<string, array<string, string>> */
    private static array $cache = [];

    public static function default(?string $locale = null): string
    {
        if ($locale !== null) {
            self::$default = $locale;
        }

        return self::$default;
    }

    /** Falls back to English, then to the key itself. */
    public static function get(string $key, ?string $locale = null): string
    {
        $locale ??= self::$default;

        return self::load($locale)[$key] ?? self::load('en')[$key] ?? $key;
    }

    /** @return array<string, string> */
    private static function load(string $locale): array
    {
        if (!isset(self::$cache[$locale])) {
            $file = __DIR__ . '/' . basename($locale) . '.php';
            /** @var array<string, string> $messages */
            $messages = is_file($file) ? require $file : [];
            self::$cache[$locale] = $messages;
        }

        return self::$cache[$locale];
    }
}
