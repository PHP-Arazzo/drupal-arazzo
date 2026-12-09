<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Support;

use PHPArazzo\Drupal\Persistence\DefinitionStorage;

final class InMemoryDefinitionStorage implements DefinitionStorage
{
  /** @var array<string, array<string, mixed>> */
  private array $entities = [];

  public function exists(string $id): bool
  {
    return isset($this->entities[$id]);
  }

  public function loadRawDocument(string $id): ?string
  {
    $raw = $this->entities[$id]['raw_document'] ?? NULL;

    return is_string($raw) && $raw !== '' ? $raw : NULL;
  }

  public function loadLabel(string $id): ?string
  {
    $label = $this->entities[$id]['label'] ?? NULL;

    return is_string($label) ? $label : NULL;
  }

  public function create(array $values): void
  {
    $this->entities[$values['id']] = $values;
  }

  /** @return array<string, mixed>|null */
  public function entity(string $id): ?array
  {
    return $this->entities[$id] ?? NULL;
  }
}
