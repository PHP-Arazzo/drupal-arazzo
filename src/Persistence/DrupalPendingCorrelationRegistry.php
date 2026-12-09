<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Persistence;

use Alama\Arazzo\Contracts\Interfaces\PendingCorrelationRegistryInterface;
use Alama\Arazzo\Contracts\Spec\PendingCorrelation;
use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use Psr\Clock\ClockInterface;

/**
 * Pending AsyncAPI correlation registry backed by arazzo_pending_correlations.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class DrupalPendingCorrelationRegistry implements PendingCorrelationRegistryInterface
{
  public function __construct(
    private readonly ArazzoDatabase $db,
    private readonly ClockInterface $clock,
  ) {}

  public function create(string $correlationId, string $executionId, string $stepId, string $channelPath, ?int $timeoutSeconds = NULL): void
  {
    $this->db->insert('arazzo_pending_correlations', [
      'correlation_id' => $correlationId,
      'execution_id' => $executionId,
      'step_id' => $stepId,
      'channel_path' => $channelPath,
      'expires_at' => $timeoutSeconds !== NULL ? $this->now() + $timeoutSeconds : NULL,
      'created_at' => $this->now(),
    ]);
  }

  public function findByCorrelationId(string $correlationId): ?PendingCorrelation
  {
    $row = $this->db->selectOne('arazzo_pending_correlations', [
      'correlation_id' => $correlationId,
    ]);
    if ($row === NULL) {
      return NULL;
    }

    return new PendingCorrelation(
      correlationId: (string) $row['correlation_id'],
      executionId: (string) $row['execution_id'],
      stepId: (string) $row['step_id'],
      channelPath: (string) $row['channel_path'],
      expiresAt: $row['expires_at'] !== NULL
        ? (new \DateTimeImmutable())->setTimestamp((int) $row['expires_at'])
        : NULL,
    );
  }

  public function consume(string $correlationId): void
  {
    $this->db->delete('arazzo_pending_correlations', ['correlation_id' => $correlationId]);
  }

  public function existsForExecution(string $executionId): bool
  {
    return $this->db->exists('arazzo_pending_correlations', ['execution_id' => $executionId]);
  }

  private function now(): int
  {
    return (int) $this->clock->now()->format('U');
  }
}
