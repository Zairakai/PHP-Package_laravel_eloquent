<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

/**
 * The primary key of a model: its constant PRIMARY_KEY, else the column that COLUMNS maps for `id`, else `id`.
 */
final class PrimaryKeyResolver
{
    /**
     * @var array<string, string>
     */
    private static array $resolved = [];

    /**
     * @param class-string $class
     */
    public static function resolve(string $class): string
    {
        return self::$resolved[$class] ??= ClassConstants::string($class, 'PRIMARY_KEY')
            ?? self::fromColumns($class)
            ?? 'id';
    }

    /**
     * @param class-string $class
     */
    private static function fromColumns(string $class): ?string
    {
        $id = ClassConstants::array($class, 'COLUMNS')['id'] ?? null;

        return is_string($id)
            ? $id
            : null;
    }
}
