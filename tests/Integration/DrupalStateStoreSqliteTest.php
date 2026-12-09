<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Integration;

use PHPArazzo\Drupal\Persistence\DrupalStateStore;
use PHPArazzo\Drupal\Support\Database\DrupalDatabase;
use PHPArazzo\Drupal\Tests\Integration\Support\SqliteTestCase;
use PHPArazzo\Drupal\Tests\Support\FakeClock;

final class DrupalStateStoreSqliteTest extends SqliteTestCase {

  private FakeClock $clock;
  private DrupalStateStore $store;

  protected function setUp(): void {
    parent::setUp();
    $this->clock = new FakeClock();
    $this->store = new DrupalStateStore(new DrupalDatabase($this->db), $this->clock, 100);
  }

  public function testSaveLoadDelete(): void {
    self::assertNull($this->store->load('exec-1'));

    $this->store->save('exec-1', ['step' => 's1', 'done' => FALSE]);
    self::assertSame(['step' => 's1', 'done' => FALSE], $this->store->load('exec-1'));

    // Second save updates in place (insertOrIgnore + update path).
    $this->store->save('exec-1', ['step' => 's2']);
    self::assertSame(['step' => 's2'], $this->store->load('exec-1'));

    $this->store->delete('exec-1');
    self::assertNull($this->store->load('exec-1'));
  }

  public function testExpiredRowsTreatedAsAbsent(): void {
    $this->store->save('exec-2', ['x' => 1], 10);
    self::assertNotNull($this->store->load('exec-2'));

    $this->clock->advance(11);
    self::assertNull($this->store->load('exec-2'));
  }

  public function testGarbageCollectorRemovesExpired(): void {
    $collector = new \PHPArazzo\Drupal\Queue\GarbageCollector(new DrupalDatabase($this->db), $this->clock);

    $this->store->save('old', ['x' => 1], 5);
    $this->store->save('fresh', ['x' => 2], 500);
    $this->clock->advance(10);

    self::assertSame(1, $collector->collectExpiredState());
    self::assertNull($this->store->load('old'));
    self::assertNotNull($this->store->load('fresh'));
  }

}
