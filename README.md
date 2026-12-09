# drupal-arazzo

Drupal 11 port/adapter layer for the [php-arazzo](https://github.com/PHP-Arazzo/php-arazzo)
Arazzo workflow engine — the Drupal counterpart of `laravel-arazzo`.

Provides durable `AsyncRunner` execution: persistence, queueing, lease locks,
and cron workers, plus a Drush CLI surface mirroring the upstream `arazzo`
CLI. See [SPEC.md](SPEC.md) for the full design and [PLAN.md](PLAN.md) for
delivery phases.

## Requirements

- PHP `^8.4`
- Drupal `^11.1`
- `php-arazzo/*` packages `^1.0@dev` (see Installation)

## Package layout

| Path | Purpose |
|---|---|
| `src/` | Composer library `PHPArazzo\Drupal\` — port adapters, persistence, queue, locks, support seams |
| `module/` | Drupal module `arazzo` — schema, config entity, services wiring, cron, Drush commands |

## Installation

The `php-arazzo/*` packages are not on Packagist. Install via path
repositories pointing at sibling monorepo checkouts (or VCS mirrors):

```json
{
  "repositories": [
    { "type": "path", "url": "../contracts", "options": { "symlink": true } },
    { "type": "path", "url": "../core", "options": { "symlink": true } },
    { "type": "path", "url": "../document", "options": { "symlink": true } },
    { "type": "path", "url": "../engine", "options": { "symlink": true } },
    { "type": "path", "url": "../expression", "options": { "symlink": true } },
    { "type": "path", "url": "../protocol-http", "options": { "symlink": true } },
    { "type": "path", "url": "../protocol-rpc", "options": { "symlink": true } },
    { "type": "path", "url": "../protocol-soap", "options": { "symlink": true } },
    { "type": "path", "url": "../runner", "options": { "symlink": true } },
    { "type": "path", "url": "../sources", "options": { "symlink": true } },
    { "type": "path", "url": "../cli", "options": { "symlink": true } }
  ],
  "require": {
    "php-arazzo/drupal-arazzo": "dev-main"
  }
}
```

Then `composer update`, enable the module (`drush en arazzo`), and run
`drush cr` once so `hook_install`/`hook_schema` create the tables.

> Note: `composer.json` ships without `repositories` (committed lockfile
> references path dists). `composer install` works as-is on machines with
> the sibling checkouts; `composer update` requires re-adding the path
> repositories above.

## Configuration

`arazzo.settings` (defaults in `module/config/install/arazzo.settings.yml`):

| Key | Default | Purpose |
|---|---|---|
| `state_ttl` | `86400` | TTL in seconds for hot execution state rows |
| `delayed_job_batch_size` | `100` | Max delayed jobs promoted per cron run |
| `cron_batch_size` | `25` | Max queue items processed per cron run |

## Drush commands

All five upstream CLI commands are mirrored (delegation to the upstream
Symfony command classes — full flag parity):

```bash
drush arazzo:run <file> --workflow=<id> [--input=<json>] [--step=<id>]
drush arazzo:validate <file> [--strict] [--conformance] [--config=<file>]
drush arazzo:list-workflows <file>
drush arazzo:explain <file> --workflow=<id>
drush arazzo:render <file> --format=markdown|mermaid [--output=<file>]
```

`arazzo:run` executes in-process via the sync `Runner`, matching upstream
`arazzo run` semantics. Durable background execution is handled by the
`arazzo_async` queue + cron workers.

## Architecture: port mapping

| php-arazzo port | Drupal adapter | Storage |
|---|---|---|
| `Runner\DefinitionStoreInterface` | `DrupalDefinitionStore` | `arazzo_definition` config entity |
| `Runner\ExecutionStoreInterface` | `DrupalExecutionStore` | `arazzo_execution_state`, `arazzo_executions`, `arazzo_pending_correlations` tables |
| `Runtime\State\Interfaces\StateStoreInterface` | `DrupalStateStore` | `arazzo_execution_state` (TTL + GC) |
| `Contracts\Interfaces\QueueDriverInterface` | `DrupalQueueDriver` | Drupal Queue API + `arazzo_delayed_jobs` |
| `Contracts\Interfaces\LockManagerInterface` / `LockStrategyInterface` | `DrupalLockManager` | `arazzo_locks` lease table |
| `Contracts\Interfaces\PendingCorrelationRegistryInterface` | `DrupalPendingCorrelationRegistry` | `arazzo_pending_correlations` |
| PSR-14 `EventDispatcherInterface` | Drupal `event_dispatcher` service | — |
| PSR-17/18 HTTP | Guzzle (`GuzzleHttp\Client` + `Psr7\HttpFactory`) | — |

Wiring lives in `module/arazzo.services.yml` +
`module/src/Arazzo/ArazzoWiring.php` (static factories mirroring
`Arazzo::make()` with injectable transport). Cron workers:
`DelayedJobPromoter` → `ArazzoQueueWorker` → `GarbageCollector`
(`hook_cron` in `module/arazzo.module`).

## Development

```bash
composer install
vendor/bin/phpunit          # unit tests (in-memory fakes)
vendor/bin/phpstan analyse  # level 8 + phpstan-drupal
vendor/bin/phpcs            # Drupal coding standard (phpcs.xml.dist)
```

Kernel tests (module install, cron, container wiring) require a Drupal
test site and are tracked in [PLAN.md](PLAN.md) Phase 5.

## License

GPL-2.0-or-later — see [LICENSE](LICENSE).
