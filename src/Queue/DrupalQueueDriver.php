<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Queue;

use Alama\Arazzo\Contracts\Interfaces\QueueDriverInterface;
use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use PHPArazzo\Drupal\Support\Queue\ArazzoQueue;
use Psr\Clock\ClockInterface;

/**
 * Queue driver backed by Drupal's Queue API plus a delayed-jobs table.
 *
 * Immediate dispatches go straight to the Drupal queue; delayed dispatches
 * land in arazzo_delayed_jobs (core queue has no native delay support) and
 * are promoted by {@see DelayedJobPromoter} on cron.
 *
 * Queue payloads are PHP-serialized job objects; the cron worker unserializes
 * and routes ExecuteStepJob / ResumeCorrelationJob to the AsyncRunner.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class DrupalQueueDriver implements QueueDriverInterface {

  public function __construct(
    private readonly ArazzoDatabase $db,
    private readonly ArazzoQueue $queue,
    private readonly ClockInterface $clock,
    private readonly string $queueName = 'arazzo_async',
  ) {}

  /**
   * {@inheritdoc}
   */
  public function dispatch(object $job, int $delaySeconds = 0): void {
    $payload = serialize($job);

    if ($delaySeconds > 0) {
      $now = $this->now();
      $this->db->insert('arazzo_delayed_jobs', [
        'queue_name' => $this->queueName,
        'payload' => $payload,
        'run_at' => $now + $delaySeconds,
        'attempts' => 0,
        'created_at' => $now,
      ]);

      return;
    }

    $this->queue->push($this->queueName, $payload);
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
