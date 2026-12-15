<?php

declare(strict_types=1);

trait CORX_Reflection_Helper {

  /**
   * @param array<int, mixed> $args
   */
  protected function invokePrivateMethod(object $object, string $method, array $args = []) {
    $ref = new ReflectionMethod($object, $method);
    $ref->setAccessible(true);
    return $ref->invoke($object, ...$args);
  }

  protected function setPrivateProperty(object $object, string $property, $value, ?string $declaringClass = null): void {
    if ($declaringClass === null) {
      $ref = new ReflectionProperty($object, $property);
    } else {
      $ref = new ReflectionProperty($declaringClass, $property);
    }
    $ref->setAccessible(true);
    $ref->setValue($object, $value);
  }

  /**
   * @param array<int, mixed> $args
   */
  protected function invokeParentPrivateMethod(object $object, string $method, array $args = []) {
    $ref = new ReflectionMethod(CORX_Report_Query::class, $method);
    $ref->setAccessible(true);
    return $ref->invoke($object, ...$args);
  }
}

/**
 * Test double for SQL-building unit tests.
 */
class CORX_Report_Query_Testable extends CORX_Report_Query {

  private $testCiviDatabase = '';

  public function setTestCiviDatabase(string $database): void {
    $this->testCiviDatabase = $database;
  }

  protected function getCivicrmDatabaseName(): string {
    if ($this->testCiviDatabase !== '') {
      return $this->testCiviDatabase;
    }
    return parent::getCivicrmDatabaseName();
  }

  public function exposeQuoteSqlIdent(string $name): string {
    return $this->invokeParentPrivate('quoteSqlIdent', [$name]);
  }

  public function exposeQualifyCiviTable(string $table): string {
    return $this->invokeParentPrivate('qualifyCiviTable', [$table]);
  }

  public function exposeQualifyWpTable(string $table): string {
    return $this->invokeParentPrivate('qualifyWpTable', [$table]);
  }

  /**
   * @return array<string, mixed>
   */
  public function exposeBuildRow(array $contribution, array $invoice, array $contact, array $statusLabels): array {
    return $this->invokeParentPrivate('buildRow', [$contribution, $invoice, $contact, $statusLabels]);
  }

  public function exposeSqlExistsAccountInvoiceFilters(array $filters): string {
    return $this->invokeParentPrivate('sqlExistsAccountInvoiceFilters', [$filters]);
  }

  public function exposeSqlExistsSyncStatus(string $syncStatus): string {
    return $this->invokeParentPrivate('sqlExistsSyncStatus', [$syncStatus]);
  }

  public function exposeSqlExistsXeroIdState(string $state, bool $presentInAccountInvoice = false): string {
    return $this->invokeParentPrivate('sqlExistsXeroIdState', [$state, $presentInAccountInvoice]);
  }

  /**
   * @return string|null
   */
  public function exposeSqlExistsOrderSource(string $source) {
    return $this->invokeParentPrivate('sqlExistsOrderSource', [$source]);
  }

  /**
   * @param array<int, mixed> $args
   * @return mixed
   */
  private function invokeParentPrivate(string $method, array $args = []) {
    $ref = new ReflectionMethod(CORX_Report_Query::class, $method);
    $ref->setAccessible(true);
    return $ref->invoke($this, ...$args);
  }
}
