<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Queue;

use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use PHPArazzo\Drupal\Support\Queue\ArazzoQueue;
use Psr\Clock\ClockInterface;

/**
 * Promotes due arazzo_delayed_jobs rows into the Drupal queue.
 *
 * Push-then-delete gives at-least-once delivery: a crash between push and
 * delete can duplicate a job, never lose one.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class DelayedJobPromoter {

  public function __construct(
    private readonly ArazzoDatabase $db,
    private readonly ArazzoQueue $queue,
    private readonly ClockInterface $clock,
  ) {}

  /**
   * Promotes due delayed jobs into the Drupal queue.
   *
   * @param int $limit
   *   Maximum number of rows to promote per call.
   *
   * @return int
   *   Number of jobs promoted.
   */
  public function promote(int $limit = 100): int {
    $now = $this->now();
    $rows = $this->db->select(
      'arazzo_delayed_jobs',
      ['run_at' => ['<=', $now]],
      'run_at',
      'ASC',
      $limit,
    );

    $promoted = 0;
    foreach ($rows as $row) {
      $this->queue->push((string) $row['queue_name'], (string) $row['payload']);
      $this->db->delete('arazzo_delayed_jobs', ['id' => $row['id']]);
      $promoted++;
    }

    return $promoted;
  }

  /**
   * Returns the current Unix timestamp.
   *
   * @return int
   *   Current time as Unix timestamp.
   */
  private function now(): int {
    return (int) $this->clock->now()->format('U');
  }

}
