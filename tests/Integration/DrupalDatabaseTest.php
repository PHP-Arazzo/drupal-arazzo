<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Integration;

use PHPArazzo\Drupal\Support\Database\DrupalDatabase;
use PHPArazzo\Drupal\Tests\Integration\Support\SqliteTestCase;
use PHPArazzo\Drupal\Tests\Support\FakeClock;

final class DrupalDatabaseTest extends SqliteTestCase {

  private DrupalDatabase $database;

  protected function setUp(): void {
    parent::setUp();
    $this->database = new DrupalDatabase($this->db);
    $this->db->schema()->createTable('widgets', [
      'description' => 'Test table',
      'fields' => [
        'id' => ['type' => 'serial', 'not null' => TRUE],
        'name' => ['type' => 'varchar', 'length' => 64, 'not null' => TRUE],
        'count' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
        'note' => ['type' => 'varchar', 'length' => 64],
      ],
      'primary key' => ['id'],
    ]);
  }

  public function testInsertSelectUpdateDelete(): void {
    $this->database->insert('widgets', ['name' => 'alpha', 'count' => 1]);
    $this->database->insert('widgets', ['name' => 'beta', 'count' => 5]);

    $rows = $this->database->select('widgets', [], 'name', 'ASC');
    self::assertCount(2, $rows);
    self::assertSame('alpha', $rows[0]['name']);

    $one = $this->database->selectOne('widgets', ['name' => 'beta']);
    self::assertNotNull($one);
    self::assertSame(5, (int) $one['count']);

    $updated = $this->database->update('widgets', ['count' => 9], ['name' => 'beta']);
    self::assertSame(1, $updated);
    $beta = $this->database->selectOne('widgets', ['name' => 'beta']);
    self::assertIsArray($beta);
    self::assertSame(9, (int) $beta['count']);

    $deleted = $this->database->delete('widgets', ['name' => 'alpha']);
    self::assertSame(1, $deleted);
    self::assertFalse($this->database->exists('widgets', ['name' => 'alpha']));
    self::assertTrue($this->database->exists('widgets', ['name' => 'beta']));
  }

  public function testInsertOrIgnore(): void {
    $this->db->schema()->createTable('uniq', [
      'description' => 'Unique test table',
      'fields' => [
        'k' => ['type' => 'varchar', 'length' => 32, 'not null' => TRUE],
        'v' => ['type' => 'int', 'not null' => TRUE],
      ],
      'primary key' => ['k'],
    ]);

    self::assertTrue($this->database->insertOrIgnore('uniq', ['k' => 'a', 'v' => 1]));
    self::assertFalse($this->database->insertOrIgnore('uniq', ['k' => 'a', 'v' => 2]));
    $row = $this->database->selectOne('uniq', ['k' => 'a']);
    self::assertIsArray($row);
    self::assertSame(1, (int) $row['v']);
  }

  public function testOperatorsAndNullConditions(): void {
    $this->database->insert('widgets', ['name' => 'a', 'count' => 1]);
    $this->database->insert('widgets', ['name' => 'b', 'count' => 10]);
    $this->database->insert('widgets', ['name' => 'c', 'count' => 20, 'note' => 'x']);

    $gt = $this->database->select('widgets', ['count' => ['>=', 10]]);
    self::assertCount(2, $gt);

    $in = $this->database->select('widgets', ['name' => ['IN', ['a', 'c']]]);
    self::assertCount(2, $in);

    $nulls = $this->database->select('widgets', ['note' => NULL]);
    self::assertCount(2, $nulls);

    $notNull = $this->database->select('widgets', ['note' => ['IS NOT NULL']]);
    self::assertCount(1, $notNull);
  }

  public function testLimitAndOrdering(): void {
    foreach ([3, 1, 2] as $n) {
      $this->database->insert('widgets', ['name' => 'w' . $n, 'count' => $n]);
    }

    $rows = $this->database->select('widgets', [], 'count', 'DESC', 2);
    self::assertSame([3, 2], array_map(static fn (array $r): int => (int) $r['count'], $rows));
  }

}
