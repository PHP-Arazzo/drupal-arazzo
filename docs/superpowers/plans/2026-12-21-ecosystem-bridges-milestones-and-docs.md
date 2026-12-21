# PHP-Arazzo Multi-Framework Ecosystem, Milestones & Docs Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Scaffold `symfony-arazzo` and `magento2-arazzo` with green CI and specs, align governance and `1.0.0-alpha.1` versions across `drupal-arazzo` and `laravel-arazzo`, seed lockstep milestones and 45 cross-linked issues across 5 repositories, and restructure `php-arazzo-docs` plus `PHP-Arazzo/.github` around a unified `Integrations` hub.

**Architecture:** Independent idiomatic Composer packages (`php-arazzo/{laravel,drupal,symfony,magento2}-arazzo`) governed by a central Bridge Parity & Milestone Matrix in `php-arazzo-docs`. Each bridge resolves `php-arazzo/arazzo-*` via a temporary pre-Packagist path repository in GitHub Actions until core M#5 publishes to Packagist, and all four bridges track identical `1.0.0-alpha`, `1.0.0-beta`, and `1.0.0` milestones cross-linked to `PHP-Arazzo/php-arazzo` issues (`#642`–`#700`).

**Tech Stack:** PHP `^8.4`, Composer, Symfony `^6.4 || ^7.0 || ^8.0`, Magento `2.4.8+` (`magento2-module`), Drupal `^11.1`, Laravel `^11 || ^12 || ^13`, PHPUnit 11/12, Pest 5, PHPStan 2 (level 8), GitHub REST API (`curl` + `gh auth token` + `jq`), Docusaurus 3.10, Playwright, ASD-STE100 (`docs-lint.mjs`).

**Spec:** `docs/superpowers/specs/2026-12-21-ecosystem-bridges-milestones-and-docs-design.md`

---

## Global Working Directories & Verification Notes

| Repository | Local Path | GitHub Remote |
|---|---|---|
| `symfony-arazzo` | `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo` | `https://github.com/PHP-Arazzo/symfony-arazzo.git` |
| `magento2-arazzo` | `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo` | `https://github.com/PHP-Arazzo/magento2-arazzo.git` |
| `drupal-arazzo` | `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo` | `https://github.com/PHP-Arazzo/drupal-arazzo.git` |
| `laravel-arazzo` | `/Users/mohammedalama/Code/PHPArazzo/laravel-arazzo` | `https://github.com/PHP-Arazzo/laravel-arazzo.git` |
| `php-arazzo-docs` | `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs` | `git@github.com:PHP-Arazzo/php-arazzo.github.io.git` |
| `php-arazzo-github` | `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-github` | `https://github.com/PHP-Arazzo/.github.git` |
| `php-arazzo` (core) | `/Users/mohammedalama/Code/Me/php-arazzo` | `https://github.com/PHP-Arazzo/php-arazzo.git` |

- Local core packages are symlinked in `/Users/mohammedalama/Code/PHPArazzo/{cli,contracts,core,document,engine,expression,protocol-http,protocol-rpc,protocol-soap,runner,sources}` pointing to `../Me/php-arazzo/packages/*`.
- Never commit local `repositories` path entries into `composer.json` — add them temporarily to generate/test locally, then strip them from `composer.json` (CI injects them dynamically until core M#5 publishes to Packagist).
- In `php-arazzo-docs`, `website/scripts/docs-lint.mjs` enforces:
  1. Valid `diataxis:` frontmatter (`tutorial | how-to | reference | explanation | tool`).
  2. Exact 1:1 file and content parity between `website/docs/` and the latest `website/versioned_docs/version-*/`.
  3. Zero ASD-STE100 violations (no semicolons in prose, no passive voice, no present perfect, no marketing adjectives, no phrasal verbs, no nominalizations, max 25 words per sentence, no verb synonym rotation).

---

## Phase 1: New Repository Skeletons (`symfony-arazzo` & `magento2-arazzo`)

### Task 1: Scaffold `PHP-Arazzo/symfony-arazzo` and push to GitHub

**Files:**
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/composer.json`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/src/PHPArazzoBundle.php`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/config/services.php`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/tests/BundleTest.php`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/phpunit.xml.dist`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/phpstan.neon.dist`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.gitignore`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/LICENSE`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/README.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/SPEC.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/PLAN.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/UPGRADING.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.github/workflows/ci.yml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.github/ISSUE_TEMPLATE/config.yml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.github/ISSUE_TEMPLATE/kind-feature.yml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.github/ISSUE_TEMPLATE/kind-bugfix.yml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.github/ISSUE_TEMPLATE/kind-chore.yml`

- [ ] **Step 1: Create `composer.json`, `phpunit.xml.dist`, `phpstan.neon.dist`, `.gitignore`, and `LICENSE`**

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/composer.json`:

```json
{
    "name": "php-arazzo/symfony-arazzo",
    "version": "1.0.0-alpha.0",
    "type": "symfony-bundle",
    "description": "Symfony bundle bridge for php-arazzo core: Doctrine DBAL persistence, Symfony Cache/Lock/Messenger adapters, and Console CLI.",
    "keywords": [
        "php-arazzo",
        "symfony",
        "symfony-bundle",
        "arazzo",
        "openapi",
        "workflow"
    ],
    "license": "MIT",
    "authors": [
        {
            "name": "Mohammed Alama",
            "email": "mohammedalama96@icloud.com",
            "role": "Developer"
        }
    ],
    "require": {
        "php": "^8.4",
        "php-arazzo/arazzo-cli": "^1.0@dev",
        "php-arazzo/arazzo-contracts": "^1.0@dev",
        "php-arazzo/arazzo-core": "^1.0@dev",
        "php-arazzo/arazzo-document": "^1.0@dev",
        "php-arazzo/arazzo-engine": "^1.0@dev",
        "php-arazzo/arazzo-expression": "^1.0@dev",
        "php-arazzo/arazzo-protocol-http": "^1.0@dev",
        "php-arazzo/arazzo-protocol-rpc": "^1.0@dev",
        "php-arazzo/arazzo-protocol-soap": "^1.0@dev",
        "php-arazzo/arazzo-runner": "^1.0@dev",
        "php-arazzo/arazzo-sources": "^1.0@dev",
        "symfony/config": "^6.4 || ^7.0 || ^8.0",
        "symfony/console": "^6.4 || ^7.0 || ^8.0",
        "symfony/dependency-injection": "^6.4 || ^7.0 || ^8.0",
        "symfony/http-kernel": "^6.4 || ^7.0 || ^8.0"
    },
    "require-dev": {
        "phpstan/phpstan": "^2.0",
        "phpstan/phpstan-phpunit": "^2.0",
        "phpunit/phpunit": "^11.0 || ^12.0"
    },
    "suggest": {
        "doctrine/dbal": "^3.8 || ^4.0 — required for durable execution persistence stores",
        "symfony/cache": "^6.4 || ^7.0 || ^8.0 — required for hot state storage",
        "symfony/clock": "^6.4 || ^7.0 || ^8.0 — PSR-20 clock integration",
        "symfony/http-client": "^6.4 || ^7.0 || ^8.0 — PSR-18 HTTP transport option",
        "symfony/lock": "^6.4 || ^7.0 || ^8.0 — required for distributed execution locks",
        "symfony/messenger": "^6.4 || ^7.0 || ^8.0 — required for queued durable workflow execution"
    },
    "autoload": {
        "psr-4": {
            "PHPArazzo\\Symfony\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "PHPArazzo\\Symfony\\Tests\\": "tests/"
        }
    },
    "config": {
        "sort-packages": true
    },
    "minimum-stability": "dev",
    "prefer-stable": true
}
```

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/phpunit.xml.dist`:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
         cacheDirectory=".phpunit.cache"
         failOnWarning="true"
         failOnNotice="true"
         failOnDeprecation="true">
    <testsuites>
        <testsuite name="unit">
            <directory>tests</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory suffix=".php">src</directory>
        </include>
    </source>
</phpunit>
```

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/phpstan.neon.dist`:

```neon
parameters:
    level: 8
    paths:
        - src
        - tests
```

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.gitignore`:

```gitignore
/vendor/
/composer.lock
/.phpunit.cache/
/.phpstan.cache/
.DS_Store
```

Copy MIT `LICENSE` from `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/LICENSE`.

- [ ] **Step 2: Write the failing smoke test first (`tests/BundleTest.php`)**

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/tests/BundleTest.php`:

```php
<?php

declare(strict_types=1);

namespace PHPArazzo\Symfony\Tests;

use PHPArazzo\Symfony\PHPArazzoBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;

final class BundleTest extends TestCase
{
    public function testBundleRegistersPhpArazzoExtensionAlias(): void
    {
        $bundle = new PHPArazzoBundle();
        $extension = $bundle->getContainerExtension();

        self::assertInstanceOf(ExtensionInterface::class, $extension);
        self::assertSame('php_arazzo', $extension->getAlias());
    }

    public function testExtensionLoadsServicesWithoutError(): void
    {
        $bundle = new PHPArazzoBundle();
        $extension = $bundle->getContainerExtension();
        self::assertInstanceOf(ExtensionInterface::class, $extension);

        $container = new ContainerBuilder();
        $extension->load([], $container);

        self::assertSame('symfony:arazzo:state:', $container->getParameter('php_arazzo.state_key_prefix'));
    }
}
```

- [ ] **Step 3: Resolve local core dependencies via temporary path repo and run PHPUnit to verify test fails**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/symfony-arazzo \
  && composer config repositories.php-arazzo '{"type":"path","url":"../../Me/php-arazzo/packages/*","options":{"symlink":true}}' \
  && composer update --no-interaction --prefer-dist \
  && vendor/bin/phpunit
```
Expected: FAIL (`Class "PHPArazzo\Symfony\PHPArazzoBundle" not found`).

- [ ] **Step 4: Write minimal `src/PHPArazzoBundle.php` and `config/services.php`**

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/config/services.php`:

```php
<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->parameters()
        ->set('php_arazzo.state_key_prefix', 'symfony:arazzo:state:');
};
```

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/src/PHPArazzoBundle.php`:

