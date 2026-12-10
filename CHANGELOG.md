# CHANGELOG

## v7.0.0

### New Requirements

- PHP 8.4+

### New features

- Added `AutowireConnection` attribute to autowire a specific connection by identifier, and aliased `ICanBoogie\ActiveRecord\Connection` to the default connection (`Config::DEFAULT_CONNECTION_ID`) when configured.
- Added `AutowireModel` to replace `Record`.
- Added `ActiveRecordServerTimingProvider`, registered by the package through its `app` config fragment, which adds the `db` metric to the `Server-Timing` header when the feature is enabled by `icanboogie/icanboogie`.
- Added the `ICanBoogie\ActiveRecord\ConnectionIterator` service, an alias of `ConnectionProvider`.
- Added the `ICanBoogie\ActiveRecord\ModelInstaller` service.
- `db:install` installs the models with `ModelInstaller`, after their parent and the
  tables referenced by their foreign keys. The rows follow the install order, and the models that
  depend on a model that failed are reported as "Skipped".
- Added the console command `db:reset`, which drops all tables on the configured connections (respecting
  each connection's `table_name_prefix`), including leftover tables with foreign keys, then installs the models
  again. It asks for confirmation, `--force` (`-f`) skips it, and without it a non-interactive run is refused.
- Added the console command `db:schema`, which prints the SQL that creates the tables of the models,
  or of one record class, without executing it.

### Backward Incompatible Changes

- Following `icanboogie/activerecord` v7.0, the `ICanBoogie\ActiveRecord\ModelCollection` service
  is renamed as `ICanBoogie\ActiveRecord\ModelRegistry`, and the `ConnectionProvider` service is a
  `ConnectionRegistry` instead of a `ConnectionCollection`. Better depend on the `ModelProvider` and
  `ConnectionProvider` interfaces.
- `InstallCommand` takes a `ModelInstaller` instead of a `ModelProvider` and a `ModelIterator`.
- Removed `Hooks::on_app_boot()` and the `BootEvent` listener in `config/event.php`; the static model provider is now set by `ICanBoogie\Binding\ActiveRecord\Boot::boot()`, registered through the `autoboot` key of `composer.json`. Requires `icanboogie/autoconfig` ^7.0 with `autoboot` support.
- Removed `ICanBoogie\Binding\ActiveRecord\ConfigBuilder`; fragments now receive `ICanBoogie\ActiveRecord\ConfigBuilder`, which implements `ICanBoogie\Config\Builder`.
- Renamed `activerecord:` commands as `db:`.

### Deprecated Features

- `Record` is deprecated; use `AutowireModel` instead.

### Other Changes

- The license is now BSD-3-Clause, as for the other ICanBoogie packages.

## v6.0.0

### New Requirements

- PHP 8.2+

### New features

- Added a `ConfigBuilder`, to follow ICanBoogie/Config changes. Use ActiveRecord's `ConfigBuilder`.
- Added the console commands `activerecord:connections` and `activerecord:records` (alias `activerecords`).
- Configures `StaticModelResolver`.

### Backward Incompatible Changes

- Removed `Application` prototypes: `get_connections`, `get_models`, and `get_db`.
- Config synthesizers have been removed in favor of config builders.
- Models must define their ActiveRecord class, and it must extend `ActiveRecord`.

### Deprecated Features

None

### Other Changes

- `Config`, `ConnectionProvider`, and `ModelProvider` are now created by the dependency-injection container.
