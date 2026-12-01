<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

/**
 * Turns the logical name of a relation into the name of the method, from the constant RELATIONS of the model (the key itself
 * when it is not mapped).
 */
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
