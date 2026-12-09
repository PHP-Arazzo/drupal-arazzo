<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Support\Database;

use Drupal\Core\Database\Connection;
use Drupal\Core\Database\IntegrityConstraintViolationException;
use Drupal\Core\Database\Query\ConditionInterface;

/**
 * {@see ArazzoDatabase} backed by Drupal's default database connection.
 *
 * Only loaded inside a Drupal bootstrap; all adapter logic depends on the
 * {@see ArazzoDatabase} seam instead.
 */
final class DrupalDatabase implements ArazzoDatabase
{
  public function __construct(
    private readonly Connection $connection,
  ) {}

  public function insert(string $table, array $row): void
  {
    $this->connection->insert($table)->fields($row)->execute();
  }

  public function insertOrIgnore(string $table, array $row): bool
  {
    try {
      $this->connection->insert($table)->fields($row)->execute();

      return TRUE;
    }
    catch (IntegrityConstraintViolationException) {
      return FALSE;
    }
  }

  public function update(string $table, array $values, array $conditions): int
  {
    $query = $this->connection->update($table)->fields($values);
    $this->applyConditions($query, $conditions);

    return (int) $query->execute();
  }

  public function delete(string $table, array $conditions): int
  {
    $query = $this->connection->delete($table);
    $this->applyConditions($query, $conditions);

    return (int) $query->execute();
  }

  public function selectOne(string $table, array $conditions): ?array
  {
    $query = $this->connection->select($table, 't')->fields('t', ['*']);
    $this->applyConditions($query, $conditions);
    $query->range(0, 1);

    $result = $query->execute()?->fetchAssoc();

    return $result === FALSE || $result === NULL ? NULL : $result;
  }

  public function select(
    string $table,
    array $conditions = [],
    ?string $orderColumn = NULL,
    string $order = 'ASC',
    ?int $limit = NULL,
  ): array {
    $query = $this->connection->select($table, 't')->fields('t', ['*']);
    $this->applyConditions($query, $conditions);

    if ($orderColumn !== NULL) {
      $query->orderBy('t.'.$orderColumn, strtoupper($order) === 'DESC' ? 'DESC' : 'ASC');
    }
    if ($limit !== NULL) {
      $query->range(0, $limit);
    }

    /** @var list<array<string, mixed>> $rows */
    $rows = $query->execute()?->fetchAll() ?? [];

    return $rows;
  }

  public function exists(string $table, array $conditions): bool
  {
    return $this->selectOne($table, $conditions) !== NULL;
  }

  /**
   * @param  array<string, mixed>  $conditions
   */
  private function applyConditions(ConditionInterface $query, array $conditions): void
  {
    foreach ($conditions as $column => $spec) {
      if (is_array($spec) && array_is_list($spec) && is_string($spec[0] ?? NULL)) {
        $this->applyOperator($query, (string) $column, strtoupper((string) $spec[0]), $spec[1] ?? NULL);
        continue;
      }

      if ($spec === NULL) {
        $query->isNull((string) $column);
        continue;
      }

      $query->condition((string) $column, $spec);
    }
  }

  private function applyOperator(ConditionInterface $query, string $column, string $operator, mixed $value): void
  {
    match ($operator) {
      'IS NULL' => $query->isNull($column),
      'IS NOT NULL' => $query->isNotNull($column),
      default => $query->condition($column, $operator, $value),
    };
  }
}
