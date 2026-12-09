<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Support\Queue;

/**
 * Minimal queue seam: push an opaque payload onto a named queue.
 *
 * Production uses Drupal's Queue API; tests use an in-memory fake.
 */
interface ArazzoQueue {

  /**
   * Pushes a serialized payload onto the named queue.
   *
   * @param string $queueName
   *   Queue machine name.
   * @param string $payload
   *   Opaque payload string (typically a serialized job DTO).
   */
  public function push(string $queueName, string $payload): void;

}
