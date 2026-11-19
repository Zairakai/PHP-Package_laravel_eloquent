<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Tests\Unit;

use Illuminate\Foundation\Auth\User as Authenticatable;
use PHPUnit\Framework\Attributes\Test;
use Zairakai\LaravelEloquent\Models\BaseAuthenticatable;
use Zairakai\LaravelEloquent\Tests\TestCase;
use Zairakai\LaravelEloquent\Traits\BaseTable;

final class BaseAuthenticatableTest extends TestCase
{
    #[Test]
    public function it_extends_the_authenticatable_user_and_uses_the_base_table_trait(): void
    {
        self::assertSame(Authenticatable::class, get_parent_class(BaseAuthenticatable::class));
        self::assertContains(BaseTable::class, class_uses(BaseAuthenticatable::class));
    }

    #[Test]
    public function it_maps_its_columns_and_hides_the_password_like_a_user(): void
    {
        $user = new class extends BaseAuthenticatable
        {
            public const COLUMNS = ['id' => 'user_id', 'email' => 'user_email', 'password' => 'user_password'];

            protected $hidden = ['user_password'];

            protected $guarded = [];
        };

        $user->fill(['id' => 7, 'email' => 'alice@example.com', 'password' => 'secret']);

        self::assertSame('user_id', $user->getKeyName());
        self::assertSame(7, $user->getIntKey());
        self::assertSame('alice@example.com', $user->getAttribute('email'));
        self::assertSame(['id' => 7, 'email' => 'alice@example.com'], $user->toReadableArray());
    }
}
