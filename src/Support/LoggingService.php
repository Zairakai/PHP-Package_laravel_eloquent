<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

use Illuminate\Support\Facades\Log;

final class LoggingService
{
    /**
     * What was already logged by this process (type, model and key), when logging.once is on.
     *
     * @var array<string, true>
     */
    private static array $logged = [];

    public static function deprecated(string $modelClass, string $oldKey, string $newKey): void
    {
        if (
            ! LoggingConfig::enabled()
            || LoggingConfig::excludes($modelClass)
            || self::alreadyLogged('deprecated', $modelClass, $oldKey)
        ) {
            return;
        }

        $level   = LoggingConfig::level('deprecated');
        $message = sprintf(
            'Deprecated column "%s" accessed in %s, redirected to "%s"',
            $oldKey,
            $modelClass,
            $newKey,
        );

        self::log($level, $message, $modelClass);
    }

    public static function missingColumns(string $modelClass): void
    {
        if (
            ! LoggingConfig::enabled()
            || LoggingConfig::excludes($modelClass)
            || self::alreadyLogged('missing-columns', $modelClass)
        ) {
            return;
        }

        $level   = LoggingConfig::level('missing');
        $message = sprintf('No COLUMNS defined in %s model.', $modelClass);

        self::log($level, $message, $modelClass);
    }

    public static function missingMapping(string $modelClass, string $key): void
    {
        if (
            ! LoggingConfig::enabled()
            || LoggingConfig::excludes($modelClass)
            || self::alreadyLogged('missing-mapping', $modelClass, $key)
        ) {
            return;
        }

        $level   = LoggingConfig::level('missing');
        $message = sprintf(
            'Column "%s" not found in COLUMNS mapping for %s, using key as fallback',
            $key,
            $modelClass,
        );

        self::log($level, $message, $modelClass);
    }

    /**
     * Forgets what was logged, so that the next occurrences are logged again.
     */
    public static function reset(): void
    {
        self::$logged = [];
    }

    private static function alreadyLogged(string $type, string $modelClass, string $key = ''): bool
    {
        if (! LoggingConfig::once()) {
            return false;
        }

        $id = $type . '|' . $modelClass . '|' . $key;

        if (isset(self::$logged[$id])) {
            return true;
        }

        self::$logged[$id] = true;

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private static function buildContext(string $modelClass): array
    {
        $context = ['model' => $modelClass];

        if (LoggingConfig::includesBacktrace()) {
            $context['backtrace'] = self::getBacktrace();
        }

        return $context;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function getBacktrace(): array
    {
        $depth = LoggingConfig::backtraceDepth();
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, $depth + 4);

        // Skip internal calls (LoggingService methods)
        return array_slice($trace, 4, $depth);
    }

    /**
     * @param array<string, mixed>|null $context
     */
    private static function log(string $level, string $message, string $modelClass, ?array $context = null): void
    {
        $context ??= self::buildContext($modelClass);
        $channel = LoggingConfig::channel();

        if (null !== $channel) {
            Log::channel($channel)->log($level, $message, $context);

            return;
        }

        Log::log($level, $message, $context);
    }
}
