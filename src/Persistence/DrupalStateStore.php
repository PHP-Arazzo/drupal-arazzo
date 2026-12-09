<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Persistence;

use Alama\Arazzo\Runtime\State\Interfaces\StateStoreInterface;
use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use Psr\Clock\ClockInterface;

/**
 * DB-backed hot state store with TTL.
 *
 * Replaces the Redis hot state store used by the Laravel bridge. Rows
 * expire via `expires_at` and are removed by
 * {@see \PHPArazzo\Drupal\Queue\GarbageCollector}.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class DrupalStateStore implements StateStoreInterface {

  public function __construct(
    private readonly ArazzoDatabase $db,
    private readonly ClockInterface $clock,
    private readonly int $defaultTtlSeconds = 86400,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function save(string $executionId, array $state, ?int $ttlSeconds = NULL): void {
    $now = $this->now();
    $ttl = $ttlSeconds ?? $this->defaultTtlSeconds;

    $this->db->insertOrIgnore('arazzo_execution_state', [
      'execution_id' => $executionId,
      'state' => $this->encode($state),
      'expires_at' => $now + $ttl,
      'updated_at' => $now,
    ]) || $this->db->update(
      'arazzo_execution_state',
      [
        'state' => $this->encode($state),
        'expires_at' => $now + $ttl,
        'updated_at' => $now,
      ],
      ['execution_id' => $executionId],
    );
  }

  /**
   * {@inheritdoc}
   */
  public function load(string $executionId): ?array {
    $row = $this->db->selectOne('arazzo_execution_state', ['execution_id' => $executionId]);
    if ($row === NULL) {
      return NULL;
    }

    // Treat expired rows as absent even before the GC cron removes them.
    if ((int) $row['expires_at'] <= $this->now()) {
      return NULL;
    }

    $decoded = json_decode((string) $row['state'], TRUE);

    return is_array($decoded) ? $decoded : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function delete(string $executionId): void {
    $this->db->delete('arazzo_execution_state', ['execution_id' => $executionId]);
  }

  /**
   * JSON-encodes a state payload for storage.
   *
   * @param array<string, mixed> $state
   *   State payload.
   *
   * @return string
   *   JSON-encoded state.
   */
  private function encode(array $state): string {
    return (string) json_encode($state);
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
