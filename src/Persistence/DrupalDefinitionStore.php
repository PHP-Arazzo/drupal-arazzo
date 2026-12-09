<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Persistence;

use Alama\Arazzo\Contracts\Spec\ArazzoDocument;
use Alama\Arazzo\Contracts\Spec\Enum\Format;
use Alama\Arazzo\Contracts\Spec\RawDocument;
use Alama\Arazzo\Document\Parser\Exceptions\ParserException;
use Alama\Arazzo\Document\Parser\Parser;
use Alama\Arazzo\Runner\DefinitionStoreInterface;
use Alama\Arazzo\Runtime\State\Exceptions\DefinitionHydrationException;
use InvalidArgumentException;

/**
 * Definition store backed by the arazzo_definition config entity.
 *
 * The definition ID is a deterministic hash of (document identity, content
 * hash), so saving the same document twice is idempotent and no separate
 * lookup index is needed — config entities are not field-queryable.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class DrupalDefinitionStore implements DefinitionStoreInterface
{
  private readonly Parser $parser;

  public function __construct(
    private readonly DefinitionStorage $storage,
    ?Parser $parser = NULL,
  ) {
    $this->parser = $parser ?? new Parser();
  }

  public function find(string $definitionId): ?ArazzoDocument
  {
    $rawJson = $this->storage->loadRawDocument($definitionId);
    if ($rawJson === NULL) {
      return NULL;
    }

    $decoded = json_decode($rawJson, TRUE);
    if (!is_array($decoded)) {
      throw new DefinitionHydrationException("Definition '{$definitionId}' has unparseable raw_document JSON.");
    }

    try {
      return $this->parser->parse(new RawDocument($this->stringKeyedDocument($decoded), "db://{$definitionId}", Format::Json));
    }
    catch (ParserException $e) {
      throw new DefinitionHydrationException(
        "Definition '{$definitionId}' no longer passes validation: {$e->getMessage()}",
        previous: $e,
      );
    }
  }

  public function save(ArazzoDocument $document, ?string $definitionId = NULL): string
  {
    $raw = $document->rawRoot;
    if ($raw === NULL) {
      throw new InvalidArgumentException('Cannot register an ArazzoDocument with no rawRoot.');
    }

    $identity = $document->info->title;
    $contentHash = $this->hash($raw);
    $id = $this->definitionId($identity, $contentHash);

    if (!$this->storage->exists($id)) {
      $this->storage->create([
        'id' => $id,
        'label' => $identity !== '' ? $identity : $id,
        'document_identity' => $identity,
        'content_hash' => $contentHash,
        'raw_document' => (string) json_encode($raw),
      ]);
    }

    return $id;
  }

  /**
   * Deterministic, config-entity-safe ID: lowercase hex + underscore prefix.
   */
  private function definitionId(string $identity, string $contentHash): string
  {
    return 'def_'.substr(hash('sha256', $identity."\0".$contentHash), 0, 28);
  }

  /**
   * @param  array<array-key, mixed>  $decoded
   * @return array<string, mixed>
   */
  private function stringKeyedDocument(array $decoded): array
  {
    $document = [];
    foreach ($decoded as $key => $value) {
      $document[(string) $key] = $value;
    }

    return $document;
  }

  /**
   * @param  array<string, mixed>  $raw
   */
  private function hash(array $raw): string
  {
    $canonical = json_encode($this->sortRecursive($raw));

    return hash('sha256', $canonical === FALSE ? '' : $canonical);
  }

  /**
   * @param  array<array-key, mixed>  $data
   * @return array<array-key, mixed>
   */
  private function sortRecursive(array $data): array
  {
    ksort($data);
    foreach ($data as $key => $value) {
      if (is_array($value)) {
        $data[$key] = $this->sortRecursive($value);
      }
    }

    return $data;
  }
}
