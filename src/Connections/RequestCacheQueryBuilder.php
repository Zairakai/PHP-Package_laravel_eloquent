<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Connections;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Query builder that caches SELECT results for a few seconds (laravel-eloquent.request_cache.ttl, 1 second by default).
 *
 * It uses the array cache store. The entries expire by themselves, so a long-lived process (queue worker, Horizon,
 * scheduler) never serves an old result for more than the TTL. A locked read (lockForUpdate, sharedLock) is never
 * cached. Only active when laravel-eloquent.request_cache.enabled = true.
 */
class RequestCacheQueryBuilder extends Builder
{
    /**
     * Build a unique cache key for this query: the connection, the SQL and its bindings.
     */
    protected function getCacheKey(): string
    {
        // serialize() keeps every binding apart, where json_encode() fails on invalid UTF-8 and would give one key to all
        $identity = serialize([
            $this->connection->getName(),
            $this->connection->getDatabaseName(),
            $this->toSql(),
            $this->getBindings(),
        ]);

        return 'rqcache:' . md5($identity);
    }

    /**
     * Run the SELECT against the connection, returning the cached result if available.
     *
     * @return array<int, mixed>
     */
    protected function runSelect(): array
    {
        $ttl = $this->cacheTtl();

        if (
            0 >= $ttl
            || null !== $this->lock
        ) {
            return array_values(parent::runSelect());
        }

        $key   = $this->getCacheKey();
        $store = Cache::store('array');

        /** @var array<int, mixed>|null $cached */
        $cached = $store->get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $results = array_values(parent::runSelect());

        $store->put($key, $results, $ttl);

        return $results;
    }

    private function cacheTtl(): int
    {
        $ttl = config('laravel-eloquent.request_cache.ttl', 1);

        return is_int($ttl)
            ? $ttl
            : 1;
    }
}
