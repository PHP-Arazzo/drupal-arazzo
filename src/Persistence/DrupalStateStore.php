<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Persistence;

use Alama\Arazzo\Runtime\State\Interfaces\StateStoreInterface;
use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use Psr\Clock\ClockInterface;

/**
 * DB-backed hot state store with TTL, replacing the Redis hot state store
 * used by the Laravel bridge. Rows expire via `expires_at` and are removed
 * by {@see \PHPArazzo\Drupal\Queue\GarbageCollector}.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class DrupalStateStore implements StateStoreInterface
{
  public function __construct(
    private readonly ArazzoDatabase $db,
    private readonly ClockInterface $clock,
    private readonly int $defaultTtlSeconds = 86400,
  ) {}

  /**
   * @param  array<string, mixed>  $state
   */
  public function save(string $executionId, array $state, ?int $ttlSeconds = NULL): void
  {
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
   * @return array<string, mixed>|null
   */
  public function load(string $executionId): ?array
  {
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

  public function delete(string $executionId): void
  {
    $this->db->delete('arazzo_execution_state', ['execution_id' => $executionId]);
  }

  /**
   * @param  array<string, mixed>  $state
   */
  private function encode(array $state): string
  {
    return (string) json_encode($state);
  }

  private function now(): int
  {
    return (int) $this->clock->now()->format('U');
  }
}
