<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

final class RelationResolver
{
    /**
     * @param class-string $modelClass
     */
    public static function resolve(string $modelClass, string $key): string
    {
        $value = ClassConstants::array($modelClass, 'RELATIONS')[$key] ?? null;

        return is_string($value)
            ? $value
            : $key;
    }
}