```php
<?php

declare(strict_types=1);

namespace PHPArazzo\Symfony;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class PHPArazzoBundle extends AbstractBundle
{
    protected string $extensionAlias = 'php_arazzo';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->booleanNode('strict_schema_validation')->defaultTrue()->end()
                ->integerNode('retry_ceiling')->defaultValue(10)->end()
                ->integerNode('state_ttl')->defaultValue(86400)->end()
                ->scalarNode('webhook_prefix')->defaultValue('api/arazzo')->end()
            ->end();
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.php');
    }
}
```

- [ ] **Step 5: Run PHPUnit and PHPStan level 8 to verify green**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/symfony-arazzo && vendor/bin/phpunit && vendor/bin/phpstan analyse --no-progress
```
Expected: PHPUnit 2 tests / 4 assertions PASS; PHPStan `[OK] No errors`.

- [ ] **Step 6: Strip temporary path repo from `composer.json` and add `README.md`, `SPEC.md`, `PLAN.md`, `UPGRADING.md`, CI, and issue templates**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/symfony-arazzo && composer config --unset repositories.php-arazzo && composer validate --no-check-lock
```
Expected: `./composer.json is valid` (warnings about dev minimum-stability are acceptable).

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.github/workflows/ci.yml`:

```yaml
name: CI

on:
  push:
    branches: [main]
  pull_request:
    branches: [main]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - name: Checkout symfony-arazzo
        uses: actions/checkout@v4

      - name: Checkout php-arazzo core (pre-Packagist)
        uses: actions/checkout@v4
        with:
          repository: PHP-Arazzo/php-arazzo
          path: ../php-arazzo

      - name: Setup PHP 8.4
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          extensions: mbstring, pdo, pdo_sqlite, xml, json
          tools: composer:v2

      - name: Link local php-arazzo path repository (pre-Packagist)
        run: composer config repositories.php-arazzo '{"type":"path","url":"../php-arazzo/packages/*","options":{"symlink":true}}'

      - name: Install dependencies
        run: composer update --no-interaction --prefer-dist

      - name: Run PHPStan
        run: vendor/bin/phpstan analyse --no-progress

      - name: Run PHPUnit
        run: vendor/bin/phpunit
```

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.github/ISSUE_TEMPLATE/config.yml`:

```yaml
blank_issues_enabled: false
contact_links:
  - name: Core Engine Issues (PHP-Arazzo/php-arazzo)
    url: https://github.com/PHP-Arazzo/php-arazzo/issues
    about: Report parser, validator, expression, protocol, or core runner issues in the core monorepo.
  - name: Documentation (php-arazzo.github.io)
    url: https://php-arazzo.github.io/integrations/overview
    about: Read the Bridge Parity & Milestone Matrix and framework integration guides.
```

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.github/ISSUE_TEMPLATE/kind-feature.yml`:

```yaml
name: Feature / Core Parity Story
description: Propose a feature or track parity with a php-arazzo core milestone.
title: 'feat(<area>): '
labels:
  - 'kind:feature'
