<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Queue;

use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use Psr\Clock\ClockInterface;

/**
 * Cron garbage collection for TTL-bearing Arazzo tables.
 *
 * Removes expired hot state, stale locks, and expired pending correlations.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class GarbageCollector {

  public function __construct(
    private readonly ArazzoDatabase $db,
    private readonly ClockInterface $clock,
  ) {}

  /**
   * Deletes expired hot-state rows.
   *
   * @return int
   *   Number of rows deleted.
   */
  public function collectExpiredState(): int {
    return $this->db->delete('arazzo_execution_state', [
      'expires_at' => ['<=', $this->now()],
    ]);
  }

  /**
   * Deletes expired lock rows.
   *
   * @return int
   *   Number of rows deleted.
   */
  public function collectExpiredLocks(): int {
    return $this->db->delete('arazzo_locks', [
      'expires_at' => ['<=', $this->now()],
    ]);
  }

  /**
   * Deletes expired pending-correlation rows.
   *
   * Rows with NULL expires_at never match the <= condition.
   *
   * @return int
   *   Number of rows deleted.
   */
  public function collectExpiredCorrelations(): int {
    // Rows with NULL expires_at never match the <= condition.
    return $this->db->delete('arazzo_pending_correlations', [
      'expires_at' => ['<=', $this->now()],
    ]);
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
