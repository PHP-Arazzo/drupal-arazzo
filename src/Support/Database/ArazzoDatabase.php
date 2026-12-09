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
interface ArazzoDatabase
{
  /**
   * @param  array<string, mixed>  $row
   */
  public function insert(string $table, array $row): void;

  /**
   * Insert ignoring duplicate-key conflicts.
   *
   * @param  array<string, mixed>  $row
   * @return bool true when the row was inserted, false on duplicate key
   */
  public function insertOrIgnore(string $table, array $row): bool;

  /**
   * @param  array<string, mixed>  $values
   * @param  array<string, mixed>  $conditions
   * @return int number of affected rows
   */
  public function update(string $table, array $values, array $conditions): int;

  /**
   * @param  array<string, mixed>  $conditions
   * @return int number of deleted rows
   */
  public function delete(string $table, array $conditions): int;

  /**
   * @param  array<string, mixed>  $conditions
   * @return array<string, mixed>|null
   */
  public function selectOne(string $table, array $conditions): ?array;

  /**
   * @param  array<string, mixed>  $conditions
   * @return list<array<string, mixed>>
   */
  public function select(
    string $table,
    array $conditions = [],
    ?string $orderColumn = null,
    string $order = 'ASC',
    ?int $limit = null,
  ): array;

  /**
   * @param  array<string, mixed>  $conditions
   */
  public function exists(string $table, array $conditions): bool;
}