body:
  - type: dropdown
    id: level
    attributes:
      label: Level
      options:
        - 'level:epic'
        - 'level:story'
        - 'level:task'
    validations:
      required: true
  - type: input
    id: core-parity
    attributes:
      label: Core Parity Reference
      description: Governing issue or milestone in PHP-Arazzo/php-arazzo (leave blank if bridge-only).
      placeholder: 'PHP-Arazzo/php-arazzo#652 · Milestone: 1.0.0-beta'
  - type: textarea
    id: scope
    attributes:
      label: Problem & Scope
      description: What this implements, which core ports it binds, and explicit non-goals.
    validations:
      required: true
  - type: textarea
    id: acceptance
    attributes:
      label: Acceptance Criteria
      description: Concrete testable outcomes and verification commands (phpunit, phpstan).
    validations:
      required: true
```

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.github/ISSUE_TEMPLATE/kind-bugfix.yml`:

```yaml
name: Bug Report
description: Report a defect in the Symfony bridge.
title: 'fix(<area>): '
labels:
  - 'kind:bugfix'
body:
  - type: input
    id: env
    attributes:
      label: Environment
      placeholder: 'PHP 8.4 · Symfony 7.2 · php-arazzo/symfony-arazzo 1.0.0-alpha.x'
    validations:
      required: true
  - type: textarea
    id: repro
    attributes:
      label: Reproduction & Expected Behavior
      description: Minimal reproduction steps, observed output, and expected output.
    validations:
      required: true
```

Create `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/.github/ISSUE_TEMPLATE/kind-chore.yml`:

```yaml
name: Chore / Release Maintenance
description: CI, dependency updates, static analysis, or release readiness task.
title: 'chore(<area>): '
labels:
  - 'kind:chore'
body:
  - type: textarea
    id: details
    attributes:
      label: Task & Verification
      description: Scope of maintenance change and verification command.
    validations:
      required: true
```

Create `README.md`, `SPEC.md`, `PLAN.md`, and `UPGRADING.md` in `/Users/mohammedalama/Code/PHPArazzo/symfony-arazzo/` documenting the bundle architecture, Symfony port mapping (Doctrine DBAL, `symfony/cache`, `symfony/lock`, `symfony/messenger`, `bin/console arazzo:*`, Symfony Security firewalls), standard config keys, and the lockstep `1.0.0-alpha` / `1.0.0-beta` / `1.0.0` roadmap matching the approved spec.

- [ ] **Step 7: Initialize git, commit, and push `main` to `PHP-Arazzo/symfony-arazzo`**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/symfony-arazzo \
  && git init -b main \
  && git remote add origin https://github.com/PHP-Arazzo/symfony-arazzo.git \
  && git add . \
  && git commit -m "chore: scaffold symfony-arazzo bundle skeleton, specs, CI, and issue templates" \
  && git push -u origin main
```
Expected: Branch `main` pushed to `https://github.com/PHP-Arazzo/symfony-arazzo.git` and GitHub Actions CI triggered.

---

### Task 2: Scaffold `PHP-Arazzo/magento2-arazzo` and push to GitHub

**Files:**
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/composer.json`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/registration.php`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/etc/module.xml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/etc/di.xml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/etc/db_schema.xml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/etc/config.xml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/src/Module.php`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/tests/ModuleManifestTest.php`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/phpunit.xml.dist`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/phpstan.neon.dist`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/.gitignore`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/LICENSE`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/README.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/SPEC.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/PLAN.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/UPGRADING.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/.github/workflows/ci.yml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/.github/ISSUE_TEMPLATE/{config,kind-feature,kind-bugfix,kind-chore}.yml`

- [ ] **Step 1: Create `composer.json`, `phpunit.xml.dist`, `phpstan.neon.dist`, `.gitignore`, and `LICENSE`**

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/composer.json`:

```json
{
    "name": "php-arazzo/magento2-arazzo",
    "version": "1.0.0-alpha.0",
    "type": "magento2-module",
    "description": "Magento 2 module bridge for php-arazzo core: declarative schema persistence, MessageQueue/Cron runner, locks, and bin/magento CLI.",
    "keywords": [
        "php-arazzo",
        "magento2",
        "magento2-module",
        "arazzo",
        "openapi",
        "workflow"
    ],
    "license": "MIT",
    "authors": [
        {
            "name": "Mohammed Alama",
            "email": "mohammedalama96@icloud.com",
            "role": "Developer"
        }
    ],
    "require": {
        "php": "^8.4",
        "guzzlehttp/guzzle": "^7.8 || ^8.0",
        "php-arazzo/arazzo-cli": "^1.0@dev",
        "php-arazzo/arazzo-contracts": "^1.0@dev",
        "php-arazzo/arazzo-core": "^1.0@dev",
        "php-arazzo/arazzo-document": "^1.0@dev",
        "php-arazzo/arazzo-engine": "^1.0@dev",
        "php-arazzo/arazzo-expression": "^1.0@dev",
        "php-arazzo/arazzo-protocol-http": "^1.0@dev",
        "php-arazzo/arazzo-protocol-rpc": "^1.0@dev",
        "php-arazzo/arazzo-protocol-soap": "^1.0@dev",
        "php-arazzo/arazzo-runner": "^1.0@dev",
        "php-arazzo/arazzo-sources": "^1.0@dev"
    },
    "require-dev": {
        "phpstan/phpstan": "^2.0",
        "phpstan/phpstan-phpunit": "^2.0",
        "phpunit/phpunit": "^11.0 || ^12.0"
    },
    "suggest": {
        "magento/framework": "^103.0.8 — required at runtime inside Magento 2.4.8+ (PHP 8.4)"
    },
    "autoload": {
        "files": [
            "registration.php"
        ],
        "psr-4": {
            "PHPArazzo\\Magento2\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "PHPArazzo\\Magento2\\Tests\\": "tests/"
        }
    },
    "config": {
        "sort-packages": true
    },
    "minimum-stability": "dev",
    "prefer-stable": true
}
```

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/phpunit.xml.dist`:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
         cacheDirectory=".phpunit.cache"
         failOnWarning="true"
         failOnNotice="true"
         failOnDeprecation="true">
    <testsuites>
        <testsuite name="unit">
            <directory>tests</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory suffix=".php">src</directory>
        </include>
    </source>
</phpunit>
```

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/phpstan.neon.dist`:

```neon
parameters:
    level: 8
    paths:
        - src
        - tests
