<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Integration;

use PHPArazzo\Drupal\Lock\DrupalLockManager;
use PHPArazzo\Drupal\Lock\LockAcquisitionException;
use PHPArazzo\Drupal\Support\Database\DrupalDatabase;
use PHPArazzo\Drupal\Tests\Integration\Support\SqliteTestCase;
use PHPArazzo\Drupal\Tests\Support\FakeClock;

final class DrupalLockManagerSqliteTest extends SqliteTestCase {

  private FakeClock $clock;

  protected function setUp(): void {
    parent::setUp();
    $this->clock = new FakeClock();
  }

  private function manager(): DrupalLockManager {
    return new DrupalLockManager(new DrupalDatabase($this->db), $this->clock);
  }

  public function testAcquireRunsCallbackAndReleases(): void {
    $manager = $this->manager();

    $result = $manager->acquire('wf:exec-1', 60, static fn (): string => 'done');
    self::assertSame('done', $result);

    // Lock row deleted after release.
    self::assertSame(
      0,
      (int) ($this->db->select('arazzo_locks', 'l')->fields('l', ['name'])->countQuery()->execute()?->fetchField() ?? -1),
    );
  }

  public function testTryAcquireMutualExclusion(): void {
    $a = $this->manager();
    $b = $this->manager();

    self::assertTrue($a->tryAcquire('key', 60));
    self::assertFalse($b->tryAcquire('key', 60));

    $a->release('key');
    self::assertTrue($b->tryAcquire('key', 60));
  }

  public function testExpiredLeaseCanBeStolen(): void {
    $a = $this->manager();
    $b = $this->manager();

    self::assertTrue($a->tryAcquire('key', 10));
    $this->clock->advance(11);
    self::assertTrue($b->tryAcquire('key', 60));

    // Original owner's release must not delete the stolen lock (owner-token
    // check), and a third manager still cannot acquire it.
    $a->release('key');
    $c = $this->manager();
    self::assertFalse($c->tryAcquire('key', 60));
  }

  public function testAcquireBlocksThenThrows(): void {
    $a = $this->manager();
    $b = $this->manager();

    $a->tryAcquire('held', 300);

    $this->expectException(LockAcquisitionException::class);
    // BLOCK_TIMEOUT_SECONDS is 5s; ttl 300 keeps it held.
    $b->acquire('held', 60, static fn () => NULL);
  }

}
