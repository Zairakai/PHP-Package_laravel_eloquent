<p align="center">
  <img src="https://gitlab.com/zairakai/php-packages/laravel-eloquent/-/raw/main/assets/icon.png" alt="Laravel Eloquent" width="160">
</p>

# zairakai/laravel-eloquent

[![Main][pipeline-main-badge]][pipeline-main-link]
[![Develop][pipeline-develop-badge]][pipeline-develop-link]
[![Coverage][coverage-badge]][coverage-link]

[![GitLab Release][gitlab-release-badge]][gitlab-release]
[![Packagist][packagist-badge]][packagist]
[![Docs][docs-badge]][docs]
[![Downloads][downloads-badge]][packagist]
[![License][license-badge]][license]

[![PHP][php-badge]][php]
[![Laravel][laravel-badge]][laravel]
[![Static Analysis][phpstan-badge]][phpstan]
[![Code Style][pint-badge]][pint]

Eloquent base classes and helpers for safer column mapping, automatic table detection, and clean JSON serialization.

**Documentation: [laravel-eloquent-daeeae.gitlab.io][docs]**

---

## Features

- **Column mapping**: use logical names in your code, the model reads and writes the physical columns (`COLUMNS`).
- **Automatic table and primary key**: derived from the class and its folder, with explicit overrides.
- **Deprecated column tracking**: redirect a renamed column, with a log line (`COLUMNS_DELETED`).
- **Safe JSON**: `toJson()` and `toReadableArray()` follow the rules of `toArray()` and use logical names.
- **`BaseModel`, `BasePivot` and the `BaseTable` trait**: the same behavior on a new class or an existing model.
- **`eloquent:convert`**: converts existing `Model` and `Pivot` classes.
- **Opt-in short-lived query cache** and **configurable logging**.

## Requirements

PHP 8.4 or higher and Laravel 12 or 13 (`illuminate/database` and `illuminate/support`).

## Install

```bash
composer require zairakai/laravel-eloquent
php artisan vendor:publish --tag=laravel-eloquent-config   # optional
```

## Usage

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

<details>
<summary>Models, pivots and the trait</summary>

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

</details>

<details>
<summary>Columns, relations and scopes</summary>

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

</details>

<details>
<summary>Table name and primary key</summary>

Every folder under `App\Models` segments the models: the folders, in lowercase and joined by `_`, are the prefix of the table name (`App` and `Models` are ignored). `TABLE_NAME` overrides it.

```php
// App\Models\User                  -> users
// App\Models\BlogPost              -> blog_posts
// App\Models\Twitch\User           -> twitch_users
// App\Models\Auth\User             -> auth_users
// App\Models\Twitch\Chat\Message  -> twitch_chat_messages
```

The primary key is, in this order: the `PRIMARY_KEY` constant, the value of `COLUMNS['id']`, then `'id'`.

</details>

<details>
<summary>JSON serialization</summary>

`toReadableArray()` is what `toArray()` gives, with logical names: casts, dates, accessors of `$appends`, `$visible` and `$hidden` apply, to the attributes and to the relations. `toJson()` and `jsonSerialize()` use it, and `toJson()` throws a `JsonEncodingException` when the encoding fails, as Eloquent does.

</details>

<details>
<summary>Configuration and logging</summary>

Key options of `config/laravel-eloquent.php`:

| Key | Default | Description |
| :--- | :--- | :--- |
| `logging.enabled` | `true` | Turn the logging of the column resolution on or off. |
| `logging.channel` | `null` | Log channel (the default channel when null). |
| `logging.levels.deprecated` | `'warning'` | Level for a deprecated column. |
| `logging.levels.missing` | `'info'` | Level for a column that is not in `COLUMNS`. |
| `logging.include_backtrace` | `true` | Add a backtrace to the log lines. |
| `logging.backtrace_depth` | `5` | Frames of the backtrace. |
| `logging.excluded_models` | `[]` | Models left out of the logging. |
| `logging.once` | `true` | One line per process for the same type, model and column, instead of one per instance or access. |
| `request_cache.enabled` | `false` | Turn the short-lived query cache on. |
| `request_cache.ttl` | `1` | Seconds an entry is kept. `0` turns the cache off. |

Environment variables: `ELOQUENT_LOGGING_ENABLED`, `ELOQUENT_LOGGING_CHANNEL`, `ELOQUENT_LOG_LEVEL_DEPRECATED`, `ELOQUENT_LOG_LEVEL_MISSING`, `ELOQUENT_LOGGING_BACKTRACE`, `ELOQUENT_LOGGING_BACKTRACE_DEPTH`, `ELOQUENT_LOGGING_ONCE`, `ELOQUENT_REQUEST_CACHE` and `ELOQUENT_REQUEST_CACHE_TTL`.

</details>

<details>
<summary>Short-lived query cache</summary>

Off by default. With `ELOQUENT_REQUEST_CACHE=true`, identical `SELECT` queries (same connection, SQL and bindings) are served from the `array` cache store for `request_cache.ttl` seconds (1 by default).

