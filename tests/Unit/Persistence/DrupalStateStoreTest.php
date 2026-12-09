<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Unit\Persistence;

use PHPArazzo\Drupal\Persistence\DrupalStateStore;
use PHPArazzo\Drupal\Tests\Support\FakeClock;
use PHPArazzo\Drupal\Tests\Support\InMemoryDatabase;
use PHPUnit\Framework\TestCase;

final class DrupalStateStoreTest extends TestCase
{
  private InMemoryDatabase $db;

  private FakeClock $clock;

  private DrupalStateStore $store;

  protected function setUp(): void
  {
    $this->db = new InMemoryDatabase();
    $this->clock = new FakeClock();
    $this->store = new DrupalStateStore($this->db, $this->clock, 100);
  }

  public function testSaveLoadDelete(): void
  {
    $this->store->save('exec-1', ['step' => 'pending', 'n' => 1]);

    self::assertSame(['step' => 'pending', 'n' => 1], $this->store->load('exec-1'));

    $this->store->delete('exec-1');
    self::assertNull($this->store->load('exec-1'));
  }

  public function testLoadMissingReturnsNull(): void
  {
    self::assertNull($this->store->load('nope'));
  }

  public function testExpiredStateLoadsAsNull(): void
  {
    $this->store->save('exec-1', ['a' => 1], 10);
    $this->clock->advance(11);

    self::assertNull($this->store->load('exec-1'));
  }

  public function testDefaultTtlApplied(): void
  {
    $this->store->save('exec-1', ['a' => 1]);
    $row = $this->db->selectOne('arazzo_execution_state', ['execution_id' => 'exec-1']);

    self::assertSame($this->clock->now()->getTimestamp() + 100, (int) ($row['expires_at'] ?? 0));
  }

  public function testSaveOverwritesExisting(): void
  {
    $this->store->save('exec-1', ['v' => 1]);
    $this->store->save('exec-1', ['v' => 2]);

    self::assertSame(['v' => 2], $this->store->load('exec-1'));
    self::assertCount(1, $this->db->tables['arazzo_execution_state']);
  }
}
