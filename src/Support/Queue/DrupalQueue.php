<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Support\Queue;

use Drupal\Core\Queue\QueueFactory;

/**
 * ArazzoQueue implementation backed by Drupal's Queue API.
 */
final class DrupalQueue implements ArazzoQueue {

  public function __construct(
    private readonly QueueFactory $queueFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function push(string $queueName, string $payload): void {
    $this->queueFactory->get($queueName)->createItem($payload);
  }

}
