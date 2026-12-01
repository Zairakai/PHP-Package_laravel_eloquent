<?php

declare(strict_types=1);

use PhpCsFixer\Fixer\ReturnNotation\ReturnAssignmentFixer;
use SlevomatCodingStandard\Sniffs\TypeHints\ParameterTypeHintSniff;

// Only what is specific to the project, and why: the base configuration is in vendor/zairakai/laravel-dev-tools.
// For the lists (remove, add, exclude) use the spread operator: array_replace_recursive() replaces by index.
$baseConfig = require dirname(__DIR__, 2) . '/vendor/zairakai/laravel-dev-tools/config/phpinsights.php';

// BaseTable uses mixed-type magic methods (getAttribute, setAttribute, isFillable) overriding Eloquent parent with mixed parameter - strict type hints cannot apply.
$baseConfig['config'][ParameterTypeHintSniff::class] = [
    ...($baseConfig['config'][ParameterTypeHintSniff::class] ?? []),
    'exclude' => [
        ...($baseConfig['config'][ParameterTypeHintSniff::class]['exclude'] ?? []),
        'Traits/BaseTable.php',
    ],
];

// ReadableArrayTransformer uses intermediate variable assignments for clarity when building transformed arrays - ReturnAssignment rule is excluded.
$baseConfig['config'][ReturnAssignmentFixer::class] = [
    ...($baseConfig['config'][ReturnAssignmentFixer::class] ?? []),
    'exclude' => [
        ...($baseConfig['config'][ReturnAssignmentFixer::class]['exclude'] ?? []),
        'Support/ReadableArrayTransformer.php',
    ],
];

return $baseConfig;
