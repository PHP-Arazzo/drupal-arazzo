<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Lock;

use Alama\Arazzo\Contracts\Interfaces\LockManagerInterface;
use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use Psr\Clock\ClockInterface;
use Ramsey\Uuid\Uuid;

/**
 * Lease-lock manager backed by the arazzo_locks table.
 *
 * Acquire is a two-step atomic sequence: conditional UPDATE of expired rows,
 * then INSERT OR IGNORE; duplicate-key races resolve to "not acquired".
 * Each owner holds a random token; release only deletes rows still owned by
 * this process, mirroring LaravelRedisLockManager semantics.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class DrupalLockManager implements LockManagerInterface {
  /**
   * Lock key => owner token held by this process.
   *
   * @var array<string, string>
   */
  private array $owned = [];

  private const BLOCK_TIMEOUT_SECONDS = 5;

  private const RETRY_DELAY_US = 50_000;

  public function __construct(
    private readonly ArazzoDatabase $db,
    private readonly ClockInterface $clock,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function acquire(string $key, int $ttlSeconds, callable $callback): mixed {
    $deadline = microtime(TRUE) + self::BLOCK_TIMEOUT_SECONDS;

    while (!$this->tryAcquire($key, $ttlSeconds)) {
      if (microtime(TRUE) >= $deadline) {
        throw new LockAcquisitionException($key);
      }
      usleep(self::RETRY_DELAY_US);
    }

    try {
      return $callback();
    }
    finally {
      $this->release($key);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function tryAcquire(string $key, int $ttlSeconds): bool {
    $now = $this->now();
    $token = Uuid::uuid4()->toString();
    $expiresAt = $now + $ttlSeconds;

    // Steal expired leases atomically per row.
    $this->db->update(
      'arazzo_locks',
      ['owner_token' => $token, 'expires_at' => $expiresAt],
      ['name' => $key, 'expires_at' => ['<=', $now]],
    );

    // Claim a fresh row; fails silently when a live lock exists.
    $inserted = $this->db->insertOrIgnore('arazzo_locks', [
      'name' => $key,
      'owner_token' => $token,
      'expires_at' => $expiresAt,
    ]);

    if ($inserted) {
      $this->owned[$key] = $token;

      return TRUE;
    }

    // The UPDATE above may have stolen an expired row; claim only if the
    // stored token is ours.
    $row = $this->db->selectOne('arazzo_locks', ['name' => $key]);
    if ($row !== NULL && hash_equals((string) $row['owner_token'], $token)) {
      $this->owned[$key] = $token;

      return TRUE;
    }

    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function release(string $key): void {
    $token = $this->owned[$key] ?? NULL;
    unset($this->owned[$key]);

    if ($token === NULL) {
      // Best effort for foreign keys: without the owner token this is a no-op.
      return;
    }

    $this->db->delete('arazzo_locks', [
      'name' => $key,
      'owner_token' => $token,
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
