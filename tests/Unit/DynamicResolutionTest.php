<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;
use Zairakai\LaravelEloquent\Tests\TestCase;
use Zairakai\LaravelEloquent\Traits\BaseTable;

final class DynamicResolutionTest extends TestCase
{
    #[Test]
    public function a_redirection_that_leads_to_an_unmapped_key_ends_on_that_key(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const COLUMNS = ['id' => 'user_id'];

            public const COLUMNS_DELETED = ['old' => 'unmapped', 'broken' => 42];
        };

        self::assertSame('unmapped', $model::resolveColumn('old'));
        self::assertSame('broken', $model::resolveColumn('broken'));
        self::assertSame('user_id', $model::resolveColumn('id'));
        self::assertSame('anything', $model::resolveColumn('anything'));
    }

    #[Test]
    public function it_resolves_relations_dynamically(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const array RELATIONS = [
                'roles' => 'custom_roles_method',
            ];
        };

        self::assertEquals('custom_roles_method', $model::resolveRelation('roles'));
        self::assertEquals('other', $model::resolveRelation('other'));
    }

    #[Test]
    public function it_resolves_scopes_dynamically(): void
    {
        $model = new class extends Model
        {
            use BaseTable;

            public const array SCOPES = [
                'suspended' => 'scopeCustomSuspended',
            ];
        };

        self::assertEquals('scopeCustomSuspended', $model::resolveScope('suspended'));
        self::assertEquals('other', $model::resolveScope('other'));
    }
}
