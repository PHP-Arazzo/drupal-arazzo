<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Integration\Support;

use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Database;
use PHPUnit\Framework\TestCase;

/**
 * Base class for sqlite-backed integration tests.
 *
 * Boots a real Drupal sqlite Connection against an in-memory database and
 * creates the arazzo_* tables from hook_schema() — exercising the actual
 * DrupalDatabase SQL path without a full Drupal site bootstrap.
 */
abstract class SqliteTestCase extends TestCase {

  protected Connection $db;

  protected function setUp(): void {
    parent::setUp();

    $this->db = SqliteConnectionFactory::create();
    $this->createArazzoSchema();
  }

  protected function tearDown(): void {
    Database::closeConnection('default', 'arazzo_test');
    parent::tearDown();
  }

  private function createArazzoSchema(): void {
    static $schema = NULL;
    if ($schema === NULL) {
      require_once dirname(__DIR__, 3) . '/module/arazzo.module';
      $schema = arazzo_schema();
    }

    foreach ($schema as $table => $definition) {
      $this->db->schema()->createTable($table, $definition);
    }
  }

}
