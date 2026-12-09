<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Support\Database;

/**
 * Minimal database seam for Arazzo adapters.
 *
 * Keeps adapters unit-testable without a Drupal bootstrap: production code
 * uses {@see DrupalDatabase} (Drupal\Core\Database\Connection), tests use an
 * in-memory fake.
 *
 * Condition values may be a scalar (equality), an operator tuple
 * `['<=', $value]`, or `'IS NULL'`/`'IS NOT NULL'` strings handled via the
 * `['op' => 'IS NULL']` form documented below.
 *
 * Supported operators: `=`, `<>`, `<`, `<=`, `>`, `>=`, `IN`, `IS NULL`,
 * `IS NOT NULL`.
 */
interface ArazzoDatabase {

  /**
   * Inserts a row into the given table.
   *
   * @param string $table
   *   Table name.
   * @param array<string, mixed> $row
   *   Column => value map.
   */
  public function insert(string $table, array $row): void;

  /**
   * Inserts a row, ignoring duplicate-key conflicts.
   *
   * @param string $table
   *   Table name.
   * @param array<string, mixed> $row
   *   Column => value map.
   *
   * @return bool
   *   TRUE when the row was inserted, FALSE on duplicate key.
   */
  public function insertOrIgnore(string $table, array $row): bool;

  /**
   * Updates rows matching the given conditions.
   *
   * @param string $table
   *   Table name.
   * @param array<string, mixed> $values
   *   Column => new value map.
   * @param array<string, mixed> $conditions
   *   Column => condition spec map.
   *
   * @return int
   *   Number of affected rows.
   */
  public function update(string $table, array $values, array $conditions): int;

  /**
   * Deletes rows matching the given conditions.
   *
   * @param string $table
   *   Table name.
   * @param array<string, mixed> $conditions
   *   Column => condition spec map.
   *
   * @return int
   *   Number of deleted rows.
   */
  public function delete(string $table, array $conditions): int;

  /**
   * Fetches a single row matching the given conditions.
   *
   * @param string $table
   *   Table name.
   * @param array<string, mixed> $conditions
   *   Column => condition spec map.
   *
   * @return array<string, mixed>|null
   *   The first matching row, or NULL when none matches.
   */
  public function selectOne(string $table, array $conditions): ?array;

  /**
   * Fetches rows matching the given conditions.
   *
   * @param string $table
   *   Table name.
   * @param array<string, mixed> $conditions
   *   Column => condition spec map.
   * @param string|null $orderColumn
   *   Column to order by, or NULL for no explicit ordering.
   * @param string $order
   *   'ASC' or 'DESC'.
   * @param int|null $limit
   *   Maximum rows to return, or NULL for no limit.
   *
   * @return list<array<string, mixed>>
   *   Matching rows.
   */
  public function select(
    string $table,
    array $conditions = [],
    ?string $orderColumn = NULL,
    string $order = 'ASC',
    ?int $limit = NULL,
  ): array;

  /**
   * Checks whether any row matches the given conditions.
   *
   * @param string $table
   *   Table name.
   * @param array<string, mixed> $conditions
   *   Column => condition spec map.
   *
   * @return bool
   *   TRUE when at least one row matches.
   */
  public function exists(string $table, array $conditions): bool;

}
