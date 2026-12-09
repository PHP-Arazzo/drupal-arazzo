<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Integration;

use PHPArazzo\Drupal\Queue\DelayedJobPromoter;
use PHPArazzo\Drupal\Queue\DrupalQueueDriver;
use PHPArazzo\Drupal\Queue\ResumeCorrelationJob;
use PHPArazzo\Drupal\Support\Database\DrupalDatabase;
use PHPArazzo\Drupal\Tests\Integration\Support\SqliteTestCase;
use PHPArazzo\Drupal\Tests\Support\FakeClock;
use PHPArazzo\Drupal\Tests\Support\FakeQueue;

final class DrupalQueueDriverSqliteTest extends SqliteTestCase {

  private FakeClock $clock;
  private FakeQueue $queue;
  private DrupalDatabase $dbAdapter;

  protected function setUp(): void {
    parent::setUp();
    $this->clock = new FakeClock();
    $this->queue = new FakeQueue();
    $this->dbAdapter = new DrupalDatabase($this->db);
  }

  private function driver(): DrupalQueueDriver {
    return new DrupalQueueDriver($this->dbAdapter, $this->queue, $this->clock, 'arazzo_async');
  }

  public function testImmediateDispatchPushesPayload(): void {
    $job = new ResumeCorrelationJob('corr-1', ['status' => 200]);
    $this->driver()->dispatch($job);

    $items = $this->queue->all('arazzo_async');
    self::assertCount(1, $items);
    self::assertEquals($job, unserialize($items[0]));
    self::assertCount(0, $this->db->select('arazzo_delayed_jobs', 'd')->fields('d', ['id'])->execute()?->fetchAll() ?? []);
  }

  public function testDelayedDispatchWritesRowThenPromoterMovesIt(): void {
    $job = new ResumeCorrelationJob('corr-delayed', ['status' => 202]);
    $this->driver()->dispatch($job, 60);

    // Not yet in the queue; row sits in delayed table.
    self::assertCount(0, $this->queue->all('arazzo_async'));
    $row = $this->db->select('arazzo_delayed_jobs', 'd')
      ->fields('d', ['run_at', 'queue_name'])
      ->execute()?->fetchAssoc();
    self::assertIsArray($row);
    self::assertSame($this->clock->now()->format('U') + 60, (int) $row['run_at']);
    self::assertSame('arazzo_async', $row['queue_name']);

    // Not due yet.
    $promoter = new DelayedJobPromoter($this->dbAdapter, $this->queue, $this->clock);
    self::assertSame(0, $promoter->promote());

    // Due after advancing the clock.
    $this->clock->advance(61);
    self::assertSame(1, $promoter->promote());
    self::assertCount(1, $this->queue->all('arazzo_async'));
    self::assertEquals($job, unserialize($this->queue->all('arazzo_async')[0]));
    self::assertCount(0, $this->db->select('arazzo_delayed_jobs', 'd')->fields('d', ['id'])->execute()?->fetchAll() ?? []);
  }

}
