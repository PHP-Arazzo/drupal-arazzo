<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Persistence;

use Drupal\arazzo\Entity\ArazzoDefinition;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Ramsey\Uuid\Uuid;

/**
 * DefinitionStorage implementation backed by the arazzo_definition entity.
 */
final class DrupalDefinitionStorage implements DefinitionStorage {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function exists(string $id): bool {
    return $this->storage()->load($id) !== NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function loadRawDocument(string $id): ?string {
    $entity = $this->storage()->load($id);
    if (!$entity instanceof ArazzoDefinition) {
      return NULL;
    }

    $raw = $entity->get('raw_document');

    return is_string($raw) && $raw !== '' ? $raw : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function loadLabel(string $id): ?string {
    $entity = $this->storage()->load($id);

    return $entity instanceof ArazzoDefinition ? (string) $entity->label() : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function create(array $values): void {
    $entity = $this->storage()->create([
      'id' => $values['id'],
      'uuid' => Uuid::uuid4()->toString(),
      'label' => $values['label'] ?? $values['id'],
      'status' => TRUE,
      'document_identity' => $values['document_identity'] ?? '',
      'content_hash' => $values['content_hash'] ?? '',
      'raw_document' => $values['raw_document'] ?? '',
    ]);
    $entity->save();
  }

  /**
   * Returns the arazzo_definition entity storage.
   *
   * @return \Drupal\Core\Entity\EntityStorageInterface
   *   Entity storage for arazzo_definition.
   */
  private function storage(): EntityStorageInterface {
    return $this->entityTypeManager->getStorage('arazzo_definition');
  }

}