```

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/.gitignore`:

```gitignore
/vendor/
/composer.lock
/.phpunit.cache/
/.phpstan.cache/
.DS_Store
```

Copy MIT `LICENSE` from `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/LICENSE`.

- [ ] **Step 2: Create `registration.php` (guarded for standalone runs) and write failing `tests/ModuleManifestTest.php`**

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/registration.php`:

```php
<?php

declare(strict_types=1);

use Magento\Framework\Component\ComponentRegistrar;

if (class_exists(ComponentRegistrar::class)) {
    ComponentRegistrar::register(
        ComponentRegistrar::MODULE,
        'PHPArazzo_Arazzo',
        __DIR__
    );
}
```

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/tests/ModuleManifestTest.php`:

```php
<?php

declare(strict_types=1);

namespace PHPArazzo\Magento2\Tests;

use DOMDocument;
use PHPArazzo\Magento2\Module;
use PHPUnit\Framework\TestCase;

final class ModuleManifestTest extends TestCase
{
    public function testModuleXmlDeclaresExpectedModuleName(): void
    {
        $dom = $this->loadXml(__DIR__ . '/../etc/module.xml');
        $modules = $dom->getElementsByTagName('module');

        self::assertSame(1, $modules->length);
        $moduleNode = $modules->item(0);
        self::assertNotNull($moduleNode);
        self::assertSame(Module::NAME, $moduleNode->attributes?->getNamedItem('name')?->nodeValue);
    }

    public function testAllEtcManifestsAreWellFormedXml(): void
    {
        foreach (['module.xml', 'di.xml', 'db_schema.xml', 'config.xml'] as $file) {
            $dom = $this->loadXml(__DIR__ . '/../etc/' . $file);
            self::assertNotNull($dom->documentElement, sprintf('%s must have a root element', $file));
        }
    }

    public function testConfigXmlProvidesStandardDefaults(): void
    {
        $dom = $this->loadXml(__DIR__ . '/../etc/config.xml');
        $stateTtl = $dom->getElementsByTagName('state_ttl')->item(0);
        $retryCeiling = $dom->getElementsByTagName('retry_ceiling')->item(0);

        self::assertSame('86400', $stateTtl?->textContent);
        self::assertSame('10', $retryCeiling?->textContent);
        self::assertSame('magento:arazzo:state:', Module::STATE_KEY_PREFIX);
    }

    private function loadXml(string $path): DOMDocument
    {
        self::assertFileExists($path);
        $dom = new DOMDocument();
        $loaded = $dom->load($path);
        self::assertTrue($loaded, sprintf('Failed to parse XML file %s', $path));

        return $dom;
    }
}
```

- [ ] **Step 3: Resolve dependencies via temporary path repo and run PHPUnit to verify test fails**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/magento2-arazzo \
  && composer config repositories.php-arazzo '{"type":"path","url":"../../Me/php-arazzo/packages/*","options":{"symlink":true}}' \
  && composer update --no-interaction --prefer-dist \
  && vendor/bin/phpunit
```
Expected: FAIL (`etc/module.xml` missing and `Class "PHPArazzo\Magento2\Module" not found`).

- [ ] **Step 4: Create `src/Module.php` and `etc/{module,di,db_schema,config}.xml`**

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/src/Module.php`:

```php
<?php

declare(strict_types=1);

namespace PHPArazzo\Magento2;

final class Module
{
    public const string NAME = 'PHPArazzo_Arazzo';
    public const string CONFIG_PREFIX = 'arazzo';
    public const string STATE_KEY_PREFIX = 'magento:arazzo:state:';
}
```

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/etc/module.xml`:

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Module/etc/module.xsd">
    <module name="PHPArazzo_Arazzo"/>
</config>
```

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/etc/di.xml`:

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:ObjectManager/etc/config.xsd">
</config>
```

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/etc/db_schema.xml`:

```xml
<?xml version="1.0"?>
<schema xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Setup/Declaration/Schema/etc/schema.xsd">
</schema>
```

Create `/Users/mohammedalama/Code/PHPArazzo/magento2-arazzo/etc/config.xml`:

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:module:Magento_Store:etc/config.xsd">
    <default>
        <arazzo>
            <general>
                <strict_schema_validation>1</strict_schema_validation>
                <retry_ceiling>10</retry_ceiling>
                <state_ttl>86400</state_ttl>
                <webhook_prefix>api/arazzo</webhook_prefix>
            </general>
            <idempotency>
                <enabled>0</enabled>
                <header>Idempotency-Key</header>
            </idempotency>
            <storage>
                <definitions_table>arazzo_definitions</definitions_table>
                <executions_table>arazzo_executions</executions_table>
                <events_table>arazzo_events</events_table>
                <pending_correlations_table>arazzo_pending_correlations</pending_correlations_table>
            </storage>
        </arazzo>
    </default>
</config>
```

- [ ] **Step 5: Run PHPUnit and PHPStan level 8 to verify green**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/magento2-arazzo && vendor/bin/phpunit && vendor/bin/phpstan analyse --no-progress
```
Expected: PHPUnit 3 tests PASS; PHPStan `[OK] No errors`.

- [ ] **Step 6: Strip temporary path repo from `composer.json` and add `README.md`, `SPEC.md`, `PLAN.md`, `UPGRADING.md`, CI, and issue templates**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/magento2-arazzo && composer config --unset repositories.php-arazzo && composer validate --no-check-lock
```
Expected: `./composer.json is valid`.

Create `.github/workflows/ci.yml` (identical pre-Packagist checkout workflow for PHP 8.4 running `phpstan` + `phpunit`, without requiring `repo.magento.com`), copy the four `.github/ISSUE_TEMPLATE/*.yml` files (with Magento 2 environment placeholder in `kind-bugfix.yml`), and write `README.md`, `SPEC.md`, `PLAN.md`, and `UPGRADING.md` documenting Magento 2.4.8+ (`PHPArazzo_Arazzo`), `db_schema.xml`, testable `Support/*` seams, MessageQueue + `crontab.xml` delayed-job promotion, `bin/magento arazzo:*`, WebAPI + `acl.xml`, and the lockstep `1.0.0-alpha` / `1.0.0-beta` / `1.0.0` milestones.

- [ ] **Step 7: Initialize git, commit, and push `main` to `PHP-Arazzo/magento2-arazzo`**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/magento2-arazzo \
  && git init -b main \
  && git remote add origin https://github.com/PHP-Arazzo/magento2-arazzo.git \
  && git add . \
  && git commit -m "chore: scaffold magento2-arazzo module skeleton, specs, CI, and issue templates" \
  && git push -u origin main
