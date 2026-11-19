<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Tests\Unit;

use Illuminate\Database\Eloquent\JsonEncodingException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Test;
use Zairakai\LaravelEloquent\Support\ColumnResolver;
use Zairakai\LaravelEloquent\Support\TableNameResolver;
use Zairakai\LaravelEloquent\Tests\TestCase;
use Zairakai\LaravelEloquent\Traits\BaseTable;

final class BaseTableTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed}>
     */
    public static function keysThatAreNotStrings(): iterable
    {
        yield 'zero' => [0];

        yield 'one' => [1];

        yield 'null' => [null];
    }

    #[Test]
    public function it_applies_json_encoding_options(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            protected $attributes = [
                'id'   => 1,
                'name' => 'Test <script>',
            ];
        };

        $json = $model->toJson(JSON_HEX_TAG);
        self::assertJson($json);
        self::assertStringContainsString('\u003C', $json);
    }

    #[Test]
    public function it_caches_resolved_table_name_and_primary_key(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const PRIMARY_KEY = 'test_id';

            public const TABLE_NAME = 'test_table';
        };

        // First calls should cache the values
        $primaryKey1 = $model::getPrimaryKeyName();
        $tableName1  = $model::getTableName();

        // Second calls should use cached values
        $primaryKey2 = $model::getPrimaryKeyName();
        $tableName2  = $model::getTableName();

        self::assertEquals($primaryKey1, $primaryKey2);
        self::assertEquals($tableName1, $tableName2);
        self::assertEquals('test_id', $primaryKey1);
        self::assertEquals('test_table', $tableName1);
    }

    #[Test]
    #[DoesNotPerformAssertions]
    public function it_calls_logging_service_for_missing_columns(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [];
        };

        config(['laravel-eloquent.logging.enabled' => false]);

        $model->initializeBaseTable();
    }

    #[Test]
    public function it_checks_fillable_using_translated_column(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'name' => 'full_name',
            ];

            protected $fillable = ['full_name'];
        };

        self::assertTrue($model->isFillable('name'));
        self::assertFalse($model->isFillable('password'));
    }

    #[Test]
    public function it_defaults_primary_key_to_id(): void
    {
        $model = new class extends Model
        {
            use BaseTable;
        };

        self::assertEquals('id', $model::getPrimaryKeyName());
    }

    // ============================================================
    // PrimaryKeyResolver defensive guard (non-array COLUMNS)
    // ============================================================

    #[Test]
    public function it_defaults_primary_key_to_id_when_columns_is_not_array(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = 'not-an-array';
        };

        self::assertEquals('id', $model::getPrimaryKeyName());
    }

    #[Test]
    public function it_falls_back_to_key_when_column_is_missing(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'id'   => 'user_id',
                'name' => 'full_name',
            ];
        };

        self::assertEquals('unknown_field', $model->getColumn('unknown_field'));
        self::assertEquals('missing', $model->getColumn('missing'));
    }

    #[Test]
    public function it_falls_back_to_key_without_columns_constant(): void
    {
        $model = new class extends Model
        {
            use BaseTable;
        };

        self::assertEquals('any_key', $model->getColumn('any_key'));
        self::assertEquals('another', $model->getColumn('another'));
    }

    #[Test]
    public function it_filters_hidden_attributes(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            protected $attributes = [
                'id'       => 1,
                'name'     => 'Test',
                'password' => 'secret',
            ];

            protected $hidden = ['password'];
        };

        $readable = $model->toReadableArray();

        self::assertArrayHasKey('id', $readable);
        self::assertArrayHasKey('name', $readable);
        self::assertArrayNotHasKey('password', $readable);
    }

    #[Test]
    public function it_follows_chained_column_redirects(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'id'       => 'user_id',
                'email'    => 'user_email',
                'newField' => 'new_field_name',
            ];

            public const COLUMNS_DELETED = [
                'veryOldField' => 'oldField',
                'oldField'     => 'newField',
            ];
        };

        // Should follow the chain: veryOldField -> oldField -> newField -> 'new_field_name'
        self::assertEquals('new_field_name', $model->getColumn('veryOldField'));
    }

    #[Test]
    public function it_generates_table_name_for_pivot(): void
    {
        $pivot = new class extends Pivot
        {
            use BaseTable;
        };

        $tableName = $pivot::getTableName();
        self::assertIsString($tableName);
        self::assertNotEmpty($tableName);
    }

    #[Test]
    public function it_generates_table_name_from_class_name(): void
    {
        $model = new class extends Model
        {
            use BaseTable;
        };

        $tableName = $model::getTableName();
        self::assertIsString($tableName);
        self::assertNotEmpty($tableName);
    }

    #[Test]
    public function it_generates_table_name_with_namespace_prefix(): void
    {
        self::assertEquals(
            'contact_emails',
            TableNameResolver::resolve($this->classNamed('App\\Models\\Contact\\Email')),
        );

        self::assertEquals(
            'users',
            TableNameResolver::resolve($this->classNamed('App\\Models\\User')),
        );

        self::assertEquals(
            'products',
            TableNameResolver::resolve($this->classNamed('Product')),
        );

        // Every folder under App\Models is part of the prefix
        self::assertEquals('twitch_users', TableNameResolver::resolve($this->classNamed('App\\Models\\Twitch\\User')));
        self::assertEquals('auth_users', TableNameResolver::resolve($this->classNamed('App\\Models\\Auth\\User')));
        self::assertEquals('twitch_chat_messages', TableNameResolver::resolve($this->classNamed('App\\Models\\Twitch\\Chat\\Message')));
        self::assertEquals('contact_pivot_addresses', TableNameResolver::resolve($this->classNamed('App\\Models\\Contact\\Pivot\\Address')));
        self::assertEquals('domain_billing_invoices', TableNameResolver::resolve($this->classNamed('Domain\\Billing\\Models\\Invoice')));
    }

    /**
     * The resolver reads a class name, which does not have to exist in these tests.
     */
    #[Test]
    public function it_gives_the_primary_key_as_an_int_and_as_a_string(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = ['id' => 'id'];

            protected $attributes = ['id' => '12'];
        };

        self::assertSame(12, $model->getIntKey());
        self::assertSame('12', $model->getStringKey());
    }

    #[Test]
    public function it_gives_zero_and_an_empty_string_when_there_is_no_scalar_key(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = ['id' => 'id'];
        };

        self::assertSame(0, $model->getIntKey());
        self::assertSame('', $model->getStringKey());
    }

    #[Test]
    public function it_includes_appended_computed_attributes(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            protected $attributes = [
                'id'   => 1,
                'name' => 'Test',
            ];

            protected $appends = ['computed_value'];

            public function getComputedValueAttribute(): string
            {
                $name = $this->attributes['name'];
                assert(is_string($name));

                return 'computed_' . $name;
            }
        };

        $readable = $model->toReadableArray();

        self::assertArrayHasKey('computed_value', $readable);
        self::assertEquals('computed_Test', $readable['computed_value']);
    }

    #[Test]
    public function it_includes_appends_in_readable_array(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            protected $attributes = [
                'first_name' => 'John',
                'last_name'  => 'Doe',
            ];

            protected $appends = ['full_name'];

            public function getFullNameAttribute(): string
            {
                $firstName = $this->attributes['first_name'];
                $lastName  = $this->attributes['last_name'];
                assert(is_string($firstName) && is_string($lastName));

                return $firstName . ' ' . $lastName;
            }
        };

        $readable = $model->toReadableArray();

        self::assertArrayHasKey('full_name', $readable);
        self::assertEquals('John Doe', $readable['full_name']);
    }

    #[Test]
    #[DataProvider('keysThatAreNotStrings')]
    public function it_leaves_a_key_that_is_not_a_string_to_eloquent(mixed $key): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = ['name' => 'full_name'];

            protected $guarded = [];
        };

        self::assertNull($model->getAttribute($key));
        self::assertIsBool($model->isFillable($key));

        $model->fill([0 => 'first', 'name' => 'Alice']);

        self::assertSame('Alice', $model->getAttribute('name'));
    }

    #[Test]
    #[DoesNotPerformAssertions]
    public function it_logs_missing_columns_when_enabled(): void
    {
        config([
            'laravel-eloquent.logging.enabled' => true,
            'logging.default'                  => 'null_test',
            'logging.channels.null_test'       => [
                'driver' => 'single',
                'path'   => sys_get_temp_dir() . '/laravel-eloquent-test.log',
                'level'  => 'debug',
            ],
        ]);

        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [];
        };

        $model->initializeBaseTable();
    }

    #[Test]
    public function it_prioritizes_columns_over_deleted_columns(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'email' => 'user_email',
            ];

            public const COLUMNS_DELETED = [
                'email' => 'old_email',
            ];
        };

        self::assertEquals('user_email', $model->getColumn('email'));
    }

    #[Test]
    public function it_provides_full_base_table_functionality(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const PRIMARY_KEY = 'custom_id';

            public const TABLE_NAME = 'custom_table';
        };

        self::assertEquals('custom_id', $model::getPrimaryKeyName());
        self::assertEquals('custom_table', $model::getTableName());
    }

    #[Test]
    public function it_provides_full_base_table_functionality_for_pivot(): void
    {
        $pivot = new class extends Pivot
        {
            use BaseTable;

            public const TABLE_NAME = 'user_roles';

            public const PRIMARY_KEY = 'pivot_id';
        };

        self::assertEquals('pivot_id', $pivot::getPrimaryKeyName());
        self::assertEquals('user_roles', $pivot::getTableName());
    }

    #[Test]
    public function it_redirects_deprecated_column_key(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'id'    => 'user_id',
                'email' => 'user_email',
            ];

            public const COLUMNS_DELETED = [
                'mail'     => 'email',
                'username' => 'email',
            ];
        };

        // Should redirect 'mail' -> 'email' -> 'user_email'
        self::assertEquals('user_email', $model->getColumn('mail'));
        self::assertEquals('user_email', $model->getColumn('username'));
    }

    #[Test]
    public function it_resolves_column_statically(): void
    {
        $modelClass = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'id'    => 'user_id',
                'email' => 'user_email',
            ];

            public const COLUMNS_DELETED = [
                'mail' => 'email',
            ];
        };

        self::assertEquals('user_email', $modelClass::resolveColumn('email'));
        self::assertEquals('user_email', $modelClass::resolveColumn('mail'));
        self::assertEquals('unknown', $modelClass::resolveColumn('unknown'));
    }

    #[Test]
    public function it_resolves_column_using_declared_mapping(): void
    {
        $modelClass = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'email' => 'user_email',
            ];
        };

        self::assertSame(
            'user_email',
            ColumnResolver::resolve($modelClass::class, 'email'),
        );
    }

    #[Test]
    public function it_resolves_existing_column_key(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'id'    => 'user_id',
                'email' => 'user_email',
                'name'  => 'full_name',
            ];
        };

        self::assertEquals('user_email', $model->getColumn('email'));
        self::assertEquals('full_name', $model->getColumn('name'));
        self::assertEquals('user_id', $model->getColumn('id'));
    }

    #[Test]
    public function it_resolves_primary_key_from_columns_mapping(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'id'   => 'custom_id',
                'name' => 'full_name',
            ];
        };

        self::assertEquals('custom_id', $model::getPrimaryKeyName());
    }

    #[Test]
    public function it_resolves_primary_key_from_constant(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const PRIMARY_KEY = 'user_id';
        };

        self::assertEquals('user_id', $model::getPrimaryKeyName());
    }

    #[Test]
    public function it_resolves_table_name_from_constant(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const TABLE_NAME = 'custom_table';
        };

        self::assertEquals('custom_table', $model::getTableName());
    }

    // ============================================================
    // ColumnResolver defensive guards (non-array COLUMNS / COLUMNS_DELETED)
    // ============================================================

    #[Test]
    public function it_returns_key_when_columns_constant_is_not_array(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = 'not-an-array';
        };

        self::assertEquals('email', $model->getColumn('email'));
    }

    #[Test]
    public function it_returns_key_when_deleted_columns_constant_is_not_array(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS_DELETED = 'not-an-array';
        };

        self::assertEquals('email', $model->getColumn('email'));
    }

    #[Test]
    public function it_safely_handles_column_redirect_loop(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS_DELETED = [
                'a' => 'b',
                'b' => 'a',
            ];
        };

        self::assertEquals('a', $model->getColumn('a'));
    }

    #[Test]
    public function it_serializes_model_to_json_with_column_mapping(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'id'    => 'model_id',
                'title' => 'model_title',
            ];

            protected $attributes = [
                'model_id'    => 1,
                'model_title' => 'Test Model',
            ];
        };

        $json = json_encode($model);
        self::assertIsString($json);

        $decoded = json_decode($json, true);
        self::assertIsArray($decoded);

        self::assertArrayHasKey('id', $decoded);
        self::assertArrayHasKey('title', $decoded);
        self::assertEquals(1, $decoded['id']);
        self::assertEquals('Test Model', $decoded['title']);
    }

    #[Test]
    public function it_serializes_to_json_array(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            protected $attributes = [
                'id'   => 1,
                'name' => 'Test',
            ];
        };

        $json = $model->jsonSerialize();
        self::assertIsArray($json);
        self::assertArrayHasKey('id', $json);
        self::assertArrayHasKey('name', $json);
    }

    #[Test]
    public function it_throws_instead_of_hiding_a_json_that_cannot_be_encoded(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = ['name' => 'name'];

            protected $attributes = ['name' => "bad \xB1 utf8"];
        };

        $this->expectException(JsonEncodingException::class);

        $model->toJson();
    }

    #[Test]
    public function it_transforms_pivot_columns(): void
    {
        $pivot = new class extends Pivot
        {
            use BaseTable;

            public const COLUMNS = [
                'user_id'     => 'user_id',
                'role_id'     => 'role_id',
                'assigned_at' => 'created_at',
            ];

            protected $attributes = [
                'user_id'    => 1,
                'role_id'    => 2,
                'created_at' => '2024-01-01 00:00:00',
            ];
        };

        $readable = $pivot->toReadableArray();

        self::assertArrayHasKey('user_id', $readable);
        self::assertArrayHasKey('role_id', $readable);
        self::assertArrayHasKey('assigned_at', $readable);
        self::assertEquals(1, $readable['user_id']);
        self::assertEquals(2, $readable['role_id']);
        // created_at is a date: it is serialized as in toArray()
        self::assertEquals('2024-01-01T00:00:00.000000Z', $readable['assigned_at']);
    }

    #[Test]
    public function it_transforms_to_readable_array_with_column_mapping(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'id'   => 'user_id',
                'name' => 'full_name',
            ];

            protected $attributes = [
                'user_id'   => 1,
                'full_name' => 'John Doe',
            ];
        };

        $readable = $model->toReadableArray();

        self::assertArrayHasKey('id', $readable);
        self::assertArrayHasKey('name', $readable);
        self::assertEquals(1, $readable['id']);
        self::assertEquals('John Doe', $readable['name']);
    }

    #[Test]
    public function it_transforms_to_readable_array_without_column_mapping(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            protected $attributes = [
                'id'   => 1,
                'name' => 'Test',
            ];
        };

        $readable = $model->toReadableArray();

        self::assertIsArray($readable);
        self::assertArrayHasKey('id', $readable);
        self::assertArrayHasKey('name', $readable);
    }

    #[Test]
    public function it_translates_column_key_on_set_attribute(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'name' => 'full_name',
            ];
        };

        $model->setAttribute('name', 'Jane Doe');

        self::assertEquals('Jane Doe', $model->getAttributes()['full_name']);
    }

    #[Test]
    public function it_translates_column_keys_on_fill(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = [
                'name' => 'full_name',
            ];

            protected $fillable = ['full_name'];
        };

        $model->fill(['name' => 'John Doe']);

        self::assertEquals('John Doe', $model->getAttributes()['full_name']);
    }

    /**
     * The resolver reads a class name, which does not have to exist in these tests.
     *
     * @return class-string
     */
    private function classNamed(string $name): string
    {
        /** @var class-string $name */
        return $name;
    }
}
