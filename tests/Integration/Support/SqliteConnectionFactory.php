<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Integration\Support;

use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Database;

/**
 * Creates fresh in-memory sqlite Drupal connections for integration tests.
 */
final class SqliteConnectionFactory {

  private const KEY = 'arazzo_test';

  /**
   * Returns a fresh Connection backed by a new :memory: database.
   */
  public static function create(): Connection {
    self::loadSqliteDriver();

    Database::closeConnection('default', self::KEY);
    Database::addConnectionInfo(self::KEY, 'default', [
      'driver' => 'sqlite',
      'database' => ':memory:',
      'prefix' => '',
    ]);

    return Database::getConnection('default', self::KEY);
  }

  private static function loadSqliteDriver(): void {
    static $loaded = FALSE;
    if ($loaded) {
      return;
    }

    $dir = dirname(__DIR__, 3) . '/vendor/drupal/core/modules/sqlite/src/Driver/Database/sqlite';
    foreach (glob($dir . '/*.php') ?: [] as $file) {
      require_once $file;
    }

    $loaded = TRUE;
  }

}
