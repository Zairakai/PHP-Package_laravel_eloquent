<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

/**
 * Reads the laravel-eloquent.logging settings, with a safe default when a value has the wrong type.
 */
final class LoggingConfig
{
    /**
     * The number of calls of the backtrace in a log line (`logging.backtrace_depth`, 5 by default).
     */
    public static function backtraceDepth(): int
    {
        $depth = config('laravel-eloquent.logging.backtrace_depth', 5);

        return is_int($depth)
            ? $depth
            : 5;
    }

    /**
     * The log channel of the lines (`logging.channel`), or null for the default channel.
     */
    public static function channel(): ?string
    {
        $channel = config('laravel-eloquent.logging.channel');

        return is_string($channel)
            ? $channel
            : null;
    }

    /**
     * Whether the package logs at all (`logging.enabled`, on by default).
     */
    public static function enabled(): bool
    {
        $enabled = config('laravel-eloquent.logging.enabled', true);

        return is_bool($enabled)
            ? $enabled
            : true;
    }

    /**
     * Whether the model is in `logging.excluded_models`, so that it is not logged.
     */
    public static function excludes(string $modelClass): bool
    {
        $excluded = config('laravel-eloquent.logging.excluded_models', []);

        if (! is_array($excluded)) {
            return false;
        }

        return in_array($modelClass, $excluded, true);
    }

    /**
     * Whether a log line carries a backtrace (`logging.include_backtrace`, on by default).
     */
    public static function includesBacktrace(): bool
    {
        $include = config('laravel-eloquent.logging.include_backtrace', true);

        return is_bool($include)
            ? $include
            : true;
    }

    /**
     * The log level of a type of line (`logging.levels.<type>`, "warning" by default).
     */
    public static function level(string $type): string
    {
        $level = config("laravel-eloquent.logging.levels.{$type}", 'warning');

        return is_string($level)
            ? $level
            : 'warning';
    }

    /**
     * Whether a line is written only once for each model and key (`logging.once`, on by default).
     */
    public static function once(): bool
    {
        $once = config('laravel-eloquent.logging.once', true);

        return is_bool($once)
            ? $once
            : true;
    }
}