- It applies to every query of the `mysql`, `pgsql`, `sqlite` and `sqlsrv` connections, not to some models only.
- The entries expire by themselves, in a long-lived process too. Laravel Octane also flushes the `array` store before each request (listener `FlushArrayCache`); a queue worker, Horizon or `schedule:work` does not, so only the TTL limits the age of an entry there.
- **A write clears nothing**: a query that repeats within the TTL after an `insert`, `update` or `delete` reads the cached result. Keep the TTL short.
- A locked read (`lockForUpdate`, `sharedLock`) is never cached.
- Eager loading (`with()`) and `Model::preventLazyLoading()` remove most repeated queries at the source: prefer them.

</details>

<details>
<summary>Stubs</summary>

```bash
php artisan vendor:publish --tag=laravel-eloquent-stubs
```

The stubs are published in the `stubs` folder of the application, where Laravel reads them before its own:

- `model.stub` is used by `make:model` and extends `BaseModel`;
- `model.pivot.stub` is used by `make:model --pivot` and extends `BasePivot`;
- `model.morph-pivot.stub` is used by `make:model --morph-pivot` and extends `BaseMorphPivot`;

</details>

<details>
<summary>Convert existing models</summary>

```bash
php artisan eloquent:convert --dry-run                    # preview, nothing is written
php artisan eloquent:convert                              # asks for confirmation
php artisan eloquent:convert --path=app/Domain --force    # another folder, no question
```

It replaces `extends Model`, `extends Pivot` and `extends MorphPivot` with `BaseModel`, `BasePivot` and `BaseMorphPivot`, updates the imports and removes `use BaseTable`. An import that the file still uses (`Model::unguard()`, a type hint) stays.

The converted code is checked before it is written: a file whose result would not be valid PHP is listed as `skipped` and left as it is. An empty `--path` falls back to `app/Models`. The command rewrites files in place: commit your models first.

</details>

## Development

```bash
make quality        # pint + phpstan + rector + insights + markdownlint + shellcheck
make quality-fast   # pint + phpstan + markdownlint
make test           # phpunit
```

---

## Statistics

![Statistics of laravel-eloquent][stats-card]

## Contributing

Contributions are welcome. Please read [CONTRIBUTING.md][contributing] for the project-specific workflow and quality standards.

---

## Getting Help

[![License][license-badge]][license]
[![Security Policy][security-badge]][security]
[![Issues][issues-badge]][issues]

**Made with ❤️ by [Zairakai][ecosystem]**

<!-- Reference Links -->
[pipeline-main-badge]: https://gitlab.com/zairakai/php-packages/laravel-eloquent/badges/main/pipeline.svg?ignore_skipped=true&key_text=Main
[pipeline-main-link]: https://gitlab.com/zairakai/php-packages/laravel-eloquent/commits/main
[pipeline-develop-badge]: https://gitlab.com/zairakai/php-packages/laravel-eloquent/badges/develop/pipeline.svg?ignore_skipped=true&key_text=Develop
[pipeline-develop-link]: https://gitlab.com/zairakai/php-packages/laravel-eloquent/commits/develop
[coverage-badge]: https://gitlab.com/zairakai/php-packages/laravel-eloquent/badges/main/coverage.svg
[coverage-link]: https://gitlab.com/zairakai/php-packages/laravel-eloquent/-/commits/main
[gitlab-release-badge]: https://img.shields.io/gitlab/v/release/zairakai/php-packages/laravel-eloquent?logo=gitlab
[gitlab-release]: https://gitlab.com/zairakai/php-packages/laravel-eloquent/-/releases
[packagist-badge]: https://img.shields.io/packagist/v/zairakai/laravel-eloquent
[packagist]: https://packagist.org/packages/zairakai/laravel-eloquent
[downloads-badge]: https://img.shields.io/packagist/dt/zairakai/laravel-eloquent
[license-badge]: https://img.shields.io/badge/license-MIT-blue.svg
[license]: ./LICENSE
[security-badge]: https://img.shields.io/badge/security-scanned-green.svg
[security]: ./SECURITY.md
[issues-badge]: https://img.shields.io/gitlab/issues/open-raw/zairakai%2Fphp-packages%2Flaravel-eloquent?logo=gitlab&label=Issues
[issues]: https://gitlab.com/zairakai/php-packages/laravel-eloquent/-/issues
[php-badge]: https://img.shields.io/badge/php-8.4-blue?logo=php
[php]: https://www.php.net
[laravel-badge]: https://img.shields.io/badge/Laravel-12%20%7C%2013-red?logo=laravel
[laravel]: https://laravel.com
[phpstan-badge]: https://img.shields.io/badge/static%20analysis-phpstan-5B2C6F.svg?logo=php
[phpstan]: https://phpstan.org
[pint-badge]: https://img.shields.io/badge/code%20style-pint-22C55E.svg
[pint]: https://laravel.com/docs/pint
[ecosystem]: https://gitlab.com/zairakai
[contributing]: ./CONTRIBUTING.md
[docs]: https://laravel-eloquent-daeeae.gitlab.io
[docs-badge]: https://img.shields.io/badge/docs-online-blue
[stats-card]: https://gitlab.com/zairakai/gitlab-profile/-/raw/main/assets/projects/laravel-eloquent.svg
