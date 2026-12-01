<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Connections;

use Illuminate\Database\SQLiteConnection;
use Zairakai\LaravelEloquent\Concerns\HasRequestQueryCache;

/**
 * The SQLite connection of Laravel with the short-lived query cache: its `query()` returns a RequestCacheQueryBuilder.
 * EloquentServiceProvider registers it for the driver when `laravel-eloquent.request_cache.enabled` is on.
 */
class RequestCacheSQLiteConnection extends SQLiteConnection
{
    use HasRequestQueryCache;
}
