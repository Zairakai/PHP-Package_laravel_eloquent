<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Models;

use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Zairakai\LaravelEloquent\Traits\BaseTable;

/**
 * Pivot of a polymorphic many-to-many relation (morphToMany): Laravel sets the morph type on a MorphPivot when the
 * relation uses ->using(). Non-incrementing by default, like BasePivot.
 */
abstract class BaseMorphPivot extends MorphPivot
{
    use BaseTable;

    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setIncrementing(false);
    }
}
