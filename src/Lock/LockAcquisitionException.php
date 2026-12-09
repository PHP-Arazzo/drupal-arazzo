<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Lock;

use RuntimeException;

/**
 * Thrown when a lock cannot be acquired within the block timeout.
 */
final class LockAcquisitionException extends RuntimeException
{
  public function __construct(string $key)
  {
    parent::__construct("Unable to acquire Arazzo lock '{$key}' within timeout.");
  }
}
