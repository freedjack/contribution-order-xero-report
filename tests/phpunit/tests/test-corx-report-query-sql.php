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

  public function test_build_row_merges_contribution_invoice_and_contact_fields(): void {
    $row = $this->query->exposeBuildRow(
      [
        'id' => 42,
        'contact_id' => 7,
        'receive_date' => '2026-01-15 10:00:00',
        'total_amount' => 99.5,
        'currency' => 'GBP',
        'invoice_id' => '100_woocommerce',
        'contribution_status_id' => 1,
      ],
      [
        'id' => 900,
        'accounts_invoice_id' => 'xero-abc',
        'accounts_needs_update' => 1,
        'is_error_resolved' => 0,
        'error_data' => '',
        'accounts_status_id' => 2,
        'last_sync_date' => '2026-01-16 12:00:00',
      ],
      ['display_name' => 'Jane Doe', 'email' => 'jane@example.com'],
      [1 => 'Completed']
    );

    $this->assertSame(42, $row['contribution_id']);
    $this->assertSame(7, $row['contact_id']);
    $this->assertSame('Completed', $row['contribution_status']);
    $this->assertSame('Jane Doe', $row['display_name']);
    $this->assertSame('jane@example.com', $row['email']);
    $this->assertSame(900, $row['account_invoice_row_id']);
    $this->assertSame('xero-abc', $row['accounts_invoice_id']);
    $this->assertSame(1, $row['accounts_needs_update']);
    $this->assertSame('2026-01-16 12:00:00', $row['last_sync_date']);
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

  public function test_sql_exists_sync_status_synced_excludes_detached(): void {
    $sql = $this->query->exposeSqlExistsSyncStatus('synced');
    $this->assertStringContainsString("ai2.accounts_invoice_id IS NOT NULL AND ai2.accounts_invoice_id <> ''", $sql);
    $this->assertStringContainsString("ai2.accounts_invoice_id NOT LIKE 'detached:%'", $sql);
  }

  public function test_sql_exists_xero_id_state_has_id(): void {
    $sql = $this->query->exposeSqlExistsXeroIdState('has_id');
    $this->assertStringContainsString('EXISTS', $sql);
    $this->assertStringContainsString("ai3.plugin = 'xero'", $sql);
    $this->assertStringContainsString("ai3.accounts_invoice_id IS NOT NULL AND ai3.accounts_invoice_id <> ''", $sql);
    $this->assertStringContainsString("ai3.accounts_invoice_id NOT LIKE 'detached:%'", $sql);
  }

  public function test_sql_exists_xero_id_state_detached(): void {
    $sql = $this->query->exposeSqlExistsXeroIdState('detached');
    $this->assertStringContainsString('EXISTS', $sql);
    $this->assertStringContainsString("ai3.accounts_invoice_id LIKE 'detached:%'", $sql);
  }

  public function test_sql_exists_xero_id_state_no_id_when_present_in_account_invoice(): void {
    $sql = $this->query->exposeSqlExistsXeroIdState('no_id', true);
    $this->assertStringContainsString('EXISTS', $sql);
    $this->assertStringNotContainsString('NOT EXISTS', $sql);
    $this->assertStringContainsString("ai3.accounts_invoice_id IS NULL OR ai3.accounts_invoice_id = ''", $sql);
  }

  public function test_sql_exists_xero_id_state_no_id_includes_missing_rows(): void {
    $sql = $this->query->exposeSqlExistsXeroIdState('no_id', false);
    $this->assertStringContainsString('NOT EXISTS', $sql);
    $this->assertStringContainsString("ai3.accounts_invoice_id IS NOT NULL AND ai3.accounts_invoice_id <> ''", $sql);
  }

  public function test_sql_exists_xero_id_state_unknown_returns_empty(): void {
    $this->assertSame('', $this->query->exposeSqlExistsXeroIdState(''));
    $this->assertSame('', $this->query->exposeSqlExistsXeroIdState('other'));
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
