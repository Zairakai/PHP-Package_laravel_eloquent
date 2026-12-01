<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Tests\Unit;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Zairakai\LaravelEloquent\Connections\RequestCacheMySqlConnection;
use Zairakai\LaravelEloquent\Connections\RequestCachePostgresConnection;
use Zairakai\LaravelEloquent\Connections\RequestCacheQueryBuilder;
use Zairakai\LaravelEloquent\Connections\RequestCacheSQLiteConnection;
use Zairakai\LaravelEloquent\Connections\RequestCacheSqlServerConnection;
use Zairakai\LaravelEloquent\EloquentServiceProvider;
use Zairakai\LaravelEloquent\Tests\TestCase;

final class RequestCacheQueryBuilderTest extends TestCase
{
    #[Test]
    public function a_locked_read_is_never_cached(): void
    {
        config(['laravel-eloquent.request_cache.ttl' => 60]);
        $connection = $this->tableConnection('one');

        self::assertCount(1, $connection->table('t')->lockForUpdate()->get());

        $connection->table('t')->insert(['name' => 'b']);

        self::assertCount(2, $connection->table('t')->lockForUpdate()->get());
    }

    #[Test]
    public function a_ttl_of_zero_turns_the_cache_off(): void
    {
        config(['laravel-eloquent.request_cache.ttl' => 0]);
        $connection = $this->tableConnection('one');

        self::assertCount(1, $connection->table('t')->get());

        $connection->table('t')->insert(['name' => 'b']);

        self::assertCount(2, $connection->table('t')->get());
    }

    #[Test]
    public function an_entry_expires_after_the_ttl(): void
    {
        config(['laravel-eloquent.request_cache.ttl' => 1]);
        $connection = $this->tableConnection('one');

        self::assertCount(1, $connection->table('t')->get());

        $connection->table('t')->insert(['name' => 'b']);

        // Within the TTL the cached result is served: a write clears nothing, so the TTL has to stay short
        self::assertCount(1, $connection->table('t')->get());

        Date::setTestNow(Date::now()->addSeconds(2));

        self::assertCount(2, $connection->table('t')->get());

        Date::setTestNow();
    }

    #[Test]
    public function bindings_that_are_not_valid_utf8_do_not_share_a_key(): void
    {
        $connection = $this->tableConnection('one');

        $first  = $connection->table('t')->where('name', "\xB1");
        $second = $connection->table('t')->where('name', "\xB2");

        self::assertInstanceOf(RequestCacheQueryBuilder::class, $first);
        self::assertInstanceOf(RequestCacheQueryBuilder::class, $second);
        self::assertNotSame($this->getCacheKey($first), $this->getCacheKey($second));
    }

    #[Test]
    public function cache_key_differs_for_different_queries(): void
    {
        $requestCacheSQLiteConnection = $this->makeConnection();
        $builder1                     = $requestCacheSQLiteConnection->query()->from('users')->where('id', 1);
        $builder2                     = $requestCacheSQLiteConnection->query()->from('users')->where('id', 2);

        self::assertInstanceOf(RequestCacheQueryBuilder::class, $builder1);
        self::assertInstanceOf(RequestCacheQueryBuilder::class, $builder2);

        self::assertNotSame(
            $this->getCacheKey($builder1),
            $this->getCacheKey($builder2),
        );
    }

    #[Test]
    public function cache_key_has_rqcache_prefix(): void
    {
        $requestCacheSQLiteConnection = $this->makeConnection();
        $builder                      = $requestCacheSQLiteConnection->query()->from('users');

        self::assertInstanceOf(RequestCacheQueryBuilder::class, $builder);
        self::assertStringStartsWith('rqcache:', $this->getCacheKey($builder));
    }

    // ================================================================
    // RequestCacheQueryBuilder
    // ================================================================

    #[Test]
    public function cache_key_is_deterministic_for_same_query(): void
    {
        $requestCacheSQLiteConnection = $this->makeConnection();
        $builder1                     = $requestCacheSQLiteConnection->query()->from('users')->where('id', 1);
        $builder2                     = $requestCacheSQLiteConnection->query()->from('users')->where('id', 1);

        self::assertInstanceOf(RequestCacheQueryBuilder::class, $builder1);
        self::assertInstanceOf(RequestCacheQueryBuilder::class, $builder2);

        self::assertSame(
            $this->getCacheKey($builder1),
            $this->getCacheKey($builder2),
        );
    }

    // ================================================================
    // Connection resolvers registered when enabled
    // ================================================================

    #[Test]
    public function no_resolver_registered_when_disabled(): void
    {
        config(['laravel-eloquent.request_cache.enabled' => false]);

        // Default Laravel connection (no custom resolver)
        self::assertNull(Connection::getResolver('sqlite'));
    }

    #[Test]
    public function request_cache_can_be_enabled_via_config(): void
    {
        config(['laravel-eloquent.request_cache.enabled' => true]);

        self::assertTrue(config('laravel-eloquent.request_cache.enabled'));
    }

    // ================================================================
    // Connection classes use HasRequestQueryCache
    // ================================================================

    #[Test]
    public function request_cache_connection_classes_exist(): void
    {
        self::assertTrue(class_exists(RequestCacheMySqlConnection::class));
        self::assertTrue(class_exists(RequestCachePostgresConnection::class));
        self::assertTrue(class_exists(RequestCacheSQLiteConnection::class));
        self::assertTrue(class_exists(RequestCacheSqlServerConnection::class));
    }

