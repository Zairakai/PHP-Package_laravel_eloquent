<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;
use Zairakai\LaravelEloquent\Models\BaseModel;
use Zairakai\LaravelEloquent\Tests\TestCase;

final class BaseModelClassTest extends TestCase
{
    #[Test]
    public function it_extends_eloquent_model(): void
    {
        new class extends BaseModel {};

        self::assertSame(Model::class, get_parent_class(BaseModel::class));
    }

    #[Test]
    public function it_maps_columns_to_readable_keys(): void
    {
        $model = new class extends BaseModel
        {
            public const COLUMNS = [
                'id'    => 'user_id',
                'email' => 'user_email',
            ];

            protected $attributes = [
                'user_id'    => 1,
                'user_email' => 'test@example.com',
            ];
        };

        $readable = $model->toReadableArray();

        self::assertArrayHasKey('id', $readable);
        self::assertArrayHasKey('email', $readable);
        self::assertEquals(1, $readable['id']);
        self::assertEquals('test@example.com', $readable['email']);
    }

    #[Test]
    public function it_provides_base_table_functionality(): void
    {
        $model = new class extends BaseModel
        {
            public const TABLE_NAME = 'custom_table';

            public const PRIMARY_KEY = 'custom_id';
        };

        self::assertEquals('custom_table', $model::getTableName());
        self::assertEquals('custom_id', $model::getPrimaryKeyName());
    }

    #[Test]
    public function it_resolves_column_statically(): void
    {
        $model = new class extends BaseModel
        {
            public const COLUMNS = [
                'email' => 'user_email_address',
            ];
        };

        self::assertEquals('user_email_address', $model::resolveColumn('email'));
        self::assertEquals('unknown', $model::resolveColumn('unknown'));
    }

    #[Test]
    public function it_serializes_to_json_with_column_mapping(): void
    {
        $model = new class extends BaseModel
        {
            public const COLUMNS = [
                'id'   => 'user_id',
                'name' => 'full_name',
            ];

            protected $attributes = [
                'user_id'   => 42,
                'full_name' => 'John Doe',
            ];
        };

        $json = json_encode($model);
        self::assertIsString($json);

        $decoded = json_decode($json, true);
        self::assertIsArray($decoded);
        self::assertEquals(42, $decoded['id']);
        self::assertEquals('John Doe', $decoded['name']);
    }
}
