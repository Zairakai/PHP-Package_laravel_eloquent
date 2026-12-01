---
title: Getting started
description: The requirements, the installation, the configuration, the logging and the stubs of the package.
sidebar:
  order: 1
---

## Requirements

PHP 8.4 or higher and Laravel 12 or 13 (`illuminate/database` and `illuminate/support`).

## Install

```bash
composer require zairakai/laravel-eloquent
php artisan vendor:publish --tag=laravel-eloquent-config   # optional
```

## Configuration and logging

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

## Stubs

```bash
php artisan vendor:publish --tag=laravel-eloquent-stubs
```

The stubs are published in the `stubs` folder of the application, where Laravel reads them before its own:

- `model.stub` is used by `make:model` and extends `BaseModel`;
- `model.pivot.stub` is used by `make:model --pivot` and extends `BasePivot`;
- `model.morph-pivot.stub` is used by `make:model --morph-pivot` and extends `BaseMorphPivot`;
