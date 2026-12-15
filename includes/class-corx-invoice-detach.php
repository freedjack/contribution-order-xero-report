<?php

defined('ABSPATH') || exit;

/**
 * Pure rules for detaching a stored Xero invoice id from an AccountInvoice row.
 *
 * Prefixing keeps the id unique and non-empty so a later invoice pull cannot
 * match the voided Xero GUID, and cannot reattach it by invoice number.
 */
class CORX_Invoice_Detach {

  public const PREFIX = 'detached:';

  /** AccountInvoice accounts_status_id for unknown. */
  public const STATUS_UNKNOWN = 0;

  public static function isDetached(string $accountsInvoiceId): bool {
    $accountsInvoiceId = trim($accountsInvoiceId);
    return strncmp($accountsInvoiceId, self::PREFIX, strlen(self::PREFIX)) === 0;
  }

  public static function originalInvoiceId(string $accountsInvoiceId): string {
    $accountsInvoiceId = trim($accountsInvoiceId);
    if (!self::isDetached($accountsInvoiceId)) {
      return $accountsInvoiceId;
    }
    return substr($accountsInvoiceId, strlen(self::PREFIX));
  }

  /**
   * Build the AccountInvoice update for one row, or explain why it is skipped.
   *
   * @param array<string, mixed> $row AccountInvoice fields.
   * @return array{skip: bool, reason: string, values: array<string, mixed>}
   */
  public static function buildUpdate(array $row): array {
    $invoiceId = trim((string) ($row['accounts_invoice_id'] ?? ''));
    if ($invoiceId === '') {
      return [
        'skip' => true,
        'reason' => 'empty',
        'values' => [],
      ];
    }
    if (self::isDetached($invoiceId)) {
      return [
        'skip' => true,
        'reason' => 'already',
        'values' => [],
      ];
    }

    // Always clear accounts status. Complete/cancel jobs select on status alone
    // and would otherwise still update the linked contribution.
    $values = [
      'accounts_invoice_id' => self::PREFIX . $invoiceId,
      'accounts_needs_update' => 0,
      'accounts_status_id' => self::STATUS_UNKNOWN,
    ];

    return [
      'skip' => false,
      'reason' => '',
      'values' => $values,
    ];
  }
}
