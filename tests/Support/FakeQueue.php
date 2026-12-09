<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Support;

use PHPArazzo\Drupal\Support\Queue\ArazzoQueue;

final class FakeQueue implements ArazzoQueue
{
  /** @var array<string, list<string>> */
  public array $items = [];

  public function push(string $queueName, string $payload): void
  {
    $this->items[$queueName][] = $payload;
  }

  /** @return list<string> */
  public function all(string $queueName): array
  {
    return $this->items[$queueName] ?? [];
  }
}
