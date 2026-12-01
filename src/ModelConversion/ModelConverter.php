<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\ModelConversion;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Converts the code of a model: it makes the class extend the base class of the package (BaseModel, BasePivot or BaseMorphPivot),
 * removes the import of the Eloquent class when nothing else uses it and removes the BaseTable trait, which the base class
 * already carries.
 */
final class ModelConverter
{
    /**
     * The code of the model after the conversion.
     */
    public function convert(string $content, ModelType $modelType): string
    {
        $base    = $this->baseClass($modelType);
        $content = $this->safeReplace('/extends\s+' . $modelType->value . '\b/', 'extends ' . $base, $content);

        // The import stays when the file still uses the class (Model::unguard(), a type hint...)
        if (! $this->stillUses($content, $modelType->value)) {
            $content = $this->safeReplace(
                '/use\s+' . preg_quote($this->eloquentClass($modelType), '/') . '\s*;\s*\n/',
                '',
                $content,
            );
        }

        // Remove BaseTable trait usage from class body
        $content = $this->safeReplace('/\s*use\s+BaseTable\s*;\s*\n/', "\n", $content);

        // Remove BaseTable trait import
        $content = $this->safeReplace(
            '/use\s+Zairakai\\\\LaravelEloquent\\\\Traits\\\\BaseTable\s*;\s*\n/',
            '',
            $content,
        );

        if (! str_contains($content, 'use Zairakai\\LaravelEloquent\\Models\\' . $base)) {
            return $this->safeReplace(
                '/(namespace\s+[^;]+;\s*\n)/',
                "$1\nuse Zairakai\\LaravelEloquent\\Models\\" . $base . ";\n",
                $content,
            );
        }

        return $content;
    }

    /**
     * @return array<int, string>
     */
    public function describeChanges(string $content, ModelType $modelType): array
    {
        $changes = [sprintf('extends %s → extends %s', $modelType->value, $this->baseClass($modelType))];

        if ($this->hasBaseTableTrait($content)) {
            $changes[] = 'Remove BaseTable trait (included in base class)';
        }

        return $changes;
    }

    /**
     * The type of Eloquent class that the code extends (Model, MorphPivot or Pivot), or null when it extends none of them or already
     * extends the base class of the package.
     */
    public function detectType(string $content): ?ModelType
    {
        foreach (ModelType::cases() as $modelType) {
            if (
                $this->extendsClass($content, $modelType->value)
                && ! $this->extendsClass($content, $this->baseClass($modelType))
            ) {
                return $modelType;
            }
        }

        return null;
    }

    /* -------------------------
       Detection helpers
       ------------------------- */

    /**
     * The class of the package that replaces the Eloquent one.
     */
    private function baseClass(ModelType $modelType): string
    {
        return 'Base' . $modelType->value;
    }

    /**
     * The Eloquent class that the model extends.
     */
    private function eloquentClass(ModelType $modelType): string
    {
        return match ($modelType) {
            ModelType::MODEL       => Model::class,
            ModelType::MORPH_PIVOT => MorphPivot::class,
            ModelType::PIVOT       => Pivot::class,
        };
    }

    private function extendsClass(string $content, string $class): bool
    {
        return 1 === preg_match('/extends\s+' . $class . '\b/', $content);
    }

    private function hasBaseTableTrait(string $content): bool
    {
        return 1 === preg_match('/use\s+BaseTable\s*;/', $content);
    }

    private function safeReplace(string $pattern, string $replacement, string $subject): string
    {
        $result = preg_replace($pattern, $replacement, $subject);

        return is_string($result)
            ? $result
            : $subject;
    }

    /**
     * Whether the code, apart from its use statements, still names the class (Model::unguard(), a type hint...).
     */
    private function stillUses(string $content, string $class): bool
    {
        $code = $this->safeReplace('/^use\s+[^;]+;\s*$/m', '', $content);

        return 1 === preg_match('/(?<![\w\\\\])' . $class . '\b/', $code);
    }
}
