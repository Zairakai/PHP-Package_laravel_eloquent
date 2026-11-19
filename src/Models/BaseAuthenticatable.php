<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Zairakai\LaravelEloquent\Traits\BaseTable;

/**
 * BaseModel for the models that log in (users, admins...): it extends the Authenticatable user of Laravel instead of Model.
 */
abstract class BaseAuthenticatable extends Authenticatable
{
    use BaseTable;
}
