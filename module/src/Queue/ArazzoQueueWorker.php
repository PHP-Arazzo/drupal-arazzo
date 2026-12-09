<?php

declare(strict_types=1);

namespace Drupal\arazzo\Queue;

use Alama\Arazzo\Runner\AsyncRunnerInterface;
use Alama\Arazzo\Runner\Data\ExecuteStepJob;
use PHPArazzo\Drupal\Queue\ResumeCorrelationJob;
use Drupal\Core\Queue\QueueInterface;
use Psr\Log\LoggerInterface;

/**
 * Drains the arazzo_async queue.
 *
 * Unserializes job payloads written by DrupalQueueDriver /
 * DelayedJobPromoter and routes them to the AsyncRunner.
 *
 * @internal module-internal worker; not a public API.
 */
final class ArazzoQueueWorker {

  public function __construct(
    private readonly AsyncRunnerInterface $runner,
    private readonly QueueInterface $queue,
    private readonly int $batchSize = 25,
    private readonly ?LoggerInterface $logger = NULL,
  ) {}

  /**
   * Processes up to batchSize queue items.
   *
   * Stops early on the first failure (item released for retry).
   *
   * @return int
   *   Number of items processed.
   */
  public function process(): int {
    $processed = 0;

    while ($processed < $this->batchSize) {
      $item = $this->queue->claimItem();
      if (!$item instanceof \stdClass) {
        break;
      }

      try {
        $this->handle((string) $item->data);
        $this->queue->deleteItem($item);
        $processed++;
      }
      catch (\Throwable $e) {
        $this->queue->releaseItem($item);
        $this->logger?->error('Arazzo queue item failed: ' . $e->getMessage());
        break;
      }
    }

    return $processed;
  }

  /**
   * Routes a serialized job payload to the AsyncRunner.
   *
   * @param string $payload
   *   PHP-serialized job written by DrupalQueueDriver.
   */
  private function handle(string $payload): void {
    $job = unserialize($payload);

    match (TRUE) {
      $job instanceof ExecuteStepJob => $this->runner->handleStep($job),
      $job instanceof ResumeCorrelationJob => $this->runner->resumeCorrelation($job->correlationId, $job->response),
      default => throw new \UnexpectedValueException('Unknown Arazzo queue payload: ' . get_debug_type($job)),
    };
  }

}
