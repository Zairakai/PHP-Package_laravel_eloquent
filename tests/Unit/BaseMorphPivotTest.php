<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Tests\Unit;

use Illuminate\Database\Eloquent\Relations\MorphPivot;
use PHPUnit\Framework\Attributes\Test;
use Zairakai\LaravelEloquent\Models\BaseMorphPivot;
use Zairakai\LaravelEloquent\Tests\TestCase;
use Zairakai\LaravelEloquent\Traits\BaseTable;

final class BaseMorphPivotTest extends TestCase
{
    #[Test]
    public function it_extends_morph_pivot_and_uses_the_base_table_trait(): void
    {
        self::assertSame(MorphPivot::class, get_parent_class(BaseMorphPivot::class));
        self::assertContains(BaseTable::class, class_uses(BaseMorphPivot::class));
    }

    #[Test]
    public function it_is_not_incrementing_and_maps_its_columns(): void
    {
        $pivot = new class extends BaseMorphPivot
        {
            public const COLUMNS = ['mediableId' => 'mediable_id', 'mediableType' => 'mediable_type'];

            public const TABLE_NAME = 'mediables';
        };

        $pivot->fill(['mediableId' => 5, 'mediableType' => 'post']);

        self::assertFalse($pivot->getIncrementing());
        self::assertSame('mediables', $pivot->getTable());
        self::assertSame(5, $pivot->getAttribute('mediableId'));
        self::assertSame(['mediableId' => 5, 'mediableType' => 'post'], $pivot->toReadableArray());
    }
}
