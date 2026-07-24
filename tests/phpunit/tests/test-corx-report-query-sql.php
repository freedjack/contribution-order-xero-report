<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/includes/reflection-helper.php';

final class Test_CORX_Report_Query_Sql extends TestCase {

  use CORX_Reflection_Helper;

  /** @var CORX_Report_Query_Testable */
  private $query;

  /** @var CORX_Test_WPDB */
  private $wpdb;

  protected function setUp(): void {
    parent::setUp();
    $this->wpdb = new CORX_Test_WPDB();
    $this->query = new CORX_Report_Query_Testable();
    $this->setPrivateProperty($this->query, 'wpdb', $this->wpdb, CORX_Report_Query::class);
  }

  public function test_quote_sql_ident_escapes_backticks(): void {
    $this->assertSame('`civicrm_contribution`', $this->query->exposeQuoteSqlIdent('civicrm_contribution'));
    $this->assertSame('`weird``name`', $this->query->exposeQuoteSqlIdent('weird`name'));
    $this->assertSame('``', $this->query->exposeQuoteSqlIdent(''));
  }

  public function test_qualify_civi_table_same_database(): void {
    $this->query->setTestCiviDatabase('wp_test');
    $this->assertSame('`civicrm_contribution`', $this->query->exposeQualifyCiviTable('civicrm_contribution'));
  }

  public function test_qualify_civi_table_split_database(): void {
    $this->query->setTestCiviDatabase('civi_test');
    $this->assertSame('`civi_test`.`civicrm_contribution`', $this->query->exposeQualifyCiviTable('civicrm_contribution'));
  }

  public function test_qualify_wp_table(): void {
    $this->assertSame('`wp_test`.`wp_postmeta`', $this->query->exposeQualifyWpTable('wp_postmeta'));
  }

  public function test_uses_sql_contribution_listing_for_account_invoice_filters(): void {
    $this->assertTrue($this->query->exposeUsesSqlContributionListing([
      'present_in_account_invoice' => 1,
    ]));
    $this->assertTrue($this->query->exposeUsesSqlContributionListing([
      'needs_update' => '1',
    ]));
    $this->assertTrue($this->query->exposeUsesSqlContributionListing([
      'sync_date' => '2026-01-15',
    ]));
    $this->assertTrue($this->query->exposeUsesSqlContributionListing([
      'sync_status' => 'error',
    ]));
    $this->assertTrue($this->query->exposeUsesSqlContributionListing([
      'order_source' => 'Direct',
    ]));
    $this->assertFalse($this->query->exposeUsesSqlContributionListing([
      'date_from' => '2026-01-01',
    ]));
  }

  public function test_sql_exists_account_invoice_filters_includes_plugin_and_needs_update(): void {
    $sql = $this->query->exposeSqlExistsAccountInvoiceFilters([
      'present_in_account_invoice' => 1,
      'needs_update' => '1',
    ]);
    $this->assertStringContainsString('EXISTS', $sql);
    $this->assertStringContainsString("ai.plugin = 'xero'", $sql);
    $this->assertStringContainsString('ai.accounts_needs_update = 1', $sql);
    $this->assertStringContainsString('ai.contribution_id = c.id', $sql);
  }

  public function test_sql_exists_sync_status_error(): void {
    $sql = $this->query->exposeSqlExistsSyncStatus('error');
    $this->assertStringContainsString('ai2.error_data IS NOT NULL', $sql);
    $this->assertStringContainsString("ai2.plugin = 'xero'", $sql);
  }

  public function test_sql_exists_sync_status_not_synced(): void {
    $sql = $this->query->exposeSqlExistsSyncStatus('not_synced');
    $this->assertStringContainsString('ai2.accounts_invoice_id IS NULL', $sql);
    $this->assertStringContainsString('ai2.accounts_needs_update IS NULL OR ai2.accounts_needs_update = 0', $sql);
  }

  public function test_sql_exists_order_source_direct_maps_checkout(): void {
    $sql = $this->query->exposeSqlExistsOrderSource('Direct');
    $this->assertNotNull($sql);
    $this->assertStringContainsString("EXISTS", $sql);
    $this->assertStringContainsString("_woocommerce_civicrm_contribution_id", $sql);
    $this->assertStringContainsString("'Direct'", $sql);
    $this->assertStringContainsString("pm_created.meta_value = 'checkout'", $sql);
  }

  public function test_sql_exists_order_source_empty_returns_null(): void {
    $this->assertNull($this->query->exposeSqlExistsOrderSource(''));
  }
}
