<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Tests\Unit;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Zairakai\LaravelEloquent\ModelConversion\ModelConversionService;
use Zairakai\LaravelEloquent\Tests\TestCase;

final class ModelConversionServiceTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = sprintf('%s/laravel-eloquent-conversion-%s', sys_get_temp_dir(), bin2hex(random_bytes(6)));

        File::makeDirectory($this->path, 0755, true, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->path);

        parent::tearDown();
    }

    #[Test]
    public function it_checks_again_before_writing_a_file_that_changed_since_the_analysis(): void
    {
        File::put($this->path . '/Widget.php', "<?php\n\nnamespace App\\Models;\n\nclass Widget extends Model {}\n");

        $modelConversionService = resolve(ModelConversionService::class);
        $conversions            = $modelConversionService->analyze($this->path);

        $broken = "<?php\n\nclass Widget extends Model { public function ( }\n";
        File::put($this->path . '/Widget.php', $broken);

        self::assertSame(0, $modelConversionService->convert($conversions));
        self::assertSame($broken, File::get($this->path . '/Widget.php'));
    }

    #[Test]
    public function it_converts_a_morph_pivot_and_does_not_mistake_it_for_a_pivot(): void
    {
        File::put($this->path . '/Mediable.php', "<?php\n\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Relations\\MorphPivot;\n\nclass Mediable extends MorphPivot {}\n");
        File::put($this->path . '/RoleUser.php', "<?php\n\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Relations\\Pivot;\n\nclass RoleUser extends Pivot {}\n");

        $modelConversionService = resolve(ModelConversionService::class);
        $conversions            = $modelConversionService->analyze($this->path);
        $types                  = array_map(static fn (array $conversion): string => $conversion['type']->value, $conversions);
        sort($types);

        self::assertSame(['MorphPivot', 'Pivot'], $types);
        self::assertSame(2, $modelConversionService->convert($conversions));

        $morph = File::get($this->path . '/Mediable.php');

        self::assertStringContainsString('extends BaseMorphPivot', $morph);
        self::assertStringContainsString('use Zairakai\\LaravelEloquent\\Models\\BaseMorphPivot;', $morph);
        self::assertStringNotContainsString('Relations\\MorphPivot;', $morph);
        self::assertStringContainsString('extends BasePivot', File::get($this->path . '/RoleUser.php'));
    }

    #[Test]
    public function it_does_not_convert_a_class_that_already_extends_the_base_morph_pivot(): void
    {
        File::put($this->path . '/Mediable.php', "<?php\n\nnamespace App\\Models;\n\nuse Zairakai\\LaravelEloquent\\Models\\BaseMorphPivot;\n\nclass Mediable extends BaseMorphPivot {}\n");

        self::assertSame([], resolve(ModelConversionService::class)->analyze($this->path));
    }

    #[Test]
    public function it_keeps_the_model_import_when_the_file_still_uses_model(): void
    {
        File::put($this->path . '/Widget.php', "<?php\n\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Model;\n\nclass Widget extends Model\n{\n    public static function boot(): void\n    {\n        Model::unguard();\n    }\n}\n");

        $modelConversionService = resolve(ModelConversionService::class);
        $modelConversionService->convert($modelConversionService->analyze($this->path));

        $converted = File::get($this->path . '/Widget.php');

        self::assertStringContainsString('extends BaseModel', $converted);
        self::assertStringContainsString('use Illuminate\\Database\\Eloquent\\Model;', $converted);
        self::assertStringContainsString('Model::unguard();', $converted);
    }

    #[Test]
    public function it_keeps_the_pivot_import_when_the_file_still_uses_pivot(): void
    {
        File::put($this->path . '/RoleUser.php', "<?php\n\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Relations\\Pivot;\n\nclass RoleUser extends Pivot\n{\n    public function same(Pivot \$other): bool\n    {\n        return true;\n    }\n}\n");

        $modelConversionService = resolve(ModelConversionService::class);
        $modelConversionService->convert($modelConversionService->analyze($this->path));

        $converted = File::get($this->path . '/RoleUser.php');

        self::assertStringContainsString('extends BasePivot', $converted);
        self::assertStringContainsString('use Illuminate\\Database\\Eloquent\\Relations\\Pivot;', $converted);
    }

    #[Test]
    public function it_leaves_a_file_alone_when_the_result_would_not_be_valid_php(): void
    {
        $broken = "<?php\n\nnamespace App\\Models;\n\nclass Broken extends Model\n{\n    public function (\n}\n";

        File::put($this->path . '/Broken.php', $broken);

        $modelConversionService = resolve(ModelConversionService::class);
        $conversions            = $modelConversionService->analyze($this->path);

        self::assertCount(1, $conversions);
        self::assertFalse($conversions[0]['valid']);
        self::assertSame(0, $modelConversionService->convert($conversions));
        self::assertSame($broken, File::get($this->path . '/Broken.php'));
    }

    #[Test]
    public function it_removes_the_model_import_when_nothing_else_uses_model(): void
    {
        File::put($this->path . '/Widget.php', "<?php\n\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Model;\n\nclass Widget extends Model {}\n");

        $modelConversionService = resolve(ModelConversionService::class);
        $modelConversionService->convert($modelConversionService->analyze($this->path));

        self::assertStringNotContainsString('use Illuminate\\Database\\Eloquent\\Model;', File::get($this->path . '/Widget.php'));
    }

    #[Test]
    public function it_writes_a_file_whose_conversion_is_valid_php(): void
    {
        File::put($this->path . '/Widget.php', "<?php\n\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Model;\n\nclass Widget extends Model {}\n");

        $modelConversionService = resolve(ModelConversionService::class);
        $conversions            = $modelConversionService->analyze($this->path);

        self::assertCount(1, $conversions);
        self::assertTrue($conversions[0]['valid']);
        self::assertSame(1, $modelConversionService->convert($conversions));
        self::assertStringContainsString('extends BaseModel', File::get($this->path . '/Widget.php'));
    }
}
