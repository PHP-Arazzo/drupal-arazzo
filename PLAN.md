# drupal-arazzo — Implementation Plan

Ordered tasks. Each phase ends in a verifiable state. Spec: `SPEC.md`.

## Phase 0 — Scaffold

- [x] `composer.json`: name `php-arazzo/drupal-arazzo`, type `library`, PHP `^8.4`,
      deps `php-arazzo/* ^1.0@dev` (same list as laravel-arazzo) + `guzzlehttp/guzzle`,
      `suggest` → `drupal/core: ^11.1`; `minimum-stability: dev`.
      Autoload: `PHPArazzo\Drupal\` → `src/`; `Drupal\arazzo\` → `module/src/`.
- [x] `module/arazzo.info.yml`: name, type `module`, core_version_requirement `^11.1`,
      php `^8.4`, dependencies: none (zero contrib).
- [x] `.gitignore`, `LICENSE` (MIT), `README.md` stub.
- [x] Dev deps: `phpunit/phpunit`, `drupal/core` + `drupal/core-dev` (kernel tests),
      `phpstan`, `mglaman/phpstan-drupal`, `drupal/coder`.
      NOTE: `php-arazzo/*` not on Packagist — lock generated via temporary path
      repos (`../cli`…`../sources`, monorepo sibling checkouts), repos stripped
      from composer.json afterward (same pattern as laravel-arazzo).
      `drupal/core-composer-scaffold` plugin disabled in allow-plugins — it
      dumps a full Drupal root into the package otherwise.

Verify: `composer validate`, `composer install` resolves all `php-arazzo/*`.

## Phase 1 — Schema + module skeleton

- [x] `module/src/Install/Schema.php` or update hooks creating the six tables:
      `arazzo_execution_state`, `arazzo_executions`, `arazzo_events`,
      `arazzo_pending_correlations`, `arazzo_delayed_jobs`, `arazzo_locks`.
      → implemented as `hook_schema()` in `arazzo.module`.
- [x] Config entity type `arazzo_definition` (`config/schema`, entity annotation,
      `DocumentIdentity`, `ContentHash`, `RawDocument` fields).
      → `Drupal\arazzo\Entity\ArazzoDefinition` + `arazzo.schema.yml`.
- [x] `arazzo.services.yml` — service definitions (filled in Phase 3).
- [x] `arazzo.routing.yml` placeholder (empty until V2 endpoints).
- [x] `hook_install`/`hook_uninstall`: create/drop tables, delete config entities.
      → `hook_schema()` covers create/drop automatically; no custom hooks needed.

Verify: `drush en arazzo` on a D11.1 test site → tables + config entity type exist;
`drush pmu arazzo` clean.

## Phase 2 — Library adapters (unit-testable)

Each adapter behind a small internal wrapper contract so tests need no Drupal
bootstrap. Namespace `PHPArazzo\Drupal\`.

- [x] `Persistence/DrupalDefinitionStore.php` — implements
      `Alama\Arazzo\Runner\DefinitionStoreInterface`; reads/writes
      `arazzo_definition` config entities; deterministic `def_<sha256>` IDs
      give dedupe without a field-queryable index (config entities are not
      field-queryable).
- [x] `Persistence/DrupalExecutionStore.php` — implements
      `Alama\Arazzo\Runner\ExecutionStoreInterface` (state + registry +
      correlations, mirroring Laravel's composite).
- [x] `Persistence/DrupalStateStore.php` — implements
      `Alama\Arazzo\Runtime\State\Interfaces\StateStoreInterface`;
      TTL via `expires_at`, expired rows read as absent.
- [x] `Persistence/DrupalPendingCorrelationRegistry.php` — implements
      `Alama\Arazzo\Contracts\Interfaces\PendingCorrelationRegistryInterface`.
- [x] `Queue/DrupalQueueDriver.php` — implements `QueueDriverInterface`;
      `delaySeconds > 0` → `arazzo_delayed_jobs` row; `0` → Drupal queue.
- [x] `Queue/DelayedJobPromoter.php` — cron logic: due rows → queue, delete
      (push-then-delete = at-least-once).
- [x] `Lock/DrupalLockManager.php` — implements `LockStrategyInterface` +
      `LockManagerInterface`; lease via UPDATE-expired-then-INSERT-OR-IGNORE,
      owner token, `acquire` blocks 5s like Laravel adapter.
- [x] `Queue/GarbageCollector.php` — GC expired state, stale locks,
      expired correlations.
- [x] `Persistence/DrupalEventLedger.php` — append-only `arazzo_events` writer.
- [x] `Support/Database/ArazzoDatabase` + `DrupalDatabase`,
      `Support/Queue/ArazzoQueue` + `DrupalQueue`,
      `Support/Clock/DrupalClock` (PSR-20 over `datetime.time`) —
      the injectable seams; adapters depend only on these + PSR interfaces.

Verify: `vendor/bin/phpunit` — 25 tests green; `vendor/bin/phpstan analyse`
level 8 clean.

## Phase 3 — Wiring

- [x] `module/src/` service glue: `ArazzoWiring` (static factories) +
      `arazzo.services.yml` — Drupal doesn't have providers; `ArazzoWiring`
      builds `Alama\Arazzo\ArazzoFactory` with `TransportContext`
      (Guzzle PSR-18 + PSR-17 factories via `GuzzleHttp\Psr7\HttpFactory`).
- [x] Bindings: `DefinitionStoreInterface`, `ExecutionStoreInterface`,
      `StateStoreInterface`, `QueueDriverInterface`, `LockStrategyInterface`,
      `LockManagerInterface`, PSR-14 `EventDispatcherInterface` →
      `event_dispatcher` service, PSR-17/18 → Guzzle. All contract interfaces
      get aliases so consumers inject ports, not implementations.
- [x] `arazzo.runner` service → `AsyncRunner` via `with*` fluent setters.
- [x] `hook_cron` → promote due delayed jobs → process `arazzo_async` queue
      (`ArazzoQueueWorker`) → GC expired state/locks/correlations.
      `state_ttl` config-aware in store factories.

Verify: kernel test — container resolves all ports; `AsyncRunner` round-trip
persists state across "requests" (simulate by reloading container).

## Phase 4 — Drush CLI

- [x] `module/src/Commands/` — Drush 13 native Symfony commands
      (`#[AsCommand]` + `AutowireTrait`, auto-discovered from
      `src/Commands/`; `drush/drush:^13` added to require-dev).
- [x] Commands delegate to the upstream core Symfony command classes
      (`Alama\Arazzo\Cli\Console\Command\*`) via `ArrayInput` — NOT
      `CliRunner` (upstream `run` uses sync `Runner`/`RunExecutor`;
      `CliRunner` is `@internal` and can't be wired externally). See
      SPEC.md correction.
- [x] Input parity: all core flags redeclared in `configure()` and
      forwarded (`--workflow`, `--input`, `--format`, rate-limit set,
      validate severity/config rules, etc.).
- [x] `Alama\Arazzo\ArazzoFactory` + `AsyncRunnerInterface` service
      aliases added for `AutowireTrait` FQCN resolution.

Verify: smoke-tested all 5 commands against upstream fixtures with a real
`ArazzoFactory` — list/explain/render/validate pass; `arazzo:run` executed
a live HTTP workflow end-to-end (local PHP server + OpenAPI fixture),
exit 0. Full `drush` invocation deferred to kernel tests (Phase 5).

## Phase 5 — Hardening

- [x] PHPStan level 8 + `mglaman/phpstan-drupal` across `src/`, `module/src/`,
      `tests/` — clean, no baseline needed.
- [x] `drupal/coder` standard via `phpcs.xml.dist` (`Drupal` ruleset on
      `src/` + `module/src/`); all docblocks normalized, phpcbf applied.
- [x] Integration tests (`tests/Integration/`): real sqlite
      `Drupal\Core\Database\Connection` + `hook_schema()` tables — covers
      DrupalDatabase CRUD/operators, state TTL + GC, lock acquire/steal/
      release/timeout, execution lifecycle, correlation registry consume,
      delayed-job promote, event ledger. Caught 2 real SQL bugs
      (`condition()` arg order, `fields(['*'])`/`fetchAll()` fetch mode).
      Full Drupal kernel tests (module install, container wiring, `drush`
      smoke) still need a site fixture — deferred, documented in README.
- [x] README: install (path repos), config keys, Drush usage, port-mapping
      table, dev commands.
- [x] `UPGRADING.md` stub with schema-change policy.

## Phase 6 — Follow-ups (tracked, not in V1)

- [ ] Artisan command parity in `laravel-arazzo` (`arazzo:run` etc.) — separate
      repo task.
- [ ] Webhook resume endpoint + `PendingCorrelationRegistry` consumer route.
- [ ] Visual builder / AI generation ports.
- [ ] Optional Redis state-store swap behind `StateStoreInterface`.

## Open implementation notes

- `StateStoreInterface` and `WorkflowStateRepositoryInterface` are marked
  `@internal` in core — usable (Laravel bridge does) but not advertised API;
  isolate usage so upstream changes are a one-file fix.
- `LockManagerInterface extends LockStrategyInterface` — one adapter class
  implements both; bind both service IDs to it.
- `CliRunner` constructor needs `protocolExecutors` array — resolve executors
  from the same plugin discovery the factory uses (or reuse
  `ArazzoFactory`'s bindings via a small accessor; verify at implementation).
- Drush command class style depends on Drush major version shipped by target
  sites — pin expectation in README (`drush ^13`).
