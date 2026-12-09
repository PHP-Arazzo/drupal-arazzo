<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Persistence;

/**
 * Minimal seam over the arazzo_definition config entity storage.
 *
 * Keeps {@see DrupalDefinitionStore} unit-testable without bootstrapping
 * Drupal's entity system.
 */
interface DefinitionStorage
{
  public function exists(string $id): bool;

  /**
   * Raw JSON document stored on the entity, or NULL when absent/corrupt.
   */
  public function loadRawDocument(string $id): ?string;

  public function loadLabel(string $id): ?string;

  /**
   * @param  array<string, mixed>  $values  entity values: id, label, uuid,
   *                                        document_identity, content_hash,
   *                                        raw_document
   */
  public function create(array $values): void;
}