```
Expected: Branch `main` pushed to `https://github.com/PHP-Arazzo/magento2-arazzo.git` and GitHub Actions CI triggered.

---

## Phase 2: Existing Bridge Alignment (`drupal-arazzo` & `laravel-arazzo`)

### Task 3: Align `PHP-Arazzo/drupal-arazzo` governance, CI, and version

**Files:**
- Modify: `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/composer.json:3`
- Create: `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/.github/workflows/ci.yml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/.github/ISSUE_TEMPLATE/config.yml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/.github/ISSUE_TEMPLATE/kind-feature.yml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/.github/ISSUE_TEMPLATE/kind-bugfix.yml`
- Create: `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/.github/ISSUE_TEMPLATE/kind-chore.yml`

- [ ] **Step 1: Update `composer.json` version to `1.0.0-alpha.1`**

Change `"version": "0.1.0-alpha.1"` to `"version": "1.0.0-alpha.1"` in `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/composer.json`.

- [ ] **Step 2: Create `.github/workflows/ci.yml` and `.github/ISSUE_TEMPLATE/*`**

Create `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/.github/workflows/ci.yml`:

```yaml
name: CI

on:
  push:
    branches: [main]
  pull_request:
    branches: [main]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - name: Checkout drupal-arazzo
        uses: actions/checkout@v4

      - name: Checkout php-arazzo core (pre-Packagist)
        uses: actions/checkout@v4
        with:
          repository: PHP-Arazzo/php-arazzo
          path: ../php-arazzo

      - name: Setup PHP 8.4
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          extensions: mbstring, pdo, pdo_sqlite, gd, xml, json
          tools: composer:v2

      - name: Link local php-arazzo path repository (pre-Packagist)
        run: composer config repositories.php-arazzo '{"type":"path","url":"../php-arazzo/packages/*","options":{"symlink":true}}'

      - name: Install dependencies
        run: composer update --no-interaction --prefer-dist

      - name: Run PHPStan
        run: vendor/bin/phpstan analyse --no-progress

      - name: Run Drupal Coding Standards
        run: vendor/bin/phpcs

      - name: Run PHPUnit
        run: vendor/bin/phpunit
```

Create the four `.github/ISSUE_TEMPLATE/*.yml` files (with Drupal 11.1 / Drush 13 placeholder in `kind-bugfix.yml`).

- [ ] **Step 3: Verify local PHPStan, PHPCS, and PHPUnit pass**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/drupal-arazzo && vendor/bin/phpstan analyse --no-progress && vendor/bin/phpcs && vendor/bin/phpunit
```
Expected: All three checks PASS with 0 errors.

- [ ] **Step 4: Commit and push `drupal-arazzo`**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/drupal-arazzo \
  && git add composer.json .github/ \
  && git commit -m "chore: align version to 1.0.0-alpha.1 and add CI workflow + issue templates" \
  && git push origin main
```
Expected: Pushed cleanly to `PHP-Arazzo/drupal-arazzo`.

---

### Task 4: Align `PHP-Arazzo/laravel-arazzo` governance, CI, version, and legacy spec note

**Files:**
- Modify: `/Users/mohammedalama/Code/PHPArazzo/laravel-arazzo/composer.json:3`
- Modify: `/Users/mohammedalama/Code/PHPArazzo/laravel-arazzo/.github/workflows/ci.yml`
- Modify: `/Users/mohammedalama/Code/PHPArazzo/laravel-arazzo/docs/superpowers/specs/2026-12-09-storage-architecture-redesign.md:1-10`
- Create: `/Users/mohammedalama/Code/PHPArazzo/laravel-arazzo/.github/ISSUE_TEMPLATE/{config,kind-feature,kind-bugfix,kind-chore}.yml`

- [ ] **Step 1: Update `composer.json` version and `.github/workflows/ci.yml`**

In `/Users/mohammedalama/Code/PHPArazzo/laravel-arazzo/composer.json`, change `"version": "2.0.0-alpha.1"` to `"version": "1.0.0-alpha.1"`.

Update `/Users/mohammedalama/Code/PHPArazzo/laravel-arazzo/.github/workflows/ci.yml` to check out `PHP-Arazzo/php-arazzo` to `../php-arazzo`, set up PHP 8.4, register the temporary path repo, run `composer update --no-interaction --prefer-dist`, then run PHPStan and Pest.

- [ ] **Step 2: Add `.github/ISSUE_TEMPLATE/*` and superseding notice on Dec 9 draft spec**

Create the four `.github/ISSUE_TEMPLATE/*.yml` files (with Laravel 11–13 placeholder in `kind-bugfix.yml`).

At the top of `/Users/mohammedalama/Code/PHPArazzo/laravel-arazzo/docs/superpowers/specs/2026-12-09-storage-architecture-redesign.md`, update `## Status` to:

```markdown
## Status
Superseded (2026-12-21) — The 13-table normalized AST schema and `App\Storage\` / `app/code/PHPArazzo/Storage/` draft layouts are superseded by immutable versioned document storage (`PHP-Arazzo/php-arazzo#656`) and the multi-framework ecosystem design (`drupal-arazzo/docs/superpowers/specs/2026-12-21-ecosystem-bridges-milestones-and-docs-design.md`). ACID guarantees and platform CLI parity from this document remain active in the lockstep `1.0.0-alpha` and `1.0.0-beta` milestones.
```

- [ ] **Step 3: Run local PHPStan and Pest tests**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/laravel-arazzo && vendor/bin/phpstan analyse --no-progress && vendor/bin/pest
```
Expected: PHPStan and Pest pass (record any pre-existing unrelated test failures before committing).

- [ ] **Step 4: Commit and push `laravel-arazzo`**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/laravel-arazzo \
  && git add composer.json .github/ docs/superpowers/specs/2026-12-09-storage-architecture-redesign.md \
  && git commit -m "chore: align version to 1.0.0-alpha.1, update pre-Packagist CI, and add issue templates" \
  && git push origin main
