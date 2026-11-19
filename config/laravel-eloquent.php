<?php

declare(strict_types=1);

return [
    /*
    | -------------------------------------------------------------------------
    | Column Resolution Logging
    | -------------------------------------------------------------------------
    |
    | Configure logging behavior for column resolution. This helps track
    | deprecated column usage and missing column mappings during development.
    |
    */

    'logging' => [
        /*
        | -------------------------------------------------------------------------
        | Enable Logging
        | -------------------------------------------------------------------------
        |
        | When enabled, the package will log warnings for deprecated columns
        | (COLUMNS_DELETED) and info messages for missing columns (fallback).
        |
        | Set to false in production to disable all column resolution logging.
        |
        | Default: true (enabled for all environments)
        |
        */
        'enabled' => env('ELOQUENT_LOGGING_ENABLED', true),

        /*
        | -------------------------------------------------------------------------
        | Log Channel
        | -------------------------------------------------------------------------
        |
        | The log channel to use for column resolution messages.
        | Must be a valid channel defined in config/logging.php
        |
        | Common channels: 'stack', 'single', 'daily', 'stderr', 'null'
        |
        | Default: null (uses default Laravel log channel)
        |
        */
        'channel' => env('ELOQUENT_LOGGING_CHANNEL'),

        /*
        | -------------------------------------------------------------------------
        | Log Levels
        | -------------------------------------------------------------------------
        |
        | Configure log levels for different types of column resolution events.
        |
        | Available levels: 'emergency', 'alert', 'critical', 'error',
        |                   'warning', 'notice', 'info', 'debug'
        |
        */
        'levels' => [
            /*
            | Log level for deprecated column access (COLUMNS_DELETED redirect)
            |
            | This indicates legacy code that should be updated to use new column names.
            |
            | Default: 'warning'
            */
            'deprecated' => env('ELOQUENT_LOG_LEVEL_DEPRECATED', 'warning'),

            /*
            | Log level for missing column mappings (fallback to key)
            |
            | This indicates a column key that's not in COLUMNS constant.
            | Usually not critical as the code continues with fallback.
            |
            | Default: 'info'
            */
            'missing' => env('ELOQUENT_LOG_LEVEL_MISSING', 'info'),
        ],

        /*
        | -------------------------------------------------------------------------
        | Include Backtrace
        | -------------------------------------------------------------------------
        |
        | When enabled, log entries will include a backtrace showing where
        | the column resolution was called from. Helpful for debugging but
        | increases log size.
        |
        | Default: true (enabled)
        |
        */
        'include_backtrace' => env('ELOQUENT_LOGGING_BACKTRACE', true),

        /*
        | -------------------------------------------------------------------------
        | Backtrace Depth
        | -------------------------------------------------------------------------
        |
        | Number of stack frames to include in the backtrace (when enabled).
        | Higher values provide more context but increase log size.
        |
        | Default: 5
        |
        */
        'backtrace_depth' => env('ELOQUENT_LOGGING_BACKTRACE_DEPTH', 5),

        /*
        | -------------------------------------------------------------------------
        | Excluded Models
        | -------------------------------------------------------------------------
        |
        | List of fully qualified model class names that should NOT log
        | column resolution messages. Useful for noisy third-party models
        | or models where you intentionally use fallback behavior.
        |
        | Example:
        |   'excluded_models' => [
        |       App\Models\LegacyUser::class,
        |       App\Models\ThirdParty\ExternalModel::class,
        |   ],
        |
        | Default: [] (no models excluded)
        |
        */
        'excluded_models' => [],

        /*
        | -------------------------------------------------------------------------
        | Log Once
        | -------------------------------------------------------------------------
        |
        | When enabled, a message is logged once per process for the same type,
        | model and column. Without it, every instance of a model without
        | COLUMNS, and every access to a deprecated column, writes a line.
        |
        | In a long-lived process (Octane, queue worker) "once" lasts as long as
        | the process.
        |
        | Default: true
        |
        */
        'once' => env('ELOQUENT_LOGGING_ONCE', true),
    ],

    /*
    | -------------------------------------------------------------------------
    | Short-lived Query Cache
    | -------------------------------------------------------------------------
    |
    | When enabled, identical SELECT queries (same connection, SQL and bindings)
    | are cached for a few seconds in the array cache store: duplicate queries
    | (for example the same relation loaded several times) hit the cache
    | instead of the database. It applies to every query of the connections
    | mysql, pgsql, sqlite and sqlsrv, not to some models only.
    |
    | The entries expire after "ttl" seconds, even in a long-lived process. A
    | locked read (lockForUpdate, sharedLock) is never cached. Nothing is
    | cleared on a write: a query that repeats within the TTL after a write
    | reads the cached result, so keep the TTL short (the original
    | implementation used 1 second).
    |
    | Laravel Octane flushes the array store before each request. A queue
    | worker, Horizon or schedule:work does not: only the TTL limits the age of
    | an entry there.
    |
    | Default: false, opt-in per project.
    |
    */

    'request_cache' => [
        'enabled' => env('ELOQUENT_REQUEST_CACHE', false),

        // Seconds an entry is kept. 0 or less turns the cache off.
        'ttl' => (int) env('ELOQUENT_REQUEST_CACHE_TTL', 1),
    ],
];
