<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class Test_CORX_Invoice_Detach extends TestCase {

  public function test_empty_invoice_id_is_skipped(): void {
    $plan = CORX_Invoice_Detach::buildUpdate([
      'accounts_invoice_id' => '',
      'accounts_status_id' => 2,
    ]);
    $this->assertTrue($plan['skip']);
    $this->assertSame('empty', $plan['reason']);
    $this->assertSame([], $plan['values']);
  }

  public function test_uuid_is_prefixed(): void {
    $uuid = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';
    $plan = CORX_Invoice_Detach::buildUpdate([
      'accounts_invoice_id' => $uuid,
      'accounts_status_id' => 2,
      'accounts_needs_update' => 1,
    ]);
    $this->assertFalse($plan['skip']);
    $this->assertSame('detached:' . $uuid, $plan['values']['accounts_invoice_id']);
    $this->assertSame(0, $plan['values']['accounts_needs_update']);
    $this->assertSame(0, $plan['values']['accounts_status_id']);
    $this->assertArrayNotHasKey('contribution_id', $plan['values']);
  }

  public function test_already_detached_is_skipped(): void {
    $plan = CORX_Invoice_Detach::buildUpdate([
      'accounts_invoice_id' => 'detached:aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
      'accounts_status_id' => 3,
    ]);
    $this->assertTrue($plan['skip']);
    $this->assertSame('already', $plan['reason']);
    $this->assertTrue(CORX_Invoice_Detach::isDetached('detached:aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee'));
    $this->assertSame(
      'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
      CORX_Invoice_Detach::originalInvoiceId('detached:aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee')
    );
  }

  public function test_any_accounts_status_is_rewritten_to_unknown(): void {
    foreach ([0, 1, 2, 3] as $statusId) {
      $plan = CORX_Invoice_Detach::buildUpdate([
        'accounts_invoice_id' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
        'accounts_status_id' => $statusId,
      ]);
      $this->assertFalse($plan['skip']);
      $this->assertSame(0, $plan['values']['accounts_status_id']);
      $this->assertSame(0, $plan['values']['accounts_needs_update']);
    }
  }

  public function test_accounts_needs_update_is_forced_off(): void {
    $plan = CORX_Invoice_Detach::buildUpdate([
      'accounts_invoice_id' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
      'accounts_status_id' => 1,
      'accounts_needs_update' => 1,
    ]);
    $this->assertSame(0, $plan['values']['accounts_needs_update']);
  }
}
