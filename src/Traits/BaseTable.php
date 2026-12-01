<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Traits;

use Illuminate\Database\Eloquent\JsonEncodingException;
use Zairakai\LaravelEloquent\Support\ClassConstants;
use Zairakai\LaravelEloquent\Support\ColumnResolver;
use Zairakai\LaravelEloquent\Support\LoggingService;
use Zairakai\LaravelEloquent\Support\PrimaryKeyResolver;
use Zairakai\LaravelEloquent\Support\ReadableArrayTransformer;
use Zairakai\LaravelEloquent\Support\RelationResolver;
use Zairakai\LaravelEloquent\Support\ScopeResolver;
use Zairakai\LaravelEloquent\Support\TableNameResolver;

/**
 * What the models of the package share (BaseModel, BasePivot and the models that use the trait): the column, relation and scope names
 * from the constants of the class (COLUMNS, RELATIONS, SCOPES), the table and the primary key found by the resolvers, and the JSON
 * with the logical names.
 */
trait BaseTable
{
    /**
     * The name of the primary key column: PRIMARY_KEY, else the column mapped for `id`, else `id`.
     */
    public static function getPrimaryKeyName(): string
    {
        return PrimaryKeyResolver::resolve(static::class);
    }

    /**
     * The name of the table: TABLE_NAME, else the plural snake case of the class name with the folders as a prefix.
     */
    public static function getTableName(): string
    {
        return TableNameResolver::resolve(static::class);
    }

    /**
     * The name in the database of a logical column name (the key itself when it is not mapped).
     */
    public static function resolveColumn(string $key): string
    {
        return ColumnResolver::resolve(static::class, $key);
    }

    /**
     * The name of the relation method for a logical relation name (the key itself when it is not mapped).
     */
    public static function resolveRelation(string $key): string
    {
        return RelationResolver::resolve(static::class, $key);
    }

    /**
     * The name of the scope method for a logical scope name (the key itself when it is not mapped).
     */
    public static function resolveScope(string $key): string
    {
        return ScopeResolver::resolve(static::class, $key);
    }

    /**
     * @param array<array-key,mixed> $attributes
     *
     * @return $this
     */
    public function fill(array $attributes)
    {
        /** @var array<string, mixed> $transformed */
        $transformed = [];

        // PHP turns a numeric string key into an int: cast it back, the resolver reads strings
        foreach ($attributes as $key => $value) {
            $transformed[static::resolveColumn((string) $key)] = $value;
        }

        return parent::fill($transformed);
    }

    /**
     * @phpstan-param mixed $key
     */
    public function getAttribute(mixed $key): mixed
    {
        // Eloquent passes a key that is not a string too (a numeric array key): it goes to the parent as it is
        // @phpstan-ignore-next-line
        return parent::getAttribute(is_string($key) ? static::resolveColumn($key) : $key);
    }

    /**
     * The name in the database of a logical column name, as `resolveColumn()` gives it.
     */
    public function getColumn(string $key): string
    {
        return static::resolveColumn($key);
    }

    /**
     * The primary key as an int (0 when it is not a scalar): narrows the mixed getKey() for static analysis.
     */
    public function getIntKey(): int
    {
        $key = $this->getKey();

        return is_scalar($key)
            ? (int) $key
            : 0;
    }

    /**
     * The primary key as a string ('' when it is not a scalar): narrows the mixed getKey() for static analysis.
     */
    public function getStringKey(): string
    {
        $key = $this->getKey();

        return is_scalar($key)
            ? (string) $key
            : '';
    }

    /**
     * Sets the table and the primary key of the model when it is built, and logs a model that defines no COLUMNS.
     */
    public function initializeBaseTable(): void
    {
        $this->initializeTable();
        $this->initializePrimaryKey();
        $this->logMissingColumns();
    }

    /**
     * @phpstan-param mixed $key
     */
    public function isFillable(mixed $key): bool
    {
        // Eloquent passes a key that is not a string too (a numeric array key): it goes to the parent as it is
        // @phpstan-ignore-next-line
        return parent::isFillable(is_string($key) ? static::resolveColumn($key) : $key);
    }

    /**
     * @return array<string,mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toReadableArray();
    }

    /**
     * @phpstan-param mixed $key
     */
    public function setAttribute(mixed $key, mixed $value): mixed
    {
        // Eloquent passes a key that is not a string too (a numeric array key): it goes to the parent as it is
        // @phpstan-ignore-next-line
        return parent::setAttribute(is_string($key) ? static::resolveColumn($key) : $key, $value);
    }

    /**
     * The model as JSON, with the logical column names; a JsonEncodingException when it cannot be encoded.
     */
    public function toJson($options = 0): string
    {
        $json = json_encode($this->jsonSerialize(), $options);

        if (false === $json) {
            throw JsonEncodingException::forModel($this, json_last_error_msg());
        }

        return $json;
    }

    /**
     * @return array<string,mixed>
     */
    public function toReadableArray(): array
    {
        return ReadableArrayTransformer::transform($this);
    }

    private function initializePrimaryKey(): void
    {
        $this->setKeyName(PrimaryKeyResolver::resolve(static::class));
    }

    private function initializeTable(): void
    {
        $this->setTable(TableNameResolver::resolve(static::class));
    }

    private function logMissingColumns(): void
    {
        $class   = static::class;
        $columns = ClassConstants::find($class, 'COLUMNS');

        if (
            null  === $columns
            || [] === $columns
        ) {
            LoggingService::missingColumns($class);
        }
    }
}
