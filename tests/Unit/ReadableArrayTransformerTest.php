<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Tests\Unit;

use BadMethodCallException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;
use Zairakai\LaravelEloquent\Tests\TestCase;
use Zairakai\LaravelEloquent\Traits\BaseTable;

final class ReadableArrayTransformerTest extends TestCase
{
    #[Test]
    public function it_applies_the_casts_the_visible_and_the_hidden_like_to_array(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = ['active' => 'is_active', 'meta' => 'meta_json'];

            protected $attributes = ['is_active' => 1, 'meta_json' => '{"a":1}', 'secret' => 'x', 'token' => 'y'];

            protected $visible = ['is_active', 'meta_json', 'token'];

            protected $hidden = ['token'];

            protected function casts(): array
            {
                return ['is_active' => 'boolean', 'meta_json' => 'array'];
            }
        };

        self::assertSame(['active' => true, 'meta' => ['a' => 1]], $model->toReadableArray());
        self::assertSame($model->toArray(), ['is_active' => true, 'meta_json' => ['a' => 1]]);
    }

    // ============================================================
    // An append that is not a name fails as in Eloquent
    // ============================================================

    #[Test]
    public function it_fails_like_eloquent_for_an_append_that_is_not_a_name(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public function getAppends(): array
            {
                return ['valid_append', 42];
            }

            public function getValidAppendAttribute(): string
            {
                return 'computed';
            }
        };

        $this->expectException(BadMethodCallException::class);

        $model->toReadableArray();
    }

    // ============================================================
    // Defensive guard: COLUMNS constant is not an array (getValidColumns line 36)
    // ============================================================

    #[Test]
    public function it_falls_back_to_raw_attributes_when_columns_constant_is_not_array(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            // Non-array COLUMNS triggers the defensive guard in getValidColumns()
            public const COLUMNS = 'not-an-array';

            protected $attributes = ['id' => 1, 'name' => 'Test'];
        };

        $readable = $model->toReadableArray();

        self::assertIsArray($readable);
        self::assertArrayHasKey('id', $readable);
    }

    // ============================================================
    // Relation: plain Model without toReadableArray() (toArray fallback)
    // ============================================================

    #[Test]
    public function it_falls_back_to_to_array_for_plain_model_relation(): void
    {
        $related = new class extends Model
        {
            // No BaseTable trait — plain Eloquent model
            protected $attributes = ['id' => 99, 'name' => 'plain'];
        };

        $model = new class extends Model
        {
            use BaseTable;

            protected $attributes = ['id' => 1];
        };

        $model->setRelation('plain_related', $related);

        $readable = $model->toReadableArray();

        self::assertArrayHasKey('plain_related', $readable);
        self::assertIsArray($readable['plain_related']);
        self::assertEquals(99, $readable['plain_related']['id']);
    }

    // ============================================================
    // Relation: non-Model/non-Collection value (filtered out)
    // ============================================================

    #[Test]
    public function it_filters_out_non_model_relations(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            protected $attributes = ['id' => 1];
        };

        $model->setRelation('not_a_model', 'just a string');

        $readable = $model->toReadableArray();

        self::assertArrayNotHasKey('not_a_model', $readable);
    }

    #[Test]
    public function it_leaves_out_a_relation_that_is_hidden_or_not_visible(): void
    {
        $related = new class extends Model
        {
            protected $attributes = ['id' => 1];
        };

        $hidden = new class extends Model
        {
            use BaseTable;

            protected $hidden = ['secret_relation'];
        };

        $hidden->setRelation('secret_relation', $related);
        $hidden->setRelation('shown_relation', $related);

        self::assertArrayNotHasKey('secret_relation', $hidden->toReadableArray());
        self::assertArrayHasKey('shown_relation', $hidden->toReadableArray());

        $visible = new class extends Model
        {
            use BaseTable;

            protected $visible = ['only_relation'];
        };

        $visible->setRelation('only_relation', $related);
        $visible->setRelation('other_relation', $related);

        self::assertArrayHasKey('only_relation', $visible->toReadableArray());
        self::assertArrayNotHasKey('other_relation', $visible->toReadableArray());
    }

    // ============================================================
    // Relation: Collection
    // ============================================================

    #[Test]
    public function it_transforms_collection_relation(): void
    {
        $related1 = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = ['itemId' => 'item_id'];

            protected $attributes = ['item_id' => 10];
        };

        $related2 = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = ['itemId' => 'item_id'];

            protected $attributes = ['item_id' => 20];
        };

        $collection = new Collection([$related1, $related2]);

        $model = new class extends Model
        {
            use BaseTable;
        };

        $model->setRelation('items', $collection);

        $readable = $model->toReadableArray();

        self::assertArrayHasKey('items', $readable);
        self::assertIsArray($readable['items']);
        self::assertCount(2, $readable['items']);
        self::assertEquals(10, data_get($readable, 'items.0.itemId'));
        self::assertEquals(20, data_get($readable, 'items.1.itemId'));
    }

    // ============================================================
    // Multiple relations mixed
    // ============================================================

    #[Test]
    public function it_transforms_mixed_relations(): void
    {
        $relatedModel = new class extends Model
        {
            use BaseTable;

            protected $attributes = ['id' => 7];
        };

        $relatedCollection = new Collection([
            new class extends Model
            {
                use BaseTable;

                protected $attributes = ['id' => 8];
            },
        ]);

        $model = new class extends Model
        {
            use BaseTable;

            protected $attributes = ['id' => 1];
        };

        $model->setRelation('single', $relatedModel);
        $model->setRelation('many', $relatedCollection);
        $model->setRelation('ignored', 42); // scalar, filtered

        $readable = $model->toReadableArray();

        self::assertArrayHasKey('single', $readable);
        self::assertArrayHasKey('many', $readable);
        self::assertArrayNotHasKey('ignored', $readable);
    }

    // ============================================================
    // Relation: Model with toReadableArray() (uses BaseTable)
    // ============================================================

    #[Test]
    public function it_uses_to_readable_array_for_related_model_with_base_table(): void
    {
        $related = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = ['userId' => 'user_id'];

            protected $attributes = ['user_id' => 42];
        };

        $model = new class extends Model
        {
            use BaseTable;

            protected $attributes = ['id' => 1];
        };

        $model->setRelation('owner', $related);

        $readable = $model->toReadableArray();

        self::assertArrayHasKey('owner', $readable);
        self::assertIsArray($readable['owner']);
        self::assertEquals(42, $readable['owner']['userId']);
    }
}
