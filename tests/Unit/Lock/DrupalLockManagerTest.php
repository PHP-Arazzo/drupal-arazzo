<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Unit\Lock;

use PHPArazzo\Drupal\Lock\DrupalLockManager;
use PHPArazzo\Drupal\Lock\LockAcquisitionException;
use PHPArazzo\Drupal\Tests\Support\FakeClock;
use PHPArazzo\Drupal\Tests\Support\InMemoryDatabase;
use PHPUnit\Framework\TestCase;

final class DrupalLockManagerTest extends TestCase
{
  private InMemoryDatabase $db;

  private FakeClock $clock;

  private DrupalLockManager $locks;

  protected function setUp(): void
  {
    $this->db = new InMemoryDatabase();
    $this->clock = new FakeClock();
    $this->locks = new DrupalLockManager($this->db, $this->clock);
  }

  public function testTryAcquireAndRelease(): void
  {
    self::assertTrue($this->locks->tryAcquire('exec-1', 60));
    self::assertFalse($this->locks->tryAcquire('exec-1', 60));

    $this->locks->release('exec-1');
    self::assertTrue($this->locks->tryAcquire('exec-1', 60));
  }

  public function testDifferentKeysAreIndependent(): void
  {
    self::assertTrue($this->locks->tryAcquire('a', 60));
    self::assertTrue($this->locks->tryAcquire('b', 60));
  }

  public function testExpiredLockIsStolen(): void
  {
    self::assertTrue($this->locks->tryAcquire('exec-1', 10));
    $this->clock->advance(11);

    self::assertTrue($this->locks->tryAcquire('exec-1', 60));
  }

  public function testAcquireRunsCallbackAndReleases(): void
  {
    $result = $this->locks->acquire('exec-1', 60, function (): string {
      return 'done';
    });

    self::assertSame('done', $result);
    self::assertTrue($this->locks->tryAcquire('exec-1', 60));
  }

  public function testAcquireTimesOutOnHeldLock(): void
  {
    // Hold the lock via a second manager (simulating another process).
    $other = new DrupalLockManager($this->db, $this->clock);
    self::assertTrue($other->tryAcquire('exec-1', 300));

    $this->expectException(LockAcquisitionException::class);
    $this->locks->acquire('exec-1', 60, fn () => NULL);
  }

  public function testForeignReleaseIsNoOp(): void
  {
    $other = new DrupalLockManager($this->db, $this->clock);
    self::assertTrue($other->tryAcquire('exec-1', 60));

    // Releasing a key this process never acquired must not drop the lock.
    $this->locks->release('exec-1');
    self::assertFalse($this->locks->tryAcquire('exec-1', 60));
  }
}