```
Expected: Pushed cleanly to `PHP-Arazzo/laravel-arazzo`.

---

## Phase 3: Cross-Repo Labels, Lockstep Milestones & 45 Seeded Issues

### Task 5: Provision shared labels and lockstep milestones across all 5 repositories

**Files:**
- Scratch script (not committed to product repos): `/Users/mohammedalama/Library/Application Support/orca/agy-sessions/ca534bf3791195ff70973440ee4142d4/brain/2c5e6759-3012-4f3b-ad9e-5fd0da2536d6/scratch/provision-milestones.mjs`

- [ ] **Step 1: Write idempotent Node.js REST API script `provision-milestones.mjs`**

Script uses `GH_TOKEN` (`gh auth token`) and GitHub REST API v3 (`https://api.github.com/repos/PHP-Arazzo/<repo>/...`) to ensure on every repo in `['symfony-arazzo', 'magento2-arazzo', 'drupal-arazzo', 'laravel-arazzo', 'php-arazzo.github.io']`:
1. Labels exist (create or update color/description):
   - `kind:feature`, `kind:bugfix`, `kind:chore`, `kind:docs`, `kind:release`
   - `level:epic`, `level:story`, `level:task`
   - `area:storage`, `area:queue`, `area:cli`, `area:http`, `area:observability`, `area:di`, `area:security`
   - `core-parity`, `blocked-by-core`
2. Milestones exist (match by exact `title`, create if missing):
   - `1.0.0-alpha` — `V1 core bridge parity: DI wiring, durable AsyncRunner ports, native CLI, CI, and alpha docs (aligns with PHP-Arazzo/php-arazzo M#2–M#5).`
   - `1.0.0-beta` — `Framework & PaaS readiness parity: webhook auth, ACID/CAS, compact jobs, cancellation, tenant metadata, versioned definitions, ExecutionHistory/Snapshot, RateLimiter, SecretRedactor, x-handler (aligns with PHP-Arazzo/php-arazzo M#6 #642–#700).`
   - `1.0.0` — `Production GA: pin php-arazzo/arazzo-*: ^1.0, framework CI matrices, security hardening, and 1.0.0 documentation snapshot.`

- [ ] **Step 2: Run `provision-milestones.mjs` and verify all 5 repos have all 3 milestones**

Run:
```bash
GH_TOKEN=$(gh auth token) node "/Users/mohammedalama/Library/Application Support/orca/agy-sessions/ca534bf3791195ff70973440ee4142d4/brain/2c5e6759-3012-4f3b-ad9e-5fd0da2536d6/scratch/provision-milestones.mjs"
```
Expected: Prints `OK` for all 5 repos with milestone numbers for `1.0.0-alpha`, `1.0.0-beta`, and `1.0.0`.

---

### Task 6: Seed the 45 cross-linked milestone issues across all 5 repositories

**Files:**
- Scratch script: `/Users/mohammedalama/Library/Application Support/orca/agy-sessions/ca534bf3791195ff70973440ee4142d4/brain/2c5e6759-3012-4f3b-ad9e-5fd0da2536d6/scratch/seed-issues.mjs`

- [ ] **Step 1: Write idempotent `seed-issues.mjs`**

Script loads existing issue titles per repo (`GET /repos/PHP-Arazzo/<repo>/issues?state=all&per_page=100`) and creates any missing issue with its milestone number, labels, structured body (Core Parity Reference, Problem & Scope, Acceptance Criteria, Verification commands), covering the exact 45 issues defined in Spec Section 4.3:
- `symfony-arazzo`: 5 `1.0.0-alpha` + 5 `1.0.0-beta` (B1–B5) + 1 `1.0.0` = **11 issues**
- `magento2-arazzo`: 5 `1.0.0-alpha` + 5 `1.0.0-beta` (B1–B5) + 1 `1.0.0` = **11 issues**
- `drupal-arazzo`: 2 `1.0.0-alpha` + 5 `1.0.0-beta` (B1–B5) + 1 `1.0.0` = **8 issues**
- `laravel-arazzo`: 3 `1.0.0-alpha` + 5 `1.0.0-beta` (B1–B5) + 1 `1.0.0` = **9 issues**
- `php-arazzo.github.io`: 3 `1.0.0-alpha` + 2 `1.0.0-beta` + 1 `1.0.0` = **6 issues**

- [ ] **Step 2: Run `seed-issues.mjs` and verify exact issue counts per repo and milestone**

Run:
```bash
GH_TOKEN=$(gh auth token) node "/Users/mohammedalama/Library/Application Support/orca/agy-sessions/ca534bf3791195ff70973440ee4142d4/brain/2c5e6759-3012-4f3b-ad9e-5fd0da2536d6/scratch/seed-issues.mjs"
```
Expected: Summary table confirms 11 (`symfony-arazzo`), 11 (`magento2-arazzo`), 8 (`drupal-arazzo`), 9 (`laravel-arazzo`), and 6 new milestone issues (`php-arazzo.github.io`) with zero duplicates on a second dry/idempotent check.

---

## Phase 4: `php-arazzo-docs` Redesign & Org Profile Sync

### Task 7: Update `php-arazzo-docs` Docusaurus config, redirects, sidebar, linter, and E2E page list

**Files:**
- Modify: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/package.json`
- Modify: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docusaurus.config.js`
- Modify: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/sidebars.js`
- Modify: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/scripts/docs-lint.mjs`
- Modify: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/e2e/docs.spec.js`

- [ ] **Step 1: Install `@docusaurus/plugin-client-redirects` matching Docusaurus 3.10.2**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website && npm install @docusaurus/plugin-client-redirects@3.10.2
```
Expected: Added to `package.json` and `package-lock.json` cleanly.

- [ ] **Step 2: Update `docusaurus.config.js`**

Apply these changes to `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docusaurus.config.js`:
1. Add `https://github.com/PHP-Arazzo/drupal-arazzo`, `https://github.com/PHP-Arazzo/symfony-arazzo`, `https://github.com/PHP-Arazzo/magento2-arazzo` to `SITE_JSON_LD` `sameAs`, and add Drupal, Symfony, Magento 2 to `keywords` and `description`.
2. Add `@docusaurus/plugin-client-redirects` to `plugins` mapping:
   - `/packages/laravel/installation-and-config` → `/integrations/laravel/installation-and-config`
   - `/packages/laravel/quickstart` → `/integrations/laravel/quickstart`
   - `/packages/laravel/durable-queues-and-webhooks` → `/integrations/laravel/durable-queues-and-webhooks`
   - `/packages/laravel/architecture` → `/integrations/laravel/architecture-and-cli`
3. Remove `laravel-arazzo` from the `Packages` navbar dropdown and add a dedicated `Integrations` navbar dropdown:
   - `Bridge Parity & Milestones` (`/integrations/overview`)
   - `Laravel (laravel-arazzo)` (`/integrations/laravel/quickstart`)
   - `Drupal (drupal-arazzo)` (`/integrations/drupal/quickstart`)
   - `Symfony (symfony-arazzo — Planned)` (`/integrations/symfony/installation-and-config`)
   - `Magento 2 (magento2-arazzo — Planned)` (`/integrations/magento2/installation-and-config`)
