<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Persistence;

use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Append-only event ledger writing to arazzo_events.
 *
 * Event append failures are logged, never fatal — mirrors the Laravel
 * bridge's DatabaseEventLedger.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class DrupalEventLedger {

  public function __construct(
    private readonly ArazzoDatabase $db,
    private readonly ClockInterface $clock,
    private readonly ?LoggerInterface $logger = NULL,
  ) {}

  /**
   * Appends an event to the ledger.
   *
   * @param string $executionId
   *   Execution the event belongs to.
   * @param string $eventType
   *   Event type discriminator.
   * @param array<string, mixed> $payload
   *   Event payload, JSON-encoded for storage.
   */
  public function append(string $executionId, string $eventType, array $payload): void {
    try {
      $this->db->insert('arazzo_events', [
        'execution_id' => $executionId,
        'event_type' => $eventType,
        'payload' => (string) json_encode($payload, JSON_THROW_ON_ERROR),
        'created_at' => $this->now(),
      ]);
    }
    catch (\Throwable $e) {
      $this->logger?->warning("Failed to append event '{$eventType}' for execution '{$executionId}': {$e->getMessage()}");
    }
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
