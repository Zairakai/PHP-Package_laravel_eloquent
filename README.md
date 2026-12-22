<p align="center">
  <img src="https://gitlab.com/zairakai/php-packages/laravel-eloquent/-/raw/main/assets/banner.png" width="720" alt="Laravel Eloquent: Eloquent models with column mapping, automatic table names and safe JSON" style="display: block; width: 100%; max-width: 720px; margin: 0 auto;">
</p>

# Laravel Eloquent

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

---

## Features

- **Column mapping**: use logical names in your code, the model reads and writes the physical columns (`COLUMNS`).
- **Automatic table and primary key**: derived from the class and its folder, with explicit overrides.
- **Deprecated column tracking**: redirect a renamed column, with a log line (`COLUMNS_DELETED`).
- **Safe JSON**: `toJson()` and `toReadableArray()` follow the rules of `toArray()` and use logical names.
- **`BaseModel`, `BasePivot` and the `BaseTable` trait**: the same behavior on a new class or an existing model.
- **`eloquent:convert`**: converts existing `Model` and `Pivot` classes.
- **Opt-in short-lived query cache** and **configurable logging**.

## Documentation

The [documentation site][docs] has the guides (the requirements, the installation, the configuration and the logging, the stubs, and the usage of the models, the pivots, the columns, the table name, the JSON, the query cache and the conversion of existing models) and the reference of the classes, read from the source.

## Install

```bash
composer require zairakai/laravel-eloquent
php artisan vendor:publish --tag=laravel-eloquent-config   # optional
```

## Development

```bash
make quality        # pint + phpstan + rector + insights + markdownlint + shellcheck
make quality-fast   # pint + phpstan + markdownlint
make test           # phpunit
```

---

## Statistics

<details>
<summary>Show the statistics</summary>

<p style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 8px; max-width: 888px; margin: 0 auto;">
  <img src="https://gitlab.com/zairakai/gitlab-profile/-/raw/main/assets/projects/laravel-eloquent.svg" width="440" style="width: 100%; max-width: 440px; justify-self: center;" alt="Statistics of laravel-eloquent" />
  <img src="https://gitlab.com/zairakai/gitlab-profile/-/raw/main/assets/charts/projects/laravel-eloquent/activity.svg" width="440" style="width: 100%; max-width: 440px; justify-self: center;" alt="Activity of laravel-eloquent" />
  <img src="https://gitlab.com/zairakai/gitlab-profile/-/raw/main/assets/charts/projects/laravel-eloquent/punch-card.svg" width="440" style="width: 100%; max-width: 440px; justify-self: center;" alt="Punch card of laravel-eloquent" />
  <img src="https://gitlab.com/zairakai/gitlab-profile/-/raw/main/assets/charts/projects/laravel-eloquent/releases.svg" width="440" style="width: 100%; max-width: 440px; justify-self: center;" alt="Releases of laravel-eloquent" />
</p>

</details>

## Contributing

Contributions are welcome. Please read [CONTRIBUTING.md][contributing] for the project-specific workflow and quality standards.

---

## Getting Help

[![License][license-badge]][license]
[![Security Policy][security-badge]][security]
[![Issues][issues-badge]][issues]

**Made by [Zairakai][ecosystem]**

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
