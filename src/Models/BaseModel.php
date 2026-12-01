<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Zairakai\LaravelEloquent\Traits\BaseTable;

/**
 * The base class of the models: an Eloquent Model with the trait BaseTable (column mapping, table name, primary key, JSON).
 */
abstract class BaseModel extends Model
{
    use BaseTable;
}
