<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Persistence;

/**
 * Minimal seam over the arazzo_definition config entity storage.
 *
 * Keeps {@see DrupalDefinitionStore} unit-testable without bootstrapping
 * Drupal's entity system.
 */
interface DefinitionStorage {

  /**
   * Checks whether a definition entity exists for the given ID.
   *
   * @param string $id
   *   Definition ID.
   *
   * @return bool
   *   TRUE when the entity exists.
   */
  public function exists(string $id): bool;

  /**
   * Loads the raw JSON document stored on the entity.
   *
   * @param string $id
   *   Definition ID.
   *
   * @return string|null
   *   Raw JSON document, or NULL when absent/corrupt.
   */
  public function loadRawDocument(string $id): ?string;

  /**
   * Loads the entity label for the given ID.
   *
   * @param string $id
   *   Definition ID.
   *
   * @return string|null
   *   Entity label, or NULL when absent.
   */
  public function loadLabel(string $id): ?string;

  /**
   * Creates a new definition entity.
   *
   * @param array<string, mixed> $values
   *   Entity values: id, label, uuid, document_identity, content_hash,
   *   raw_document.
   */
  public function create(array $values): void;

}
