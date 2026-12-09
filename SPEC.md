# drupal-arazzo — Specification

Drupal bridge for the PHPArazzo core packages (`php-arazzo/arazzo-*`).
Second framework port alongside `php-arazzo/laravel-arazzo`: the core stays
framework-agnostic; each bridge implements the contract ports with
framework-native adapters.

## Vision

Make Drupal and Laravel first-class integration ports for the main PHPArazzo
packages. `drupal-arazzo` gives Drupal sites durable, queue-driven Arazzo
workflow execution (`AsyncRunner`) plus a Drush CLI surface, with zero contrib
module dependencies.

## Package shape

Single git repo, two Composer autoload roots:

| Half | Namespace | Role |
|---|---|---|
| Library (`src/`) | `PHPArazzo\Drupal\` | All port adapters, stores, drivers. Framework-glue free where possible; depends on `drupal/core` only through injected services. |
| Module (`module/`) | `Drupal\arazzo\` | Drupal module `arazzo`: `.info.yml`, `arazzo.services.yml`, `hook_schema`/update hooks, `hook_cron`, Drush commands, config schema, install/uninstall. |

Composer package `php-arazzo/drupal-arazzo`, `type: library`. The module is
installed into `web/modules/custom/arazzo/` (or via a `drupal-module` installer
path). Module `arazzo.services.yml` wires library classes into the Drupal
container.

## Platform constraints

- PHP `^8.4` (hard requirement of `php-arazzo/*` core packages).
- Drupal `^11.1` (first D11 minor with PHP 8.4 support).
- `drupal/core` is a `require` of the module, `suggest` of the library — the
  library must not hard-require Drupal for its unit tests.
- Core deps: `php-arazzo/arazzo-*` `^1.0@dev`, `minimum-stability: dev`,
  resolved from Packagist (path repo only for local dev).
- Zero contrib dependencies. Everything below is custom tables + core APIs.

## Port inventory (V1)

Interfaces live in `php-arazzo` core; signatures verified against
`PHP-Arazzo/php-arazzo` monorepo (`packages/contracts`, `packages/runner`,
`packages/engine`).

| Port | Namespace | Drupal adapter | Storage |
|---|---|---|---|
| `DefinitionStoreInterface` | `Alama\Arazzo\Runner` | `DrupalDefinitionStore` | Config entity `arazzo_definition` (versioned, exportable documents) |
| `ExecutionStoreInterface` | `Alama\Arazzo\Runner` | `DrupalExecutionStore` | Custom tables (below) |
| `StateStoreInterface` | `Alama\Arazzo\Runtime\State\Interfaces` (`@internal` seam) | `DrupalStateStore` | `arazzo_execution_state` table, `expires_at` TTL |
| `QueueDriverInterface` | `Alama\Arazzo\Contracts\Interfaces` | `DrupalQueueDriver` | `arazzo_delayed_jobs` table + Drupal core queue + `hook_cron` |
| `LockStrategyInterface` / `LockManagerInterface` | `Alama\Arazzo\Contracts\Interfaces` | `DrupalLockManager` | `arazzo_locks` table, lease semantics |
| `Psr\EventDispatcher\EventDispatcherInterface` | PSR-14 | Direct binding | Drupal `event_dispatcher` service (Symfony, PSR-14) |
| PSR-17/18 HTTP | `php-http` | Guzzle bindings | `GuzzleHttp\Client` + `GuzzleHttp\Psr7\HttpFactory` (Guzzle ships in Drupal core) |

### Deferred ports

- `PendingCorrelationRegistryInterface` — separate port; `ExecutionStoreInterface`
  already covers correlation persistence for `AsyncRunner`. Needed only for
  webhook-resume flows → V2 with HTTP endpoints.
- `TracerInterface`, PSR-3 logger, `ClockInterface` — observability context is
  optional in `ArazzoFactory`; core `SystemClock` default suffices. Drupal
  loggerchannel binding is a cheap V1.1 add.
- Protocol executor bindings — protocol plugins auto-discovered via
  `#[AsProtocolPlugin]` composer metadata; no manual binding needed.

## Storage schema

All custom tables prefixed `arazzo_`, InnoDB, `hook_update_N` migrations.

- `arazzo_execution_state` — `execution_id` (PK), `state` (longblob JSON),
  `expires_at` (int), `updated_at`. Hot state with TTL; GC via cron.
- `arazzo_executions` — registry: `execution_id` (PK), `definition_id`,
  `workflow_id`, `status` (enum string), `created_at`, `completed_at`.
- `arazzo_events` — append-only event ledger per execution: `id` auto-inc,
  `execution_id` (index), `event_type`, `payload` (longblob JSON), `created_at`.
- `arazzo_pending_correlations` — `correlation_id` (PK), `execution_id`,
  `step_id`, `channel_path`, `expires_at` nullable, `consumed_at` nullable.
- `arazzo_delayed_jobs` — `id` auto-inc, `queue_name`, `payload` (serialized
  job), `run_at` (int), `attempts`, `created_at`. Cron promotes due rows into
  the Drupal queue.
- `arazzo_locks` — `name` (PK), `owner_token` (varchar 64), `expires_at` (int).
  Acquire = insert-or-replace-if-expired; release = delete where name+token.

Config entities: `arazzo_definition` (fields: `document_identity`,
`content_hash`, `raw_document` longtext). Definitions are config entities —
versioned, exportable, matches "document registry" semantics.

## Wiring

`arazzo.services.yml` registers:

- `arazzo.factory` → `Alama\Arazzo\ArazzoFactory` built with
  `TransportContext` = Guzzle PSR-18 client + PSR-17 factories; protocol
  extensions auto-discovered. Explicit factory (not `Arazzo::make()`) so sites
  can decorate/override per-service.
- Port bindings: `DefinitionStoreInterface`, `ExecutionStoreInterface`,
  `StateStoreInterface`, `QueueDriverInterface`, `LockStrategyInterface`,
  `LockManagerInterface`, PSR-14 `EventDispatcherInterface`, PSR-17/18.
- `arazzo.runner` → configured `AsyncRunner` (`withStore`, `withDefinitions`,
  `withQueueDriver`, `withLockManager`, `withEventDispatcher`).

## Cron

`hook_cron` in module:

1. Promote due `arazzo_delayed_jobs` rows → Drupal queue (`queue` service,
   `arazzo_async` queue), delete promoted rows.
2. `arazzo_async` queue worker claims items → `AsyncRunner::handleStep` /
   correlation resume.
3. GC expired `arazzo_execution_state` rows and stale `arazzo_locks`.

## CLI port (shared pattern)

Core CLI (`php-arazzo/arazzo-cli`) command classes
(`Alama\Arazzo\Cli\Console\Command\*`) are plain Symfony Console commands
whose only framework coupling is constructor-injected `?ArazzoFactory` —
they are directly reusable. `DocumentLoader`, `RunExecutor`,
`ValidateConfigLoader`, `DependencyGraph`, and the renderers are likewise
framework-agnostic.

Correction to earlier draft: upstream `arazzo run` does NOT use
`CliRunner` — it delegates to `RunExecutor`, which drives the synchronous
`Runner` (`ArazzoFactory::runner()`). `CliRunner` is `@internal` and only
exercised by upstream parity tests; it also cannot be wired externally
because protocol executors are only reachable through `ArazzoFactory`'s
private `bindings()`.

Pattern for every bridge: thin native commands that redeclare the core
command's arguments/options in `configure()`, then delegate by running the
core command instance with an `ArrayInput` built from the parsed input and
the pass-through Symfony output. Full flag/behavior parity, ~60 lines per
command.

### Drush commands (Drupal V1)

Mirror all five core CLI commands:

| Drush command | Core equivalent |
|---|---|
| `drush arazzo:run <file> --workflow=<id> [--input=<json>]` | `arazzo run` |
| `drush arazzo:validate <file>` | `arazzo validate` |
| `drush arazzo:list-workflows <file>` | `arazzo list-workflows` |
| `drush arazzo:explain <file> --workflow=<id>` | `arazzo explain` |
| `drush arazzo:render <file> --workflow=<id> --format=markdown|mermaid` | `arazzo render` |

`arazzo:run` executes in-process via the same `RunExecutor`/sync `Runner`
path as upstream `arazzo run` — identical semantics including rate-limit
and `--step`/`--no-deps`/`--parallel` flags. Durable dispatch already
exists via the queue driver for long-running flows.

### Laravel follow-up (out of scope here)

Same pattern for `laravel-arazzo`: artisan commands `arazzo:run`,
`arazzo:validate`, `arazzo:list-workflows`, `arazzo:explain`, `arazzo:render`
wrapping `CliRunner`. Tracked as separate work on that repo.

## Testing

- Library adapters depend on small injected wrappers around Drupal services
  (database, queue, lock, key-value) behind minimal internal contracts → fast
  PHPUnit unit tests, no Drupal bootstrap.
- Module side: small kernel-test suite (`drupal/core-dev`) covering service
  wiring, install/uninstall hooks, cron promotion, Drush command smoke tests.
- Fixtures reuse `arazzo-conformance` test documents where applicable.

## Non-goals (V1)

- HTTP endpoints (`/arazzo/*` routes, webhook resume controller) — V2.
- Visual workflow builder UI, AI generation (`AiClientInterface`/OpenAI) — V2.
- SOAP/RPC-specific Drupal adapters — protocol plugins auto-discovered; only
  rebind if a protocol needs Drupal-specific transport.
- Redis hot-state swap, AdvancedQueue integration — ports allow later swap.
- drupal.org packaging/namespace review — internal org distribution first.

## Decision log

| # | Decision | Outcome |
|---|---|---|
| Q1 | Packaging | Library `PHPArazzo\Drupal\` + thin module `Drupal\arazzo\`; single repo |
| Q2 | Scope | Durable AsyncRunner ports + Drush CLI; endpoints/UI/AI deferred |
| Q3/Q17 | Platform | PHP `^8.4`, Drupal `^11.1` (core monorepo requires 8.4) |
| Q4 | Deps | `php-arazzo/* ^1.0@dev` Packagist, `minimum-stability: dev` |
| Q5 | Storage | Definitions = config entities; executions/events/correlations = custom tables |
| Q6 | Symfony | `drupal/core` provided by module; `symfony/*` contracts only where needed |
| Q7 | Naming | Module `arazzo` (`Drupal\arazzo\`); package `php-arazzo/drupal-arazzo` |
| Q8 | Delayed jobs | `arazzo_delayed_jobs` table + `hook_cron` promotion (no contrib) |
| Q9 | Locks | `arazzo_locks` lease table, `expires_at` + owner token |
| Q10/Q18 | Hot state | `arazzo_execution_state` table w/ `expires_at` + cron GC (no cache bin) |
| Q11 | Testing | Injectable wrappers → unit tests; kernel smoke tests for wiring |
| Q12/Q20 | Repo | Standalone git repo, two Composer autoload roots |
| Q13 | HTTP client | Guzzle PSR-17/18 bindings, same as Laravel |
| Q14 | Events | PSR-14 port bound directly to Drupal `event_dispatcher` |
| Q15/Q22 | CLI | Drush commands IN V1 (mirrors core CLI); artisan parity deferred to laravel-arazzo |
| Q16 | Wiring | Explicit `ArazzoFactory` service in `arazzo.services.yml` |
| Q19 | Async run | `arazzo:run` in-process via `CliRunner` |
