<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Unit\Persistence;

use Alama\Arazzo\Contracts\Spec\Enum\ExecutionStatus;
use PHPArazzo\Drupal\Persistence\DrupalExecutionStore;
use PHPArazzo\Drupal\Tests\Support\FakeClock;
use PHPArazzo\Drupal\Tests\Support\InMemoryDatabase;
use PHPUnit\Framework\TestCase;

final class DrupalExecutionStoreTest extends TestCase
{
  private InMemoryDatabase $db;

  private DrupalExecutionStore $store;

  protected function setUp(): void
  {
    $this->db = new InMemoryDatabase();
    $this->store = new DrupalExecutionStore($this->db, new FakeClock(), 100);
  }

  public function testMarkStartedIsIdempotent(): void
  {
    $this->store->markStarted('exec-1', 'def-1', 'wf-1');
    $this->store->markStarted('exec-1', 'def-1', 'wf-1');

    self::assertCount(1, $this->db->tables['arazzo_executions']);
    $row = $this->db->selectOne('arazzo_executions', ['id' => 'exec-1']);
    self::assertSame(ExecutionStatus::Running->value, $row['status'] ?? NULL);
  }

  public function testMarkCompletedOnlyFromRunning(): void
  {
    $this->store->markStarted('exec-1', 'def-1', 'wf-1');
    $this->store->markCompleted('exec-1', ExecutionStatus::Succeeded);

    $row = $this->db->selectOne('arazzo_executions', ['id' => 'exec-1']);
    self::assertSame(ExecutionStatus::Succeeded->value, $row['status'] ?? NULL);
    self::assertNotNull($row['completed_at'] ?? NULL);
    self::assertNotNull($row['updated_at'] ?? NULL);

    // Second completion is a no-op.
    $this->store->markCompleted('exec-1', ExecutionStatus::Failed);
    $row = $this->db->selectOne('arazzo_executions', ['id' => 'exec-1']);
    self::assertSame(ExecutionStatus::Succeeded->value, $row['status'] ?? NULL);
  }

  public function testStateRoundtrip(): void
  {
    $this->store->saveState('exec-1', ['k' => 'v']);
    self::assertSame(['k' => 'v'], $this->store->loadState('exec-1'));

    $this->store->deleteState('exec-1');
    self::assertNull($this->store->loadState('exec-1'));
  }

  public function testCorrelationLifecycle(): void
  {
    self::assertFalse($this->store->hasPendingCorrelations('exec-1'));

    $this->store->saveCorrelation('corr-1', 'exec-1', 'step-1', '/channel', 60);

    self::assertTrue($this->store->hasPendingCorrelations('exec-1'));

    $correlation = $this->store->findCorrelation('corr-1');
    self::assertNotNull($correlation);
    self::assertSame('exec-1', $correlation->executionId);
    self::assertSame('step-1', $correlation->stepId);
    self::assertSame('/channel', $correlation->channelPath);
    self::assertNotNull($correlation->expiresAt);

    $this->store->consumeCorrelation('corr-1');
    self::assertNull($this->store->findCorrelation('corr-1'));
    self::assertFalse($this->store->hasPendingCorrelations('exec-1'));
  }

  public function testCorrelationWithoutTimeoutHasNoExpiry(): void
  {
    $this->store->saveCorrelation('corr-1', 'exec-1', 'step-1', '/channel');

    $correlation = $this->store->findCorrelation('corr-1');
    self::assertNull($correlation?->expiresAt);
  }
}
