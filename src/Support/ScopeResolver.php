<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

/**
 * Turns the logical name of a scope into the name of the method, from the constant SCOPES of the model (the key itself when
 * it is not mapped).
 */
final class ScopeResolver
{
    /**
     * @param class-string $modelClass
     */
    public static function resolve(string $modelClass, string $key): string
    {
        $value = ClassConstants::array($modelClass, 'SCOPES')[$key] ?? null;

        return is_string($value)
            ? $value
            : $key;
    }
}
