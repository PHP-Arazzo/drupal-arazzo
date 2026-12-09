<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Persistence;

use Alama\Arazzo\Contracts\Spec\Enum\ExecutionStatus;
use Alama\Arazzo\Contracts\Spec\PendingCorrelation;
use Alama\Arazzo\Runner\ExecutionStoreInterface;
use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use Psr\Clock\ClockInterface;

/**
 * Durable execution store: hot state, execution lifecycle, and pending
 * correlations in custom Drupal tables. Mirrors the Laravel bridge's
 * DatabaseExecutionStore composite.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class DrupalExecutionStore implements ExecutionStoreInterface
{
  private readonly DrupalStateStore $state;

  public function __construct(
    private readonly ArazzoDatabase $db,
    private readonly ClockInterface $clock,
    int $stateTtlSeconds = 86400,
  ) {
    $this->state = new DrupalStateStore($db, $clock, $stateTtlSeconds);
  }

  public function saveState(string $executionId, array $state, ?int $ttlSeconds = NULL): void
  {
    $this->state->save($executionId, $state, $ttlSeconds);
  }

  public function loadState(string $executionId): ?array
  {
    return $this->state->load($executionId);
  }

  public function deleteState(string $executionId): void
  {
    $this->state->delete($executionId);
  }

  public function markStarted(string $executionId, string $definitionId, string $workflowId): void
  {
    $this->db->insertOrIgnore('arazzo_executions', [
      'id' => $executionId,
      'definition_id' => $definitionId,
      'workflow_id' => $workflowId,
      'status' => ExecutionStatus::Running->value,
      'created_at' => $this->now(),
      'updated_at' => $this->now(),
      'completed_at' => NULL,
    ]);
  }

  public function markCompleted(string $executionId, ExecutionStatus $status): void
  {
    $this->db->update(
      'arazzo_executions',
      [
        'status' => $status->value,
        'completed_at' => $this->now(),
        'updated_at' => $this->now(),
      ],
      [
        'id' => $executionId,
        'status' => ExecutionStatus::Running->value,
      ],
    );
  }

  public function saveCorrelation(
    string $correlationId,
    string $executionId,
    string $stepId,
    string $channelPath,
    ?int $timeoutSeconds = NULL,
  ): void {
    $this->db->insertOrIgnore('arazzo_pending_correlations', [
      'correlation_id' => $correlationId,
      'execution_id' => $executionId,
      'step_id' => $stepId,
      'channel_path' => $channelPath,
      'expires_at' => $timeoutSeconds !== NULL ? $this->now() + $timeoutSeconds : NULL,
      'created_at' => $this->now(),
    ]);
  }

  public function findCorrelation(string $correlationId): ?PendingCorrelation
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

  public function consumeCorrelation(string $correlationId): void
  {
    $this->db->delete('arazzo_pending_correlations', [
      'correlation_id' => $correlationId,
    ]);
  }

  public function hasPendingCorrelations(string $executionId): bool
  {
    return $this->db->exists('arazzo_pending_correlations', [
      'execution_id' => $executionId,
    ]);
  }

  private function now(): int
  {
    return (int) $this->clock->now()->format('U');
  }
}
