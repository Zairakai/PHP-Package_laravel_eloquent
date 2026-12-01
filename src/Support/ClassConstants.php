<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

/**
 * Reads the constants of a model class (COLUMNS, RELATIONS, TABLE_NAME...). A class constant never changes, so each one
 * is read once per class: a model reads them at every attribute access and every instance.
 */
final class ClassConstants
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private static array $cache = [];

    /**
     * @return array<mixed>
     */
    public static function array(string $class, string $name): array
    {
        $value = self::find($class, $name);

        return is_array($value)
            ? $value
            : [];
    }

    /**
     * The value of the constant, or null when the class does not define it.
     */
    public static function find(string $class, string $name): mixed
    {
        if (! array_key_exists($name, self::$cache[$class] ?? [])) {
            self::$cache[$class][$name] = defined("{$class}::{$name}")
                ? constant("{$class}::{$name}")
                : null;
        }

        return self::$cache[$class][$name];
    }

    /**
     * The value of the constant when it is a string that is not empty, else null.
     */
    public static function string(string $class, string $name): ?string
    {
        $value = self::find($class, $name);

        return is_string($value) && '' !== $value
            ? $value
            : null;
    }
}