4. Fix footer package link `alama/laravel-arazzo` → `php-arazzo/laravel-arazzo` (`/integrations/laravel/quickstart`) and add links to `drupal-arazzo`, `symfony-arazzo`, `magento2-arazzo` (or an `Integrations` footer column).

- [ ] **Step 3: Update `sidebars.js` and `scripts/docs-lint.mjs`**

In `website/sidebars.js`, replace the `laravel-arazzo` category with an `Integrations` category containing `integrations/overview` plus four sub-categories (`laravel-arazzo`, `drupal-arazzo`, `symfony-arazzo`, `magento2-arazzo`), each listing the 4 uniform pages (`installation-and-config`, `quickstart`, `durable-queues-and-webhooks`, `architecture-and-cli`).

In `website/scripts/docs-lint.mjs`, replace the hardcoded `'version-1.0.0-alpha.1'` with dynamic resolution from `website/versions.json`:

```js
const versions = JSON.parse(fs.readFileSync(path.join(WEBSITE_DIR, 'versions.json'), 'utf8'));
const LATEST_VERSION = versions[0];
const VERSIONED_DIR = path.join(WEBSITE_DIR, 'versioned_docs', `version-${LATEST_VERSION}`);
```

- [ ] **Step 4: Update `website/e2e/docs.spec.js`**

Update `ALL_DOC_PAGES` (and `MERMAID_PAGES` if `architecture-and-cli` contains Mermaid diagrams) to replace `/packages/laravel/*` with `/integrations/overview`, `/integrations/laravel/*`, `/integrations/drupal/*`, `/integrations/symfony/*`, and `/integrations/magento2/*`, and add a redirect check verifying `/packages/laravel/quickstart` resolves cleanly.

---

### Task 8: Author `integrations/overview.md`, migrate/fix `integrations/laravel/*`, and update `overview.md` + `versioning.md`

**Files:**
- Create: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/integrations/overview.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/integrations/laravel/installation-and-config.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/integrations/laravel/quickstart.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/integrations/laravel/durable-queues-and-webhooks.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/integrations/laravel/architecture-and-cli.md`
- Delete: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/packages/laravel/` (after migrating all 4 files)
- Modify: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/overview.md`
- Modify: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/versioning.md`

- [ ] **Step 1: Write `website/docs/integrations/overview.md`**

