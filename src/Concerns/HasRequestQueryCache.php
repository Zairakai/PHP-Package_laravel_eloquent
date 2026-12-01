<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Concerns;

use Illuminate\Database\Query\Builder;
use Zairakai\LaravelEloquent\Connections\RequestCacheQueryBuilder;

/**
 * Overrides the connection's query() factory to return a RequestCacheQueryBuilder.
 * Applied to per-driver connection classes registered by EloquentServiceProvider.
 */
trait HasRequestQueryCache
{
    /**
     * The query builder of the connection: a RequestCacheQueryBuilder, with the grammar and the post processor of the connection.
     */
    public function query(): Builder
    {
        return new RequestCacheQueryBuilder(
            $this,
            $this->getQueryGrammar(),
            $this->getPostProcessor(),
        );
    }
}
