<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Support;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

final class FakeClock implements ClockInterface
{
  private DateTimeImmutable $now;

  public function __construct(int $timestamp = 1_700_000_000)
  {
    $this->now = (new DateTimeImmutable())->setTimestamp($timestamp);
  }

  public function now(): DateTimeImmutable
  {
    return $this->now;
  }

  public function advance(int $seconds): void
  {
    $this->now = $this->now->modify("+{$seconds} seconds");
  }

  public function set(int $timestamp): void
  {
    $this->now = (new DateTimeImmutable())->setTimestamp($timestamp);
  }
}
