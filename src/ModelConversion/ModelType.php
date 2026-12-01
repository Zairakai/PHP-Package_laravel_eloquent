<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\ModelConversion;

/**
 * The Eloquent classes that can be converted: the value is the name of the class, and the base class of the package is
 * `Base` followed by it.
 */
enum ModelType: string
{
    case MODEL       = 'Model';
    case MORPH_PIVOT = 'MorphPivot';
    case PIVOT       = 'Pivot';
}
