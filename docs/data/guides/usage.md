---
title: Usage
description: The models, the pivots and the trait, the columns, the relations and the scopes, the table name, the JSON, the query cache and the conversion of existing models.
sidebar:
  order: 2
---

## Overview

```php
use Zairakai\LaravelEloquent\Models\BaseModel;

class User extends BaseModel
{
    public const COLUMNS = [
        'id'    => 'user_id',
        'email' => 'user_email',
        'name'  => 'full_name',
    ];
}

User::where('email', 'alice@example.com')->first();
$user->fill(['name' => 'Alice']);
$user->getAttribute('email');
```

## Models, pivots and the trait

| Class | Extends | For |
| :--- | :--- | :--- |
| `BaseModel` | `Model` | models |
| `BaseAuthenticatable` | `Illuminate\Foundation\Auth\User` | models that log in (users, admins) |
| `BasePivot` | `Pivot` | pivots of `belongsToMany`, non-incrementing |
| `BaseMorphPivot` | `MorphPivot` | pivots of `morphToMany`, non-incrementing |

All of them use the `BaseTable` trait, which also gives `getIntKey()` and `getStringKey()`: the primary key as an `int` or a `string`, for static analysis. To keep another base class (a model of a vendor package, for example), use the trait yourself:

```php
use Illuminate\Database\Eloquent\Model;
use Zairakai\LaravelEloquent\Traits\BaseTable;

class Post extends Model
{
    use BaseTable;

    public const COLUMNS = ['id' => 'post_id', 'title' => 'post_title'];
}

class RoleUser extends BasePivot
{
    public const TABLE_NAME = 'role_user';

    public const COLUMNS = ['role_id' => 'fk_role', 'user_id' => 'fk_user'];
}
```

## Columns, relations and scopes

`fill()`, `getAttribute()`, `setAttribute()` and `isFillable()` resolve a logical name to its column. A key that is not in `COLUMNS` is used as it is, and a key that is not a string goes to Eloquent unchanged.

`RELATIONS` and `SCOPES` are **resolution helpers only**: they give the name of a relation method or of a scope method for a logical name. They do not change `$model->roles`, `with('roles')` or the call of a scope.

```php
User::resolveColumn('email');    // 'user_email'
User::resolveRelation('roles');  // the RELATIONS entry, or 'roles'
User::resolveScope('suspended'); // the SCOPES entry, or 'suspended'
```

Rename a column and keep the old key in `COLUMNS_DELETED` to redirect legacy code, with a log line:

```php
public const COLUMNS         = ['id' => 'user_id', 'username' => 'login_name'];
public const COLUMNS_DELETED = ['login' => 'username']; // 'login' resolves to 'login_name'
```

## Table name and primary key

Every folder under `App\Models` segments the models: the folders, in lowercase and joined by `_`, are the prefix of the table name (`App` and `Models` are ignored). `TABLE_NAME` overrides it.

```php
// App\Models\User                  -> users
// App\Models\BlogPost              -> blog_posts
// App\Models\Twitch\User           -> twitch_users
// App\Models\Auth\User             -> auth_users
// App\Models\Twitch\Chat\Message  -> twitch_chat_messages
```

The primary key is, in this order: the `PRIMARY_KEY` constant, the value of `COLUMNS['id']`, then `'id'`.

## JSON serialization

`toReadableArray()` is what `toArray()` gives, with logical names: casts, dates, accessors of `$appends`, `$visible` and `$hidden` apply, to the attributes and to the relations. `toJson()` and `jsonSerialize()` use it, and `toJson()` throws a `JsonEncodingException` when the encoding fails, as Eloquent does.

## Short-lived query cache

Off by default. With `ELOQUENT_REQUEST_CACHE=true`, identical `SELECT` queries (same connection, SQL and bindings) are served from the `array` cache store for `request_cache.ttl` seconds (1 by default).

- It applies to every query of the `mysql`, `pgsql`, `sqlite` and `sqlsrv` connections, not to some models only.
- The entries expire by themselves, in a long-lived process too. Laravel Octane also flushes the `array` store before each request (listener `FlushArrayCache`); a queue worker, Horizon or `schedule:work` does not, so only the TTL limits the age of an entry there.
- **A write clears nothing**: a query that repeats within the TTL after an `insert`, `update` or `delete` reads the cached result. Keep the TTL short.
- A locked read (`lockForUpdate`, `sharedLock`) is never cached.
- Eager loading (`with()`) and `Model::preventLazyLoading()` remove most repeated queries at the source: prefer them.

## Convert existing models

```bash
php artisan eloquent:convert --dry-run                    # preview, nothing is written
php artisan eloquent:convert                              # asks for confirmation
php artisan eloquent:convert --path=app/Domain --force    # another folder, no question
```

It replaces `extends Model`, `extends Pivot` and `extends MorphPivot` with `BaseModel`, `BasePivot` and `BaseMorphPivot`, updates the imports and removes `use BaseTable`. An import that the file still uses (`Model::unguard()`, a type hint) stays.

The converted code is checked before it is written: a file whose result would not be valid PHP is listed as `skipped` and left as it is. An empty `--path` falls back to `app/Models`. The command rewrites files in place: commit your models first.
