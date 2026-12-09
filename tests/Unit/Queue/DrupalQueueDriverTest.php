<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Unit\Queue;

use PHPArazzo\Drupal\Queue\DelayedJobPromoter;
use PHPArazzo\Drupal\Queue\DrupalQueueDriver;
use PHPArazzo\Drupal\Queue\GarbageCollector;
use PHPArazzo\Drupal\Queue\ResumeCorrelationJob;
use PHPArazzo\Drupal\Tests\Support\FakeClock;
use PHPArazzo\Drupal\Tests\Support\FakeQueue;
use PHPArazzo\Drupal\Tests\Support\InMemoryDatabase;
use PHPUnit\Framework\TestCase;
use stdClass;

final class DrupalQueueDriverTest extends TestCase
{
  private InMemoryDatabase $db;

  private FakeQueue $queue;

  private FakeClock $clock;

  private DrupalQueueDriver $driver;

  private DelayedJobPromoter $promoter;

  private GarbageCollector $gc;

  protected function setUp(): void
  {
    $this->db = new InMemoryDatabase();
    $this->queue = new FakeQueue();
    $this->clock = new FakeClock();
    $this->driver = new DrupalQueueDriver($this->db, $this->queue, $this->clock);
    $this->promoter = new DelayedJobPromoter($this->db, $this->queue, $this->clock);
    $this->gc = new GarbageCollector($this->db, $this->clock);
  }

  public function testImmediateDispatchPushesToQueue(): void
  {
    $job = new ResumeCorrelationJob('corr-1', ['ok' => true]);
    $this->driver->dispatch($job);

    $items = $this->queue->all('arazzo_async');
    self::assertCount(1, $items);
    self::assertEquals($job, unserialize($items[0]));
    self::assertCount(0, $this->db->tables['arazzo_delayed_jobs'] ?? []);
  }

  public function testDelayedDispatchWritesDelayedJobsRow(): void
  {
    $job = new stdClass();
    $job->type = 'step';
    $this->driver->dispatch($job, 60);

    self::assertCount(0, $this->queue->all('arazzo_async'));
    $rows = $this->db->tables['arazzo_delayed_jobs'];
    self::assertCount(1, $rows);
    self::assertSame($this->clock->now()->getTimestamp() + 60, (int) $rows[0]['run_at']);
  }

  public function testPromoterMovesDueJobsOnly(): void
  {
    $this->driver->dispatch(new stdClass(), 30);
    $this->driver->dispatch(new stdClass(), 300);

    $this->clock->advance(31);
    self::assertSame(1, $this->promoter->promote());
    self::assertCount(1, $this->queue->all('arazzo_async'));
    self::assertCount(1, $this->db->tables['arazzo_delayed_jobs']);
  }

  public function testGarbageCollectorRemovesExpiredRowsOnly(): void
  {
    $this->db->insert('arazzo_execution_state', [
      'execution_id' => 'old',
      'state' => '{}',
      'expires_at' => $this->clock->now()->getTimestamp() - 1,
      'updated_at' => 0,
    ]);
    $this->db->insert('arazzo_execution_state', [
      'execution_id' => 'new',
      'state' => '{}',
      'expires_at' => $this->clock->now()->getTimestamp() + 1000,
      'updated_at' => 0,
    ]);
    $this->db->insert('arazzo_locks', [
      'name' => 'stale',
      'owner_token' => 'x',
      'expires_at' => $this->clock->now()->getTimestamp() - 1,
    ]);
    $this->db->insert('arazzo_pending_correlations', [
      'correlation_id' => 'exp',
      'execution_id' => 'e',
      'step_id' => 's',
      'channel_path' => '/c',
      'expires_at' => $this->clock->now()->getTimestamp() - 1,
      'created_at' => 0,
    ]);
    $this->db->insert('arazzo_pending_correlations', [
      'correlation_id' => 'forever',
      'execution_id' => 'e',
      'step_id' => 's',
      'channel_path' => '/c',
      'expires_at' => NULL,
      'created_at' => 0,
    ]);

    self::assertSame(1, $this->gc->collectExpiredState());
    self::assertSame(1, $this->gc->collectExpiredLocks());
    self::assertSame(1, $this->gc->collectExpiredCorrelations());

    self::assertNotNull($this->db->selectOne('arazzo_execution_state', ['execution_id' => 'new']));
    self::assertNotNull($this->db->selectOne('arazzo_pending_correlations', ['correlation_id' => 'forever']));
  }
}
