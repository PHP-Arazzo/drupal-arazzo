<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Integration;

use Drupal\Core\Database\Statement\FetchAs;
use PHPArazzo\Drupal\Persistence\DrupalEventLedger;
use PHPArazzo\Drupal\Support\Database\DrupalDatabase;
use PHPArazzo\Drupal\Tests\Integration\Support\SqliteTestCase;
use PHPArazzo\Drupal\Tests\Support\FakeClock;
use Psr\Log\NullLogger;

final class DrupalEventLedgerSqliteTest extends SqliteTestCase {

  public function testAppendWritesRow(): void {
    $ledger = new DrupalEventLedger(
      new DrupalDatabase($this->db),
      new FakeClock(),
      new NullLogger(),
    );

    $ledger->append('exec-1', 'step.started', ['step' => 's1']);
    $ledger->append('exec-1', 'step.completed', ['step' => 's1', 'ok' => TRUE]);

    $rows = $this->db->select('arazzo_events', 'e')
      ->fields('e', ['event_type', 'payload'])
      ->orderBy('e.id')
      ->execute()?->fetchAllAssoc('event_type', FetchAs::Associative) ?? [];

    self::assertCount(2, $rows);
    self::assertSame('step.started', $rows['step.started']['event_type']);
    self::assertSame(['step' => 's1'], json_decode($rows['step.started']['payload'], TRUE));
    self::assertSame(['step' => 's1', 'ok' => TRUE], json_decode($rows['step.completed']['payload'], TRUE));
  }

}
