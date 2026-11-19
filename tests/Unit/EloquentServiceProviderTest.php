<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Tests\Unit;

use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\Test;
use Zairakai\LaravelEloquent\EloquentServiceProvider;
use Zairakai\LaravelEloquent\Tests\TestCase;

final class EloquentServiceProviderTest extends TestCase
{
    #[Test]
    public function it_publishes_the_stubs_that_make_model_reads(): void
    {
        $paths = ServiceProvider::pathsToPublish(EloquentServiceProvider::class, 'laravel-eloquent-stubs');
        $names = [];

        foreach ($paths as $target) {
            self::assertIsString($target);
            $names[] = basename($target);
        }

        sort($names);

        self::assertSame(['model.morph-pivot.stub', 'model.pivot.stub', 'model.stub'], $names);

        foreach (array_keys($paths) as $source) {
            self::assertFileExists($source);
        }
    }

    #[Test]
    public function the_morph_pivot_stub_extends_the_base_morph_pivot(): void
    {
        $stub = (string) file_get_contents(__DIR__ . '/../../stubs/model.morph-pivot.stub');

        self::assertStringContainsString('use Zairakai\\LaravelEloquent\\Models\\BaseMorphPivot;', $stub);
        self::assertStringContainsString('class {{ class }} extends BaseMorphPivot', $stub);
    }
}
