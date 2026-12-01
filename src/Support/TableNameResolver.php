<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Support;

use Illuminate\Support\Str;

/**
 * The table of a model: its constant TABLE_NAME, else the plural snake case of the class name, prefixed by the folders under
 * App\Models (Twitch\Chat\Message gives twitch_chat_messages).
 */
final class TableNameResolver
{
    /**
     * @var array<string, string>
     */
    private static array $resolved = [];

    /**
     * @param class-string $class
     */
    public static function resolve(string $class): string
    {
        return self::$resolved[$class] ??= ClassConstants::string($class, 'TABLE_NAME') ?? self::fromClassName($class);
    }

    private static function buildTableName(?string $categoryNamespace, string $className): string
    {
        $tableSuffix = Str::plural(Str::snake($className));

        return null !== $categoryNamespace
            ? $categoryNamespace . '_' . $tableSuffix
            : $tableSuffix;
    }

    /**
     * @param array<string> $namespaceParts
     */
    private static function extractCategoryNamespace(array $namespaceParts): ?string
    {
        $ignored  = ['App', 'Models'];
        $filtered = array_values(
            array_filter(
                $namespaceParts,
                fn (string $part): bool => ! in_array($part, $ignored, true),
            ),
        );

        if ([] === $filtered) {
            return null;
        }

        // Every folder under App\Models is part of the prefix: Twitch\Chat\Message gives twitch_chat_messages
        return implode('_', array_map(
            fn (string $part): string => Str::snake(strtolower($part)),
            $filtered,
        ));
    }

    /**
     * @param class-string $class
     */
    private static function fromClassName(string $class): string
    {
        $namespaceParts = explode('\\', $class);
        $className      = array_pop($namespaceParts);
        $category       = self::extractCategoryNamespace($namespaceParts);

        return self::buildTableName($category, $className);
    }
}
