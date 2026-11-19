<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

/**
 * Reads the laravel-eloquent.logging settings, with a safe default when a value has the wrong type.
 */
final class LoggingConfig
{
    public static function backtraceDepth(): int
    {
        $depth = config('laravel-eloquent.logging.backtrace_depth', 5);

        return is_int($depth)
            ? $depth
            : 5;
    }

    public static function channel(): ?string
    {
        $channel = config('laravel-eloquent.logging.channel');

        return is_string($channel)
            ? $channel
            : null;
    }

    public static function enabled(): bool
    {
        $enabled = config('laravel-eloquent.logging.enabled', true);

        return is_bool($enabled)
            ? $enabled
            : true;
    }

    public static function excludes(string $modelClass): bool
    {
        $excluded = config('laravel-eloquent.logging.excluded_models', []);

        if (! is_array($excluded)) {
            return false;
        }

        return in_array($modelClass, $excluded, true);
    }

    public static function includesBacktrace(): bool
    {
        $include = config('laravel-eloquent.logging.include_backtrace', true);

        return is_bool($include)
            ? $include
            : true;
    }

    public static function level(string $type): string
    {
        $level = config("laravel-eloquent.logging.levels.{$type}", 'warning');

        return is_string($level)
            ? $level
            : 'warning';
    }

    public static function once(): bool
    {
        $once = config('laravel-eloquent.logging.once', true);

        return is_bool($once)
            ? $once
            : true;
    }
}
