<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Queue;

use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use Psr\Clock\ClockInterface;

/**
 * Cron garbage collection for TTL-bearing Arazzo tables:
 * expired hot state, stale locks, expired pending correlations.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class GarbageCollector
{
  public function __construct(
    private readonly ArazzoDatabase $db,
    private readonly ClockInterface $clock,
  ) {}

  public function collectExpiredState(): int
  {
    return $this->db->delete('arazzo_execution_state', [
      'expires_at' => ['<=', $this->now()],
    ]);
  }

  public function collectExpiredLocks(): int
  {
    return $this->db->delete('arazzo_locks', [
      'expires_at' => ['<=', $this->now()],
    ]);
  }

  public function collectExpiredCorrelations(): int
  {
    // Rows with NULL expires_at never match the <= condition.
    return $this->db->delete('arazzo_pending_correlations', [
      'expires_at' => ['<=', $this->now()],
    ]);
  }

  private function now(): int
  {
    return (int) $this->clock->now()->format('U');
  }
}
