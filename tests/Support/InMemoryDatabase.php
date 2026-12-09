<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Tests\Support;

use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;

/**
 * In-memory {@see ArazzoDatabase} for unit tests. Rows are plain arrays;
 * auto-increment `id`/`serial` columns are synthesized when absent.
 */
final class InMemoryDatabase implements ArazzoDatabase
{
  /** @var array<string, list<array<string, mixed>>> */
  public array $tables = [];

  private int $nextId = 1;

  public function insert(string $table, array $row): void
  {
    $this->tables[$table][] = $this->withId($table, $row);
  }

  public function insertOrIgnore(string $table, array $row): bool
  {
    foreach ($this->tables[$table] ?? [] as $existing) {
      if ($this->isDuplicate($table, $existing, $row)) {
        return FALSE;
      }
    }
    $this->insert($table, $row);

    return TRUE;
  }

  public function update(string $table, array $values, array $conditions): int
  {
    $affected = 0;
    foreach ($this->tables[$table] ?? [] as $i => $row) {
      if (!$this->matches($row, $conditions)) {
        continue;
      }
      $this->tables[$table][$i] = array_merge($row, $values);
      $affected++;
    }

    return $affected;
  }

  public function delete(string $table, array $conditions): int
  {
    $kept = [];
    $deleted = 0;
    foreach ($this->tables[$table] ?? [] as $row) {
      if ($this->matches($row, $conditions)) {
        $deleted++;
        continue;
      }
      $kept[] = $row;
    }
    $this->tables[$table] = $kept;

    return $deleted;
  }

  public function selectOne(string $table, array $conditions): ?array
  {
    foreach ($this->tables[$table] ?? [] as $row) {
      if ($this->matches($row, $conditions)) {
        return $row;
      }
    }

    return NULL;
  }

  public function select(
    string $table,
    array $conditions = [],
    ?string $orderColumn = NULL,
    string $order = 'ASC',
    ?int $limit = NULL,
  ): array {
    $rows = array_values(array_filter(
      $this->tables[$table] ?? [],
      fn (array $row): bool => $this->matches($row, $conditions),
    ));

    if ($orderColumn !== NULL) {
      usort($rows, function (array $a, array $b) use ($orderColumn, $order): int {
        $cmp = $a[$orderColumn] <=> $b[$orderColumn];

        return strtoupper($order) === 'DESC' ? -$cmp : $cmp;
      });
    }

    return $limit !== NULL ? array_slice($rows, 0, $limit) : $rows;
  }

  public function exists(string $table, array $conditions): bool
  {
    return $this->selectOne($table, $conditions) !== NULL;
  }

  /**
   * Primary keys mirrored from arazzo.module hook_schema().
   *
   * @return list<string>
   */
  private function primaryKey(string $table): array
  {
    return match ($table) {
      'arazzo_execution_state' => ['execution_id'],
      'arazzo_executions' => ['id'],
      'arazzo_events' => ['id'],
      'arazzo_pending_correlations' => ['correlation_id'],
      'arazzo_delayed_jobs' => ['id'],
      'arazzo_locks' => ['name'],
      default => [],
    };
  }

  /**
   * @param  array<string, mixed>  $row
   * @return array<string, mixed>
   */
  private function withId(string $table, array $row): array
  {
    $pk = $this->primaryKey($table);
    if ($pk === ['id'] && !isset($row['id'])) {
      $row['id'] = $this->nextId++;
    }

    return $row;
  }

  /**
   * @param  array<string, mixed>  $existing
   * @param  array<string, mixed>  $row
   */
  private function isDuplicate(string $table, array $existing, array $row): bool
  {
    foreach ($this->primaryKey($table) as $column) {
      if (($row[$column] ?? NULL) !== NULL && ($existing[$column] ?? NULL) === ($row[$column] ?? NULL)) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * @param  array<string, mixed>  $row
   * @param  array<string, mixed>  $conditions
   */
  private function matches(array $row, array $conditions): bool
  {
    foreach ($conditions as $column => $spec) {
      $value = $row[$column] ?? NULL;

      if (is_array($spec) && array_is_list($spec) && is_string($spec[0] ?? NULL)) {
        if (!$this->compare($value, strtoupper((string) $spec[0]), $spec[1] ?? NULL)) {
          return FALSE;
        }
        continue;
      }

      if ($spec === NULL) {
        if ($value !== NULL) {
          return FALSE;
        }
        continue;
      }

      if ($value !== $spec) {
        return FALSE;
      }
    }

    return TRUE;
  }

  private function compare(mixed $value, string $operator, mixed $operand): bool
  {
    // SQL semantics: NULL never satisfies a comparison operator.
    if ($value === NULL && !in_array($operator, ['IS NULL', 'IS NOT NULL'], TRUE)) {
      return FALSE;
    }

    return match ($operator) {
      '=' => $value == $operand,
      '<>' => $value != $operand,
      '<' => $value < $operand,
      '<=' => $value <= $operand,
      '>' => $value > $operand,
      '>=' => $value >= $operand,
      'IS NULL' => $value === NULL,
      'IS NOT NULL' => $value !== NULL,
      default => $value == $operand,
    };
  }
}
