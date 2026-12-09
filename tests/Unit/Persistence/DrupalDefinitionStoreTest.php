<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Unit\Persistence;

use Alama\Arazzo\Contracts\Spec\Enum\Format;
use Alama\Arazzo\Contracts\Spec\RawDocument;
use Alama\Arazzo\Document\Parser\Parser;
use Alama\Arazzo\Runtime\State\Exceptions\DefinitionHydrationException;
use PHPArazzo\Drupal\Persistence\DrupalDefinitionStore;
use PHPArazzo\Drupal\Tests\Support\InMemoryDefinitionStorage;
use PHPUnit\Framework\TestCase;

final class DrupalDefinitionStoreTest extends TestCase
{
  private InMemoryDefinitionStorage $storage;

  private DrupalDefinitionStore $store;

  private Parser $parser;

  protected function setUp(): void
  {
    $this->storage = new InMemoryDefinitionStorage();
    $this->parser = new Parser();
    $this->store = new DrupalDefinitionStore($this->storage, $this->parser);
  }

  /**
   * @param  array<string, mixed>  $raw
   */
  private function document(array $raw): \Alama\Arazzo\Contracts\Spec\ArazzoDocument
  {
    return $this->parser->parse(new RawDocument($raw, 'test', Format::Json));
  }

  /**
   * @return array<string, mixed>
   */
  private function validRaw(): array
  {
    return [
      'arazzo' => '1.0.1',
      'info' => ['title' => 'Test API', 'version' => '1.0.0'],
      'sourceDescriptions' => [],
      'workflows' => [],
    ];
  }

  public function testFindMissingReturnsNull(): void
  {
    self::assertNull($this->store->find('def_missing'));
  }

  public function testSaveThenFindRoundtrip(): void
  {
    $document = $this->document($this->validRaw());
    $id = $this->store->save($document);

    self::assertStringStartsWith('def_', $id);
    self::assertTrue($this->storage->exists($id));

    $found = $this->store->find($id);
    self::assertNotNull($found);
    self::assertSame('Test API', $found->info->title);
  }

  public function testSaveIsIdempotentForSameDocument(): void
  {
    $document = $this->document($this->validRaw());
    $id1 = $this->store->save($document);
    $id2 = $this->store->save($document);

    self::assertSame($id1, $id2);
  }

  public function testDifferentDocumentsGetDifferentIds(): void
  {
    $a = $this->store->save($this->document($this->validRaw()));
    $raw = $this->validRaw();
    $raw['info']['title'] = 'Other API';
    $b = $this->store->save($this->document($raw));

    self::assertNotSame($a, $b);
  }

  public function testCorruptStoredDocumentThrows(): void
  {
    $this->storage->create([
      'id' => 'def_broken',
      'label' => 'broken',
      'document_identity' => 'x',
      'content_hash' => 'x',
      'raw_document' => 'not json',
    ]);

    $this->expectException(DefinitionHydrationException::class);
    $this->store->find('def_broken');
  }
}
