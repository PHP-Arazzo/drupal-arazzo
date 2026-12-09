<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Integration;

use Alama\Arazzo\Contracts\Spec\Enum\ExecutionStatus;
use PHPArazzo\Drupal\Persistence\DrupalExecutionStore;
use PHPArazzo\Drupal\Persistence\DrupalPendingCorrelationRegistry;
use PHPArazzo\Drupal\Support\Database\DrupalDatabase;
use PHPArazzo\Drupal\Tests\Integration\Support\SqliteTestCase;
use PHPArazzo\Drupal\Tests\Support\FakeClock;

final class DrupalExecutionStoreSqliteTest extends SqliteTestCase {

  private FakeClock $clock;
  private DrupalDatabase $dbAdapter;
  private DrupalExecutionStore $store;
  private DrupalPendingCorrelationRegistry $correlations;

  protected function setUp(): void {
    parent::setUp();
    $this->clock = new FakeClock();
    $this->dbAdapter = new DrupalDatabase($this->db);
    $this->store = new DrupalExecutionStore($this->dbAdapter, $this->clock, 100);
    $this->correlations = new DrupalPendingCorrelationRegistry($this->dbAdapter, $this->clock);
  }

  public function testStateRoundTripThroughStore(): void {
    self::assertNull($this->store->loadState('exec-1'));
    $this->store->saveState('exec-1', ['graph' => ['s1' => 'pending']]);
    self::assertSame(['graph' => ['s1' => 'pending']], $this->store->loadState('exec-1'));
    $this->store->deleteState('exec-1');
    self::assertNull($this->store->loadState('exec-1'));
  }

  public function testExecutionLifecycle(): void {
    $this->store->markStarted('exec-1', 'def_abc', 'wf-1');
    $this->store->markStarted('exec-1', 'def_abc', 'wf-1'); // idempotent

    $row = $this->db->select('arazzo_executions', 'e')
      ->fields('e', ['status', 'definition_id', 'workflow_id'])
      ->condition('e.id', 'exec-1')
      ->execute()?->fetchAssoc();
    self::assertIsArray($row);
    self::assertSame(ExecutionStatus::Running->value, $row['status']);
    self::assertSame('def_abc', $row['definition_id']);

    $this->store->markCompleted('exec-1', ExecutionStatus::Succeeded);
    $row = $this->db->select('arazzo_executions', 'e')
      ->fields('e', ['status', 'completed_at'])
      ->condition('e.id', 'exec-1')
      ->execute()?->fetchAssoc();
    self::assertIsArray($row);
    self::assertSame(ExecutionStatus::Succeeded->value, $row['status']);
    self::assertNotNull($row['completed_at']);
  }

  public function testPendingCorrelationsViaExecutionStore(): void {
    self::assertFalse($this->store->hasPendingCorrelations('exec-1'));

    $this->store->saveCorrelation('corr-1', 'exec-1', 'step-1', 'events.order', 60);
    self::assertTrue($this->store->hasPendingCorrelations('exec-1'));

    $found = $this->store->findCorrelation('corr-1');
    self::assertNotNull($found);
    self::assertSame('exec-1', $found->executionId);
    self::assertSame('step-1', $found->stepId);
    self::assertSame('events.order', $found->channelPath);
    self::assertNotNull($found->expiresAt);

    $this->store->consumeCorrelation('corr-1');
    self::assertNull($this->store->findCorrelation('corr-1'));
    self::assertFalse($this->store->hasPendingCorrelations('exec-1'));
  }

  public function testCorrelationRegistryPort(): void {
    $this->correlations->create('corr-9', 'exec-9', 'step-9', 'chan', NULL);

    $found = $this->correlations->findByCorrelationId('corr-9');
    self::assertNotNull($found);
    self::assertSame('exec-9', $found->executionId);
    self::assertNull($found->expiresAt);

    self::assertTrue($this->correlations->existsForExecution('exec-9'));
    $this->correlations->consume('corr-9');
    self::assertFalse($this->correlations->existsForExecution('exec-9'));
  }

  public function testCorrelationExpiryGc(): void {
    $collector = new \PHPArazzo\Drupal\Queue\GarbageCollector($this->dbAdapter, $this->clock);

    $this->store->saveCorrelation('corr-old', 'exec-1', 's', 'c', 10);
    $this->store->saveCorrelation('corr-forever', 'exec-1', 's', 'c', NULL);

    $this->clock->advance(11);
    self::assertSame(1, $collector->collectExpiredCorrelations());
    self::assertNull($this->store->findCorrelation('corr-old'));
    self::assertNotNull($this->store->findCorrelation('corr-forever'));
  }

}