Author with `diataxis: reference`, strict ASD-STE100 prose, covering:
- Live Bridge Status & Milestone Matrix (`laravel-arazzo`: `1.0.0-alpha.1` Active; `drupal-arazzo`: `1.0.0-alpha.1` Active; `symfony-arazzo`: `1.0.0-alpha` Planned/Skeleton; `magento2-arazzo`: `1.0.0-alpha` Planned/Skeleton) with direct GitHub links.
- Core Milestone → Bridge Milestone mapping (`1.0.0-alpha`, `1.0.0-beta` M#6 `#642`–`#700`, `1.0.0`).
- Framework-native port mapping table (DI, DB, Hot State, Locks, Queues, Events/HTTP/Clock, CLI, Webhook Auth).
- Shared standard configuration keys table.

- [ ] **Step 2: Migrate and fix `laravel-arazzo` docs under `website/docs/integrations/laravel/`**

Move the four existing pages to `website/docs/integrations/laravel/` (renaming `architecture.md` → `architecture-and-cli.md`), update internal relative links, add the `Alpha (1.0.0-alpha.1)` status banner, fix every occurrence of `alama/laravel-arazzo` → `php-arazzo/laravel-arazzo`, `Alama\Arazzo\Laravel\` → `PHPArazzo\Laravel\`, and `2.0.0-alpha.1` → `1.0.0-alpha.1`, and document the upcoming Artisan CLI parity issue in `architecture-and-cli.md`. Remove the old `website/docs/packages/laravel/` directory.

- [ ] **Step 3: Update `website/docs/overview.md` and `website/docs/versioning.md`**

- `overview.md`: Update the C4 Mermaid diagram to show the `Framework Integrations` subgraph (`laravel-arazzo`, `drupal-arazzo`, `symfony-arazzo`, `magento2-arazzo`) connecting to `arazzo-core`, fix `Alama\Arazzo\Laravel\` → `PHPArazzo\Laravel\`, and link to `/integrations/overview`.
- `versioning.md`: Expand the Release Matrix to cover Core Monorepo + all 4 lockstep bridges (`1.0.0-alpha.1` for Laravel & Drupal; `1.0.0-alpha` planned for Symfony & Magento 2), fix `alama/laravel-arazzo` → `php-arazzo/laravel-arazzo`, and keep ASD-STE100 compliant.

---

### Task 9: Author `integrations/drupal/*`, `integrations/symfony/*`, and `integrations/magento2/*`

**Files:**
- Create: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/integrations/drupal/{installation-and-config,quickstart,durable-queues-and-webhooks,architecture-and-cli}.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/integrations/symfony/{installation-and-config,quickstart,durable-queues-and-webhooks,architecture-and-cli}.md`
- Create: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/docs/integrations/magento2/{installation-and-config,quickstart,durable-queues-and-webhooks,architecture-and-cli}.md`

- [ ] **Step 1: Author the 4 active `drupal-arazzo` pages**

Grounded directly in `/Users/mohammedalama/Code/PHPArazzo/drupal-arazzo/SPEC.md`, `README.md`, `module/arazzo.services.yml`, and `module/src/Commands/*`:
- `installation-and-config.md` (`diataxis: reference`): `php-arazzo/drupal-arazzo`, PHP `^8.4`, Drupal `^11.1`, Drush `^13`, zero contrib deps, `arazzo.settings.yml` keys, 6 `arazzo_*` tables + `arazzo_definition` config entity, `1.0.0-alpha.1` banner.
- `quickstart.md` (`diataxis: tutorial`): Install package, enable module (`drush en arazzo`), run `drush arazzo:validate` and `drush arazzo:run`.
- `durable-queues-and-webhooks.md` (`diataxis: how-to`): `DrupalQueueDriver`, `arazzo_delayed_jobs` + `hook_cron` promotion (`DelayedJobPromoter`, `ArazzoQueueWorker`, `GarbageCollector`), `DrupalLockManager` lease table, and note that webhook HTTP endpoints land in `1.0.0-beta` (`arazzo.routing.yml` + `_permission`).
- `architecture-and-cli.md` (`diataxis: explanation`): Library (`PHPArazzo\Drupal\`) vs thin module (`Drupal\arazzo\`) split, `ArazzoWiring` Mermaid diagram, testable seam contracts (`ArazzoDatabase`, `ArazzoQueue`), and all 5 Drush 13 commands delegating to core CLI.

- [ ] **Step 2: Author the 4 planned/skeleton `symfony-arazzo` pages**

Every page carries a clear `> [!NOTE]` banner stating **Status: Skeleton / Planned (`1.0.0-alpha`)** with direct links to `PHP-Arazzo/symfony-arazzo` and its `1.0.0-alpha` milestone tracker, documenting the planned Symfony Bundle (`PHPArazzo\Symfony\PHPArazzoBundle`), Doctrine DBAL + `symfony/cache` + `symfony/lock` + `symfony/messenger`, `bin/console arazzo:*`, and `security.yaml` webhook firewall design. Strictly ASD-STE100 compliant.

- [ ] **Step 3: Author the 4 planned/skeleton `magento2-arazzo` pages**

Every page carries a clear `> [!NOTE]` banner stating **Status: Skeleton / Planned (`1.0.0-alpha`)** with direct links to `PHP-Arazzo/magento2-arazzo` and its `1.0.0-alpha` milestone tracker, documenting the planned Magento 2.4.8+ module (`PHPArazzo_Arazzo`, `PHPArazzo\Magento2\`), `etc/db_schema.xml` + `etc/di.xml` + `etc/config.xml`, MessageQueue + `crontab.xml` promoter, `bin/magento arazzo:*`, and `webapi.xml` + `acl.xml` webhook auth design. Strictly ASD-STE100 compliant.

---

### Task 10: Cut `1.0.0-alpha.2` Docusaurus snapshot, run full verification gates, commit & push

**Files:**
- Modify: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/versions.json`
- Create: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/versioned_docs/version-1.0.0-alpha.2/`
- Create: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/versioned_sidebars/version-1.0.0-alpha.2-sidebars.json`
- Regenerate: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website/static/llms.txt` & `llms-full.txt`

- [ ] **Step 1: Cut Docusaurus `1.0.0-alpha.2` version snapshot**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website && npm run docusaurus -- docs:version 1.0.0-alpha.2
```
Expected: Creates `versioned_docs/version-1.0.0-alpha.2/`, `versioned_sidebars/version-1.0.0-alpha.2-sidebars.json`, and prepends `"1.0.0-alpha.2"` to `versions.json`.

- [ ] **Step 2: Run `docs:lint`, `docs:geo`, and `build`**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website \
  && npm run docs:lint \
  && npm run docs:geo \
  && npm run build
```
Expected: `docs:lint` exits 0 with 0 STE/Diátaxis/parity errors; `docs:geo` regenerates `llms.txt` / `llms-full.txt`; `docusaurus build` succeeds with 0 broken links and 0 broken anchors. (If `docs:lint` flags any STE prose issue, fix in both `docs/` and `versioned_docs/version-1.0.0-alpha.2/` and re-run.)

- [ ] **Step 3: Run Playwright E2E suite**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs/website && npm run test:e2e
```
Expected: All Playwright tests pass.

- [ ] **Step 4: Commit and push `php-arazzo-docs`**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/php-arazzo-docs \
  && git add . \
  && git commit -m "docs: add Integrations hub, Bridge Parity Matrix, Drupal/Symfony/Magento2 docs, and 1.0.0-alpha.2 snapshot" \
  && git push origin main
```
Expected: Pushed cleanly to `PHP-Arazzo/php-arazzo.github.io`.

---

### Task 11: Sync `PHP-Arazzo/.github` organization profile README

**Files:**
- Modify: `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-github/profile/README.md`

- [ ] **Step 1: Update `profile/README.md`**

In `/Users/mohammedalama/Code/PHPArazzo/php-arazzo-github/profile/README.md`:
- Replace `https://github.com/Mohammed-Alama/php-arazzo` with `https://github.com/PHP-Arazzo/php-arazzo`.
- List all four official framework bridges (`laravel-arazzo`, `drupal-arazzo`, `symfony-arazzo`, `magento2-arazzo`) with status (`Alpha` vs `Planned`) and link to `https://php-arazzo.github.io/integrations/overview`.

- [ ] **Step 2: Verify diff, commit, and push `PHP-Arazzo/.github`**

Run:
```bash
cd /Users/mohammedalama/Code/PHPArazzo/php-arazzo-github \
  && git diff profile/README.md \
  && git add profile/README.md \
  && git commit -m "docs: update org profile with core org URL and all 4 framework bridges" \
  && git push origin main
```
Expected: Pushed cleanly to `PHP-Arazzo/.github`.

---

## Plan Self-Review

1. **Spec coverage:**
   - Spec §2 (Milestone map, version normalization, config keys, port mapping) → Tasks 1, 2, 3, 4, 5, 6, 8.
   - Spec §3 (Symfony & Magento 2 skeletons, pre-Packagist CI, existing bridge alignment, Dec 9 superseding note) → Tasks 1, 2, 3, 4.
   - Spec §4 (Labels, 3 lockstep milestones, `.github/ISSUE_TEMPLATE/`, 45 seeded cross-linked issues) → Tasks 1–6.
   - Spec §5 (`Integrations` hub, redirects, Laravel drift fixes, Drupal/Symfony/Magento 2 4-page docs, `1.0.0-alpha.2` snapshot, `docs:lint`/`docs:geo`/`build`/`test:e2e`, `PHP-Arazzo/.github` sync) → Tasks 7–11.
2. **Placeholder scan:** Zero TBD/TODOs; full starter code, XML manifests, CI workflows, issue templates, and exact commands included.
3. **Type & identifier consistency:**
   - `PHPArazzo\Symfony\PHPArazzoBundle` (`php_arazzo`, `symfony:arazzo:state:`) consistent across `composer.json`, `src/PHPArazzoBundle.php`, `config/services.php`, `tests/BundleTest.php`.
   - `PHPArazzo\Magento2\Module` (`PHPArazzo_Arazzo`, `magento:arazzo:state:`) consistent across `composer.json`, `registration.php`, `etc/*.xml`, `src/Module.php`, `tests/ModuleManifestTest.php`.
   - `php-arazzo/laravel-arazzo` (`PHPArazzo\Laravel\`, `1.0.0-alpha.1`) and `php-arazzo/drupal-arazzo` (`PHPArazzo\Drupal\`, `1.0.0-alpha.1`) consistent across bridge repos, milestones, and docs.
