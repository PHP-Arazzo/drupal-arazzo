<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Support\Clock;

use Drupal\Component\Datetime\TimeInterface;
use Psr\Clock\ClockInterface;

/**
 * PSR-20 clock backed by Drupal's Time service.
 */
final class DrupalClock implements ClockInterface {

  public function __construct(
    private readonly TimeInterface $time,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function now(): \DateTimeImmutable {
    return \DateTimeImmutable::createFromFormat('U', (string) $this->time->getCurrentTime())
      ?: new \DateTimeImmutable();
  }

}
