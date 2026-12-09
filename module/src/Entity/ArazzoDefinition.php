<?php

declare(strict_types=1);

namespace Drupal\arazzo\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Config\Entity\ConfigEntityInterface;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines the Arazzo Definition config entity.
 *
 * Stores a versioned Arazzo workflow document (the "definition registry"
 * entry consumed by DefinitionStoreInterface).
 */
#[ConfigEntityType(
  id: 'arazzo_definition',
  label: new TranslatableMarkup('Arazzo Definition'),
  label_collection: new TranslatableMarkup('Arazzo Definitions'),
  label_singular: new TranslatableMarkup('Arazzo definition'),
  label_plural: new TranslatableMarkup('Arazzo definitions'),
  config_prefix: 'arazzo_definition',
  entity_keys: [
    'id' => 'id',
    'label' => 'label',
    'uuid' => 'uuid',
  ],
  config_export: [
    'id',
    'label',
    'uuid',
    'status',
    'document_identity',
    'content_hash',
    'raw_document',
    'dependencies',
    'third_party_settings',
  ],
  admin_permission: 'administer site configuration',
)]
class ArazzoDefinition extends ConfigEntityBase implements ConfigEntityInterface {

  /**
   * The machine name.
   *
   * @var string
   */
  protected $id;

  /**
   * The UUID.
   *
   * @var string
   */
  protected $uuid;

  /**
   * The human-readable name.
   *
   * @var string
   */
  protected $label;

  /**
   * Whether the definition is enabled.
   *
   * @var bool
   */
  protected $status = TRUE;

  /**
   * Arazzo document identity (info.title / document id).
   *
   * @var string
   */
  protected $document_identity = '';

  /**
   * SHA-256 content hash for deduplication.
   *
   * @var string
   */
  protected $content_hash = '';

  /**
   * Raw Arazzo document (YAML/JSON).
   *
   * @var string
   */
  protected $raw_document = '';

}
