<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Turns a model into an array with the logical names of its columns, for `toReadableArray()` and the JSON.
 */
final class ReadableArrayTransformer
{
    /**
     * The model as an array with its logical column names. The attributes come from attributesToArray(), as in
     * toArray(): casts, dates, accessors of $appends, $visible and $hidden are applied.
     *
     * @return array<string, mixed>
     */
    public static function transform(Model $model): array
    {
        return array_merge(
            self::transformAttributes($model),
            self::transformRelations($model),
        );
    }

    /**
     * Same rule as Eloquent: a key is kept when it is in $visible (if $visible is not empty) and not in $hidden.
     */
    private static function isArrayable(Model $model, string $key): bool
    {
        if (in_array($key, $model->getHidden(), true)) {
            return false;
        }

        $visible = $model->getVisible();

        return [] === $visible
            || in_array($key, $visible, true);
    }

    /**
     * @return array<string, mixed>
     */
    private static function transformAttributes(Model $model): array
    {
        $attributes = $model->attributesToArray();
        $columns    = ColumnResolver::columns($model::class);

        if ([] === $columns) {
            return $attributes;
        }

        /** @var array<string, string> $reverseColumns */
        $reverseColumns = array_flip($columns);
        $result         = [];

        foreach ($attributes as $dbColumn => $value) {
            $result[$reverseColumns[$dbColumn] ?? $dbColumn] = $value;
        }

        return $result;
    }

    /**
     * @param Model|Collection<int, Model> $relation
     *
     * @return array<int|string, mixed>
     */
    private static function transformRelation(Model|Collection $relation): array
    {
        if ($relation instanceof Collection) {
            /** @var array<int, array<string, mixed>> $result */
            $result = $relation
                ->map(fn (Model $model): array => self::transform($model))
                ->all();

            return $result;
        }

        if (method_exists($relation, 'toReadableArray')) {
            /** @var array<string, mixed> $result */
            $result = $relation->toReadableArray();

            return $result;
        }

        /** @var array<string, mixed> $result */
        $result = $relation->toArray();

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private static function transformRelations(Model $model): array
    {
        $result = [];

        foreach ($model->getRelations() as $name => $relation) {
            if (
                ! $relation instanceof Model
                && ! $relation instanceof Collection
            ) {
                continue;
            }

            if (! self::isArrayable($model, (string) $name)) {
                continue;
            }

            $result[(string) $name] = self::transformRelation($relation);
        }

        return $result;
    }
}
