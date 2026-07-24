<?php

declare(strict_types=1);

/**
 * Minimal wpdb stand-in for unit tests (prepare + table name properties only).
 */
class CORX_Test_WPDB {
  public $dbname = 'wp_test';
  public $postmeta = 'wp_postmeta';
  public $posts = 'wp_posts';

  private $civiDatabase = 'wp_test';

  public function setCiviDatabase(string $name): void {
    $this->civiDatabase = $name;
  }

  public function getCiviDatabase(): string {
    return $this->civiDatabase;
  }

  /**
   * @param mixed ...$args
   */
  public function prepare(string $query, ...$args): string {
    if ($args === []) {
      return $query;
    }
    $escaped = array_map(static function ($arg): string {
      if (is_int($arg) || is_float($arg)) {
        return (string) $arg;
      }
      return "'" . str_replace("'", "''", (string) $arg) . "'";
    }, $args);
    return vsprintf(str_replace(['%s', '%d', '%f'], ['%s', '%s', '%s'], $query), $escaped);
  }

  public function get_var(string $query) {
    return null;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function get_results(string $query, $output = OBJECT): array {
    return [];
  }

  /**
   * @return array<int, string>
   */
  public function get_col(string $query): array {
    return [];
  }
}
