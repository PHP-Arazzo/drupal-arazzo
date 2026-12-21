# PHP-Arazzo Multi-Framework Ecosystem, Milestone Parity & Docs Alignment Design

**Date:** 2026-12-21
**Status:** Approved for planning
**Scope:** `PHP-Arazzo/laravel-arazzo`, `PHP-Arazzo/drupal-arazzo`, `PHP-Arazzo/symfony-arazzo`, `PHP-Arazzo/magento2-arazzo`, `PHP-Arazzo/php-arazzo.github.io` (`php-arazzo-docs`), and `PHP-Arazzo/.github` — aligned to `PHP-Arazzo/php-arazzo` core milestones.

---

## 1. Purpose & Architectural Approach

The PHP-Arazzo ecosystem keeps the workflow engine framework-agnostic inside the `PHP-Arazzo/php-arazzo` monorepo (`php-arazzo/arazzo-*`) while providing first-class framework integrations for **Laravel**, **Drupal**, **Symfony**, and **Magento 2**.

Today, `laravel-arazzo` and `drupal-arazzo` contain working V1 implementations with mismatched versions (`2.0.0-alpha.1` and `0.1.0-alpha.1`) and zero GitHub issues, while `symfony-arazzo` and `magento2-arazzo` are empty repositories and `php-arazzo.github.io` only documents `laravel-arazzo` (with stale `alama/laravel-arazzo` and `Alama\Arazzo\Laravel\` references).

### Chosen Approach: Hub-and-Spoke Parity Contract + Independent Idiomatic Bridges

- **Four standalone Composer packages** (`php-arazzo/{laravel,drupal,symfony,magento2}-arazzo`) with idiomatic packaging for each framework and zero cross-bridge runtime dependencies.
- **One canonical Bridge Parity & Milestone Matrix** published in `php-arazzo.github.io` under `Integrations`, acting as the shared contract governing ports, config keys, CLI parity, and milestone status.
- **Lockstep `1.0.0` release milestones** (`1.0.0-alpha`, `1.0.0-beta`, `1.0.0`) mirrored across all four bridge repositories and `php-arazzo.github.io`, with every parity issue cross-linked directly to its governing `PHP-Arazzo/php-arazzo` issue.

### Explicit Non-Goals

- No shared `php-arazzo/bridge-kit` abstract base library (avoids leaky abstractions across Eloquent, Drupal DB/ConfigEntity, Doctrine DBAL, and Magento `ResourceConnection`/`db_schema.xml`).
- No consolidation of bridges into the `php-arazzo` core monorepo (avoids incompatible framework dependency lockfiles).
- No adapter implementation code in the initial `symfony-arazzo` and `magento2-arazzo` skeletons (scaffolds + specs + green CI first so issues can reference real repository structure).
- Visual workflow builder UI (`/arazzo-builder`) and AI workflow generator (`/generate`) remain Laravel-only (or a future optional package) and are excluded from the four-bridge parity contract.
- The December 9, 2026 draft proposal for a 13-table normalized Arazzo AST schema (`laravel-arazzo/docs/superpowers/specs/2026-12-09-storage-architecture-redesign.md`) is superseded by immutable versioned document storage per `PHP-Arazzo/php-arazzo#656`.

---

## 2. Ecosystem Milestone Map & Feature Parity Contract

### 2.1 Lockstep Milestones

| Milestone | Governing Core Milestone (`PHP-Arazzo/php-arazzo`) | Required Bridge Capabilities (All 4 Bridges) |
|---|---|---|
| **`1.0.0-alpha`** | M#2 (*CLI & Runner*), M#3 (*Document & Validation*), M#4 (*Protocols & Sources*), M#5 (*Core Release Readiness*) | Standalone package wiring (`ArazzoFactory`, explicit container port bindings, auto-discovered protocol plugins); V1 durable `AsyncRunner` ports (`DefinitionStoreInterface`, `ExecutionStoreInterface`, `StateStoreInterface`, `QueueDriverInterface`, `LockManagerInterface`/`LockStrategyInterface`, `PendingCorrelationRegistryInterface`, PSR-14/17/18/20/3); native CLI parity for all 5 core commands (`run`, `validate`, `list-workflows`, `explain`, `render`); unit + SQLite integration tests; PHPStan level 8 + green CI. |
| **`1.0.0-beta`** | M#6 (*1.0.0-beta: Framework & PaaS Readiness*, `#642`–`#700`) | Webhook resume HTTP endpoint + framework-native auth (`#654`); ACID execution transitions + optimistic concurrency `stateVersion`/CAS + configurable lock TTL (`#652`); compact `ExecuteStepJob` + initial state persistence in `AsyncRunner::start()` (`#653`); `ExecutionStoreCorrelationBridge` + `findExpiredCorrelations()` sweeper (`#654`); `AsyncRunner::cancel()`, `ExecutionStatus::Cancelled/TimedOut`, tenant/opaque metadata propagation (`#655`); immutable versioned `DefinitionStoreInterface` (`#656`); pluggable distributed `RateLimiterInterface` + `Sources::withCache(CacheInterface)` (`#657`, `#697`); `ExecutionHistory`, `ExecutionSnapshot`, `MetricsRecorderInterface` (`#658`); `x-handler` / `StepHandlerResolverInterface` (`#650`); `SecretRedactor` wiring (`#666`, `#667`); DI-configurable `PluginDiscovery` (`#696`); ergonomic HTTP test hooks (`#651`). |
| **`1.0.0`** | Core `1.0.0` GA | Pin stable `php-arazzo/arazzo-*: ^1.0` (drop `@dev` and `minimum-stability: dev`); semantic versioning & BC policy in `UPGRADING.md`; framework integration/E2E matrix in CI; security hardening audit; Docusaurus `1.0.0` snapshot with verified quickstarts. |

### 2.2 Package, Namespace & Platform Matrix

| Repository | Composer Package | Type | Root Namespace(s) | Platform Target | Version Alignment |
|---|---|---|---|---|---|
| `PHP-Arazzo/laravel-arazzo` | `php-arazzo/laravel-arazzo` | `library` | `PHPArazzo\Laravel\` | PHP `^8.4`, Laravel `^11.0 \|\| ^12.0 \|\| ^13.0` | `2.0.0-alpha.1` → `1.0.0-alpha.1` |
| `PHP-Arazzo/drupal-arazzo` | `php-arazzo/drupal-arazzo` | `library` | `PHPArazzo\Drupal\` + `Drupal\arazzo\` | PHP `^8.4`, Drupal `^11.1`, Drush `^13` | `0.1.0-alpha.1` → `1.0.0-alpha.1` |
| `PHP-Arazzo/symfony-arazzo` | `php-arazzo/symfony-arazzo` | `symfony-bundle` | `PHPArazzo\Symfony\` | PHP `^8.4`, Symfony `^6.4 \|\| ^7.0 \|\| ^8.0` | New skeleton → `1.0.0-alpha.1` target |
| `PHP-Arazzo/magento2-arazzo` | `php-arazzo/magento2-arazzo` | `magento2-module` | `PHPArazzo\Magento2\` (Module `PHPArazzo_Arazzo`) | PHP `^8.4`, Magento `2.4.8+` | New skeleton → `1.0.0-alpha.1` target |

### 2.3 Standard Configuration Keys (All 4 Bridges)

Each bridge stores configuration in its native format (Laravel `config/arazzo.php`, Drupal `arazzo.settings.yml`, Symfony `config/packages/php_arazzo.yaml`, Magento `etc/config.xml` + `etc/adminhtml/system.xml`) using consistent logical keys:

| Logical Key | Env Var Convention | Default | Purpose |
|---|---|---|---|
| `strict_schema_validation` | `ARAZZO_STRICT_SCHEMA_VALIDATION` | `true` | Validate outbound requests & inbound responses against OpenAPI schemas |
| `idempotency.enabled` | `ARAZZO_IDEMPOTENCY_ENABLED` | `false` | Inject SHA-256 idempotency header on outgoing HTTP requests |
| `idempotency.header` | `ARAZZO_IDEMPOTENCY_HEADER` | `Idempotency-Key` | HTTP header name for idempotency keys |
| `retry_ceiling` | `ARAZZO_RETRY_CEILING` | `10` | Hard upper bound on step `retryLimit` |
| `state_ttl` | `ARAZZO_STATE_TTL` | `86400` | Hot execution state TTL in seconds |
| `webhook_prefix` | `ARAZZO_WEBHOOK_PREFIX` | `api/arazzo` | Route prefix for webhook resume endpoint (`1.0.0-beta`) |
| `definitions_table` | — | `arazzo_definitions` | Definitions storage table (or Drupal config entity `arazzo_definition`) |
| `executions_table` | — | `arazzo_executions` | Execution lifecycle registry table |
| `events_table` | — | `arazzo_events` | Append-only event/history ledger table |
| `pending_correlations_table` | — | `arazzo_pending_correlations` | Suspended AsyncAPI/webhook correlation table |

### 2.4 Framework-Native Port Mapping

| Core Port / Capability | Laravel | Drupal | Symfony | Magento 2 |
|---|---|---|---|---|
| **DI Container Wiring** | `LaravelArazzoServiceProvider` | `arazzo.services.yml` + `ArazzoWiring` | `PHPArazzoBundle` (`AbstractBundle`) + `config/services.php` | `etc/di.xml` |
| **Definitions & Lifecycle DB** | Eloquent / Query Builder + Laravel migrations | Config entity `arazzo_definition` + `hook_schema()` tables | Doctrine DBAL + Doctrine Migrations | `etc/db_schema.xml` + `ResourceConnection` behind `Support\Database` seam |
| **Hot State (`StateStoreInterface`)** | Redis (`laravel:arazzo:state:`) | `arazzo_execution_state` table + cron GC | `symfony/cache` (`symfony:arazzo:state:`) | `CacheInterface` / DB fallback (`magento:arazzo:state:`) |
| **Locks (`LockManagerInterface`)** | Redis lock (`LaravelRedisLockManager`) | `arazzo_locks` lease table | `symfony/lock` `LockFactory` | `Magento\Framework\Lock\LockManagerInterface` / lease seam |
| **Queue (`QueueDriverInterface`)** | Laravel Queue (`ExecuteStepJob`) | `arazzo_delayed_jobs` + Drupal core queue + `hook_cron` | `symfony/messenger` (`MessageBusInterface` + `DelayStamp`) | Magento Message Queue (`queue_*.xml`) + `crontab.xml` delayed-job promoter |
| **Events / HTTP / Clock / Log** | Illuminate PSR-14, Guzzle, Carbon/PSR-20, Log | `event_dispatcher`, Guzzle, `datetime.time`, logger channel | `symfony/event-dispatcher`, Symfony HttpClient/Guzzle, `symfony/clock`, `psr/log` | PSR-14 bridge over `Event\ManagerInterface`, Guzzle, PSR-20 clock, Monolog |
| **Native CLI (5 core commands)** | `php artisan arazzo:*` | `drush arazzo:*` | `bin/console arazzo:*` | `bin/magento arazzo:*` |
| **Webhook Auth (`1.0.0-beta`)** | Route middleware (`api` + configurable auth) | `arazzo.routing.yml` + `_permission` | Symfony `security.yaml` firewall + `access_control` | `etc/webapi.xml` + `etc/acl.xml` |

---

## 3. Skeleton Architecture & Governance Alignment

### 3.1 `PHP-Arazzo/symfony-arazzo` Skeleton

Repository path: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo`

```text
symfony-arazzo/
├── .github/
│   ├── ISSUE_TEMPLATE/
│   │   ├── config.yml
│   │   ├── kind-bugfix.yml
│   │   ├── kind-chore.yml
│   │   └── kind-feature.yml
│   └── workflows/
│       └── ci.yml
├── config/
│   └── services.php
├── src/
│   └── PHPArazzoBundle.php
├── tests/
│   └── BundleTest.php
├── .gitignore
├── composer.json
├── LICENSE
├── phpstan.neon.dist
├── phpunit.xml.dist
├── PLAN.md
├── README.md
├── SPEC.md
└── UPGRADING.md
```

- `composer.json`: `name: "php-arazzo/symfony-arazzo"`, `type: "symfony-bundle"`, `version: "1.0.0-alpha.0"`, `require`: `php: ^8.4`, `php-arazzo/arazzo-*` (`^1.0@dev`), `symfony/config`, `symfony/console`, `symfony/dependency-injection`, `symfony/http-kernel` (`^6.4 || ^7.0 || ^8.0`). `suggest`: `doctrine/dbal`, `symfony/cache`, `symfony/clock`, `symfony/lock`, `symfony/messenger`, `symfony/http-client`. `require-dev`: `phpunit/phpunit: ^11.0 || ^12.0`, `phpstan/phpstan: ^2.0`.
- `src/PHPArazzoBundle.php`: Extends `Symfony\Component\HttpKernel\Bundle\AbstractBundle`, defines `extensionAlias = 'php_arazzo'`, implements empty `configure()` and `loadExtension()` loading `config/services.php`.
- `tests/BundleTest.php`: Verifies `PHPArazzoBundle` instantiates and registers container extension `php_arazzo`.
- `phpstan.neon.dist`: Level 8 across `src/` and `tests/`.

### 3.2 `PHP-Arazzo/magento2-arazzo` Skeleton

Repository path: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo`

```text
magento2-arazzo/
├── .github/
│   ├── ISSUE_TEMPLATE/
│   │   ├── config.yml
│   │   ├── kind-bugfix.yml
│   │   ├── kind-chore.yml
│   │   └── kind-feature.yml
│   └── workflows/
│       └── ci.yml
├── etc/
│   ├── config.xml
│   ├── db_schema.xml
│   ├── di.xml
│   └── module.xml
├── src/
│   └── Module.php
├── tests/
│   └── ModuleManifestTest.php
├── .gitignore
├── composer.json
├── LICENSE
├── phpstan.neon.dist
├── phpunit.xml.dist
├── PLAN.md
├── README.md
├── registration.php
├── SPEC.md
└── UPGRADING.md
```

- `composer.json`: `name: "php-arazzo/magento2-arazzo"`, `type: "magento2-module"`, `version: "1.0.0-alpha.0"`, `require`: `php: ^8.4`, `php-arazzo/arazzo-*` (`^1.0@dev`), `guzzlehttp/guzzle: ^7.8 || ^8.0`. `suggest`: `magento/framework: ^103.0.8` (Magento 2.4.8+ — kept in `suggest` so open-source CI never needs `repo.magento.com` auth keys). `autoload`: `files: ["registration.php"]`, `psr-4: {"PHPArazzo\\Magento2\\": "src/"}`.
- `registration.php`: Guards `class_exists(\Magento\Framework\Component\ComponentRegistrar::class)` before calling `ComponentRegistrar::register(ComponentRegistrar::MODULE, 'PHPArazzo_Arazzo', __DIR__)` so standalone PHPUnit/PHPStan runs cleanly without a Magento runtime.
- `etc/*.xml`: Valid minimal Magento 2 XML manifests (`module.xml` declaring `PHPArazzo_Arazzo`, `di.xml`, `db_schema.xml`, and `config.xml` carrying the standard `arazzo/*` defaults).
- `src/Module.php`: Small metadata/constant holder (`Module::NAME = 'PHPArazzo_Arazzo'`, `Module::CONFIG_PREFIX = 'arazzo'`, `Module::STATE_KEY_PREFIX = 'magento:arazzo:state:'`) providing a PHPStan-checked root class until adapters land in `1.0.0-alpha`.
- `tests/ModuleManifestTest.php`: Validates `etc/module.xml`, `etc/di.xml`, `etc/db_schema.xml`, `etc/config.xml` parse cleanly with `DOMDocument`, and verifies `Module::NAME` matches `etc/module.xml`.

### 3.3 Pre-Packagist CI Resolution & Existing Bridge Alignment

Because `php-arazzo/arazzo-*` packages are not yet published on Packagist (tracked in core M#5), GitHub Actions CI on all four bridge repos uses a temporary pre-Packagist step:
1. Check out the bridge repo to `.` and `PHP-Arazzo/php-arazzo` to `../php-arazzo`.
2. Run `composer config repositories.php-arazzo '{"type":"path","url":"../php-arazzo/packages/*","options":{"symlink":true}}'`.
3. Run `composer update --no-interaction --prefer-dist` (avoiding stale local path lockfiles), followed by PHPStan and PHPUnit/Pest.
4. Once core M#5 publishes to Packagist, remove steps 1–2 and switch to `composer install`.

Existing bridge updates:
- **`drupal-arazzo`:** Add `.github/workflows/ci.yml` (PHPStan + PHPCS + PHPUnit unit & SQLite integration suites), add `.github/ISSUE_TEMPLATE/`, update `composer.json` `version` from `0.1.0-alpha.1` to `1.0.0-alpha.1`.
- **`laravel-arazzo`:** Add `.github/ISSUE_TEMPLATE/`, update `.github/workflows/ci.yml` with the pre-Packagist core checkout step, update `composer.json` `version` from `2.0.0-alpha.1` to `1.0.0-alpha.1`, and add a superseding header to `docs/superpowers/specs/2026-12-09-storage-architecture-redesign.md` pointing to `PHP-Arazzo/php-arazzo#656`.

---

## 4. Cross-Repo Milestones, Labels & Issue Seeding

### 4.1 Standardized Labels & Issue Templates

Every bridge repository (`laravel-arazzo`, `drupal-arazzo`, `symfony-arazzo`, `magento2-arazzo`) and `php-arazzo.github.io` receives:
- **Milestones:** `1.0.0-alpha`, `1.0.0-beta`, `1.0.0`.
- **Labels:**
  - Kind: `kind:feature`, `kind:bugfix`, `kind:chore`, `kind:docs`, `kind:release`
  - Level: `level:epic`, `level:story`, `level:task`
  - Area (bridges): `area:storage`, `area:queue`, `area:cli`, `area:http`, `area:observability`, `area:di`, `area:security`
  - Parity tracking: `core-parity`, `blocked-by-core`
- **Issue Templates (`.github/ISSUE_TEMPLATE/`):** `kind-feature.yml`, `kind-bugfix.yml`, `kind-chore.yml`, `config.yml` — lightweight structured forms capturing Level, Core Parity Reference (`PHP-Arazzo/php-arazzo#...`), Problem & Scope, Acceptance Criteria, and Verification commands.

### 4.2 Standardized `1.0.0-beta` Parity Stories (All 4 Bridges)

Every bridge repository receives the exact same five `1.0.0-beta` stories labeled `kind:feature`, `level:story`, `core-parity` (plus `blocked-by-core` while the upstream core M#6 issue remains open):

1. **B1 (`area:http`, `area:security`):** Webhook resume HTTP endpoint + framework-native authentication guard (core `#654`)
2. **B2 (`area:storage`):** ACID execution transitions, optimistic concurrency (`stateVersion` CAS), configurable lock TTL, and immutable versioned `DefinitionStoreInterface` (core `#652`, `#656`)
3. **B3 (`area:queue`, `area:storage`):** Compact `ExecuteStepJob`, initial state persistence in `AsyncRunner::start()`, `AsyncRunner::cancel()`, tenant/opaque metadata propagation, and `findExpiredCorrelations()` sweeper (core `#653`, `#654`, `#655`)
4. **B4 (`area:observability`, `area:security`):** `ExecutionHistory`, `ExecutionSnapshot`, `MetricsRecorderInterface`, and `SecretRedactor` wiring (core `#658`, `#666`, `#667`)
5. **B5 (`area:di`, `area:http`):** Pluggable distributed `RateLimiterInterface`, `Sources::withCache(CacheInterface)`, `x-handler` / `StepHandlerResolverInterface`, DI-configurable `PluginDiscovery`, and ergonomic HTTP test hooks (core `#650`, `#651`, `#657`, `#696`, `#697`)

### 4.3 Complete Seeded Issue Matrix (45 Issues Across 5 Repos)

- **`PHP-Arazzo/symfony-arazzo` (11 issues):**
  - `1.0.0-alpha` (5): Bundle DI/config + `ArazzoFactory`; Doctrine DBAL persistence & migrations; Symfony Cache/Lock/Messenger runtime; `bin/console arazzo:*` CLI commands; Contract conformance + SQLite integration suite.
  - `1.0.0-beta` (5): Standard B1–B5 parity stories (Symfony Security firewall, Doctrine DBAL transactions, Messenger compact jobs, Symfony Cache/Lock rate limiter, etc.).
  - `1.0.0` (1): Pin `php-arazzo/arazzo-*: ^1.0`, Symfony `6.4/7/8` CI matrix, GA hardening.
- **`PHP-Arazzo/magento2-arazzo` (11 issues):**
  - `1.0.0-alpha` (5): `etc/di.xml` + `etc/config.xml` + `system.xml` + `ArazzoFactory`; `etc/db_schema.xml` + `Support/*` testable seams + persistence adapters; Cache/DB hot state + Lock + MessageQueue (`queue_*.xml`) + `crontab.xml` promoter; `bin/magento arazzo:*` CLI commands; Contract conformance + SQLite/unit suite.
  - `1.0.0-beta` (5): Standard B1–B5 parity stories (WebAPI + `acl.xml`, MySQL transactions, MessageQueue compact jobs, etc.).
  - `1.0.0` (1): Pin `php-arazzo/arazzo-*: ^1.0`, Magento `2.4.8+` integration test harness, GA hardening.
- **`PHP-Arazzo/drupal-arazzo` (8 issues):**
  - `1.0.0-alpha` (2): Add contract conformance test suite mirroring `laravel-arazzo` (`ContractConformanceTest`); add Drupal `11.1` kernel test fixture (module install, container wiring, cron, Drush smoke).
  - `1.0.0-beta` (5): Standard B1–B5 parity stories (`arazzo.routing.yml` + `_permission` webhook endpoint, Drupal DB transactions, etc.).
  - `1.0.0` (1): Pin `php-arazzo/arazzo-*: ^1.0`, drupal.org packaging readiness, GA hardening.
- **`PHP-Arazzo/laravel-arazzo` (9 issues):**
  - `1.0.0-alpha` (3): Artisan CLI parity (`arazzo:run`, `validate`, `list-workflows`, `explain`, `render`) wrapping core CLI; align `LaravelArazzoServiceProvider` wiring with `ArazzoFactory`; add configurable auth middleware guard on existing webhook and builder routes.
  - `1.0.0-beta` (5): Standard B1–B5 parity stories (B1 upgrades existing `WebhookResumeController` to core `#654` `ExecutionStoreCorrelationBridge` & `CorrelationResumer` header/TTL fixes; B5 includes `#651` `Http::fake()` ergonomic hook).
  - `1.0.0` (1): Pin `php-arazzo/arazzo-*: ^1.0`, Laravel `11–13` CI matrix, GA hardening.
- **`PHP-Arazzo/php-arazzo.github.io` (6 issues):**
  - `1.0.0-alpha` (3): `Integrations` hub + Bridge Parity Matrix + fix `laravel-arazzo` drift; full 4-page `drupal-arazzo` documentation; Planned/Skeleton pages for `symfony-arazzo` & `magento2-arazzo` + `PHP-Arazzo/.github` profile sync.
  - `1.0.0-beta` (2): Upgrade Symfony & Magento 2 pages from Planned to active guides once their `1.0.0-alpha` lands; document M#6 PaaS parity across all 4 bridges and cut `1.0.0-beta` Docusaurus snapshot.
  - `1.0.0` (1): Cut `1.0.0` GA Docusaurus snapshot and verify all four bridge quickstarts.

---

## 5. `php-arazzo-docs` Website Redesign & Org Sync

### 5.1 Information Architecture

- Separate core monorepo packages (`Packages` navbar dropdown — 11 core packages) from framework bridges (`Integrations` navbar dropdown — Overview & Parity Matrix + Laravel, Drupal, Symfony, Magento 2).
- Under `website/docs/integrations/`:
  - `overview.md` — Ecosystem Bridge Parity Contract, live milestone status table (`Alpha` vs `Planned / Skeleton`), shared config key table, and CLI parity table.
  - `{laravel,drupal,symfony,magento2}/` — Identical 4-page Diátaxis template:
    1. `installation-and-config.md` (reference)
    2. `quickstart.md` (tutorial)
    3. `durable-queues-and-webhooks.md` (how-to)
    4. `architecture-and-cli.md` (explanation)
- Every bridge page starts with a clear status callout banner linking to its GitHub repository and active milestone (`1.0.0-alpha` active for Laravel & Drupal; `Skeleton / Planned — 1.0.0-alpha` for Symfony & Magento 2).

### 5.2 Drift Fixes, Link Safety & Verification

- **Fix stale references in `docs/` and `docusaurus.config.js`:**
  - `alama/laravel-arazzo` → `php-arazzo/laravel-arazzo`
  - `Alama\Arazzo\Laravel\` → `PHPArazzo\Laravel\`
  - Laravel version `2.0.0-alpha.1` → `1.0.0-alpha.1` in `versioning.md` and Laravel docs
  - Update `overview.md` C4 Mermaid diagram, Ecosystem Package Map, `docusaurus.config.js` JSON-LD `sameAs`, SEO metadata keywords, navbar, and footer links.
- **Docusaurus versioning & URL continuity:**
  - Add `@docusaurus/plugin-client-redirects` mapping `/packages/laravel/*` → `/integrations/laravel/*` so existing links never 404.
  - Apply the `integrations/` restructuring in `website/docs/` (`Next`) and cut a `1.0.0-alpha.2` Docusaurus version snapshot (updating `versions.json`, `versioned_docs/version-1.0.0-alpha.2/`, and `versioned_sidebars/version-1.0.0-alpha.2-sidebars.json`) so the default live version resolves all navbar `Integrations` links cleanly under `onBrokenLinks: 'throw'`.
- **Verification gate in `php-arazzo-docs/website/`:**
  - `npm run docs:lint`
  - `npm run docs:geo` (regenerates `llms.txt` and `llms-full.txt`)
  - `npm run build` (strict broken link & anchor check)
  - `npm run test:e2e` (Playwright suite)
- **Org profile sync (`PHP-Arazzo/.github/profile/README.md`):**
  - Replace stale `Mohammed-Alama/php-arazzo` link with `PHP-Arazzo/php-arazzo`.
  - List all four official framework bridges (`laravel-arazzo`, `drupal-arazzo`, `symfony-arazzo`, `magento2-arazzo`) with status and links to `https://php-arazzo.github.io/integrations/overview`.

---

## 6. Phased Rollout Order

1. **Phase 1 — New Repo Skeletons:** Scaffold `symfony-arazzo` and `magento2-arazzo`, run local PHPStan + PHPUnit smoke tests, initialize git, push `main` to GitHub, verify GitHub Actions CI passes.
2. **Phase 2 — Existing Bridge Alignment:** Add `.github/ISSUE_TEMPLATE/`, update CI workflows (pre-Packagist checkout), normalize `composer.json` versions to `1.0.0-alpha.1`, and add superseding note to `laravel-arazzo`'s Dec 9 spec.
3. **Phase 3 — Cross-Repo Milestones & Issues:** Provision labels, lockstep milestones (`1.0.0-alpha`, `1.0.0-beta`, `1.0.0`), and the 45 cross-linked issues across all 4 bridge repos and `php-arazzo.github.io`.
4. **Phase 4 — Docs Website & Org Profile Sync:** Implement `Integrations` hub, Bridge Parity Matrix, Laravel drift fixes, Drupal 4-page docs, Symfony/Magento 2 planned pages, redirects, `1.0.0-alpha.2` snapshot, full verification (`docs:lint`, `docs:geo`, `build`, `test:e2e`), and `PHP-Arazzo/.github/profile/README.md` update.