    // ================================================================
    // Config
    // ================================================================

    #[Test]
    public function request_cache_is_disabled_by_default(): void
    {
        self::assertFalse(config('laravel-eloquent.request_cache.enabled'));
    }

    #[Test]
    public function resolvers_registered_for_all_drivers_when_enabled(): void
    {
        config(['laravel-eloquent.request_cache.enabled' => true]);

        // Re-boot the service provider to trigger bootRequestQueryCache()
        new EloquentServiceProvider(app())->boot();

        foreach (['mysql', 'pgsql', 'sqlite', 'sqlsrv'] as $driver) {
            self::assertNotNull(Connection::getResolver($driver), "No resolver for driver: {$driver}");
        }
    }

    #[Test]
    public function run_select_returns_cached_result_on_second_call(): void
    {
        $requestCacheSQLiteConnection = $this->makeInMemoryConnection();
        $requestCacheSQLiteConnection->statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
        $requestCacheSQLiteConnection->table('users')->insert(['id' => 1, 'name' => 'Alice']);

        $builder1 = new RequestCacheQueryBuilder($requestCacheSQLiteConnection, $requestCacheSQLiteConnection->getQueryGrammar(), $requestCacheSQLiteConnection->getPostProcessor());
        $builder1->from('users')->where('id', 1);
        $result1 = $builder1->get()->toArray();

        // Mutate DB - cached result should still be returned
        $requestCacheSQLiteConnection->table('users')->where('id', 1)->update(['name' => 'Bob']);

        $builder2 = new RequestCacheQueryBuilder($requestCacheSQLiteConnection, $requestCacheSQLiteConnection->getQueryGrammar(), $requestCacheSQLiteConnection->getPostProcessor());
        $builder2->from('users')->where('id', 1);
        $result2 = $builder2->get()->toArray();

        self::assertSame($result1, $result2);
        self::assertSame('Alice', data_get($result1, '0.name'));
    }

    #[Test]
    public function run_select_stores_result_in_array_cache(): void
    {
        $requestCacheSQLiteConnection = $this->makeInMemoryConnection();
        $requestCacheSQLiteConnection->statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
        $requestCacheSQLiteConnection->table('users')->insert(['id' => 1, 'name' => 'Alice']);

        $requestCacheQueryBuilder = new RequestCacheQueryBuilder($requestCacheSQLiteConnection, $requestCacheSQLiteConnection->getQueryGrammar(), $requestCacheSQLiteConnection->getPostProcessor());
        $requestCacheQueryBuilder->from('users')->where('id', 1);

        $key = $this->getCacheKey($requestCacheQueryBuilder);

        self::assertFalse(Cache::store('array')->has($key));

        $requestCacheQueryBuilder->get();

        self::assertTrue(Cache::store('array')->has($key));
    }

    #[Test]
    public function sqlite_resolver_creates_request_cache_sqlite_connection(): void
    {
        config(['laravel-eloquent.request_cache.enabled' => true]);
        new EloquentServiceProvider(app())->boot();

        $resolver = Connection::getResolver('sqlite');
        self::assertNotNull($resolver);

        $pdo        = new PDO('sqlite::memory:');
        $connection = $resolver($pdo, ':memory:', '', ['driver' => 'sqlite']);

        self::assertInstanceOf(RequestCacheSQLiteConnection::class, $connection);
    }

    #[Test]
    public function the_key_tells_two_connections_apart(): void
    {
        $first  = $this->tableConnection('one')->table('t')->where('id', 1);
        $second = $this->tableConnection('two')->table('t')->where('id', 1);

        self::assertInstanceOf(RequestCacheQueryBuilder::class, $first);
        self::assertInstanceOf(RequestCacheQueryBuilder::class, $second);
        self::assertNotSame($this->getCacheKey($first), $this->getCacheKey($second));
    }

    /**
     * Access the protected getCacheKey() via reflection.
     */
    private function getCacheKey(RequestCacheQueryBuilder $requestCacheQueryBuilder): string
    {
        $reflectionMethod = new ReflectionMethod($requestCacheQueryBuilder, 'getCacheKey');

        /** @var string */
        return $reflectionMethod->invoke($requestCacheQueryBuilder);
    }

    // ================================================================
    // Helpers
    // ================================================================

    private function makeConnection(): RequestCacheSQLiteConnection
    {
        $pdo = new PDO('sqlite::memory:');

        return new RequestCacheSQLiteConnection($pdo, ':memory:', '', ['driver' => 'sqlite']);
    }

    private function makeInMemoryConnection(): RequestCacheSQLiteConnection
    {
        $pdo = new PDO('sqlite::memory:');

        return new RequestCacheSQLiteConnection($pdo, ':memory:', '', ['driver' => 'sqlite', 'database' => ':memory:']);
    }

    private function tableConnection(string $database): RequestCacheSQLiteConnection
    {
        Cache::store('array')->flush();

        $connection = new RequestCacheSQLiteConnection(new PDO('sqlite::memory:'), $database, '', ['driver' => 'sqlite']);
        $connection->statement('create table t (id integer primary key, name text)');
        $connection->table('t')->insert(['name' => 'a']);

        return $connection;
    }
}
