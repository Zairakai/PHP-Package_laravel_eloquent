<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

/**
 * Turns the logical name of a column into the name in the database, from the constant COLUMNS of the model. A column of
 * COLUMNS_DELETED is redirected to its new name, with a log line.
 */
final class ColumnResolver
{
    /**
     * @var array<string, array<string, string>>
     */
    private static array $columns = [];

    /**
     * @var array<string, array{columns: array<mixed>, deleted: array<mixed>}>
     */
    private static array $maps = [];

    /**
     * The COLUMNS of the class that are a logical name (string) mapped to a database column (string).
     *
     * @param class-string $modelClass
     *
     * @return array<string, string>
     */
    public static function columns(string $modelClass): array
    {
        if (! isset(self::$columns[$modelClass])) {
            $columns = [];

            foreach (ClassConstants::array($modelClass, 'COLUMNS') as $key => $value) {
                if (
                    is_string($key)
                    && is_string($value)
                ) {
                    $columns[$key] = $value;
                }
            }

            self::$columns[$modelClass] = $columns;
        }

        return self::$columns[$modelClass];
    }

    /**
     * @param class-string $modelClass
     */
    public static function resolve(string $modelClass, string $key): string
    {
        $map      = self::map($modelClass);
        $resolved = $map['columns'][$key] ?? null;

        if (is_string($resolved)) {
            return $resolved;
        }

        // The usual case, a key that is not mapped at all, costs the two lookups above and this one
        if (! isset($map['deleted'][$key])) {
            return $key;
        }

        return self::followRedirects($modelClass, $key);
    }

    /**
     * Follows the keys of COLUMNS_DELETED, with a warning for each, until a column of COLUMNS or a key that no
     * redirection leads further. A loop of redirections stops at the first key seen twice.
     *
     * @param class-string $modelClass
     */
    private static function followRedirects(string $modelClass, string $key): string
    {
        $visited = [];

        while (! in_array($key, $visited, true)) {
            $visited[] = $key;

            $resolved = self::stringAt(ClassConstants::array($modelClass, 'COLUMNS'), $key);

            if (null !== $resolved) {
                return $resolved;
            }

            $redirected = self::stringAt(ClassConstants::array($modelClass, 'COLUMNS_DELETED'), $key);

            if (null === $redirected) {
                break;
            }

            LoggingService::deprecated($modelClass, $key, $redirected);
            $key = $redirected;
        }

        return $key;
    }

    /**
     * The two arrays of constants of the class, read once.
     *
     * @return array{columns: array<mixed>, deleted: array<mixed>}
     */
    private static function map(string $modelClass): array
    {
        return self::$maps[$modelClass] ??= [
            'columns' => ClassConstants::array($modelClass, 'COLUMNS'),
            'deleted' => ClassConstants::array($modelClass, 'COLUMNS_DELETED'),
        ];
    }

    /**
     * @param array<mixed> $values
     */
    private static function stringAt(array $values, string $key): ?string
    {
        $value = $values[$key] ?? null;

        return is_string($value)
            ? $value
            : null;
    }
}
