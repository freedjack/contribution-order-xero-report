<?php

defined('ABSPATH') || exit;

/**
 * CSV download for report rows (plain text, no HTML).
 */
class CORX_Report_Csv {

  /** Hard cap on streamed "export all" rows (safety). */
  public const STREAM_MAX_ROWS = 5000;

  /**
   * @param array<int, array<string, mixed>> $rows
   */
  public static function sendDownload(string $filename, array $rows): void {
    $out = self::beginDownload($filename);
    if ($out === false) {
      return;
    }
    self::writeRows($out, $rows);
    self::endDownload($out);
  }

  /**
   * Stream a full dataset in paged batches by calling $fetchPage($pageNum) until it returns empty.
   * Each batch is flushed to the browser to keep memory bounded.
   *
   * @param string   $filename  Download filename.
   * @param callable $fetchPage fn(int $pageNum): array<int, array<string, mixed>>
   * @param int      $maxRows   Hard cap on total rows streamed (safety).
   * @return array{truncated: bool, written: int}
   */
  public static function streamDownload(string $filename, callable $fetchPage, int $maxRows = self::STREAM_MAX_ROWS): array {
    $out = self::beginDownload($filename);
    if ($out === false) {
      return ['truncated' => false, 'written' => 0];
    }

    @set_time_limit(0);
    if (function_exists('wp_raise_memory_limit')) {
      wp_raise_memory_limit('admin');
    }
    ignore_user_abort(true);

    $written = 0;
    $truncated = false;
    $pageNum = 1;
    while ($written < $maxRows) {
      $batch = call_user_func($fetchPage, $pageNum);
      if (!is_array($batch) || empty($batch)) {
        break;
      }
      if ($written + count($batch) > $maxRows) {
        $batch = array_slice($batch, 0, $maxRows - $written);
        $truncated = true;
      }
      self::writeRows($out, $batch);
      $written += count($batch);
      if ($truncated) {
        break;
      }
      if (function_exists('flush')) {
        @flush();
      }
      $pageNum++;
    }

    // Detect truncation when a full batch was written at exactly the cap (more rows may exist).
    if (!$truncated && $written >= $maxRows) {
      $nextBatch = call_user_func($fetchPage, $pageNum);
      if (is_array($nextBatch) && !empty($nextBatch)) {
        $truncated = true;
      }
    }

    if ($truncated) {
      self::writeTruncationNotice($out, $maxRows);
    }

    self::endDownload($out);
    return ['truncated' => $truncated, 'written' => $written];
  }

  /**
   * Prefix risky cell values so spreadsheet apps do not treat them as formulas.
   */
  public static function sanitizeCsvCell(string $value): string {
    if ($value === '') {
      return '';
    }
    $first = $value[0];
    if ($first === '=' || $first === '+' || $first === '-' || $first === '@' || $first === "\t" || $first === "\r") {
      return "'" . $value;
    }
    return $value;
  }

  /**
   * @return resource|false
   */
  private static function beginDownload(string $filename) {
    $filename = sanitize_file_name($filename);
    if ($filename === '') {
      $filename = 'export.csv';
    }

    while (ob_get_level() > 0) {
      ob_end_clean();
    }

    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    // UTF-8 BOM for Excel
    echo "\xEF\xBB\xBF";

    $out = fopen('php://output', 'w');
    if ($out === false) {
      return false;
    }
    fputcsv($out, self::headers());
    return $out;
  }

  /**
   * @param resource $out
   * @param array<int, array<string, mixed>> $rows
   */
  private static function writeRows($out, array $rows): void {
    foreach ($rows as $row) {
      fputcsv($out, self::rowToValues($row));
    }
  }

  /**
   * @param resource $out
   */
  private static function writeTruncationNotice($out, int $maxRows): void {
    $message = sprintf(
      /* translators: %d: maximum number of exported rows */
      __('NOTE: Export truncated at %d rows. Narrow your filters and export again for remaining rows.', 'contribution-order-xero-report'),
      $maxRows
    );
    $cells = array_fill(0, count(self::headers()), '');
    $cells[0] = self::sanitizeCsvCell($message);
    fputcsv($out, $cells);
  }

  /**
   * @param resource $out
   */
  private static function endDownload($out): void {
    fclose($out);
  }

  /**
   * @return string[]
   */
  private static function headers(): array {
    return [
      'Contribution ID',
      'Contact ID',
      'Contact email',
      'Contact display name',
      'Order ID',
      'Order source',
      'Receive date',
      'Contribution status',
      'Order status',
      'Amount',
      'Currency',
      'Xero update queued',
      'Last sync',
      'Error',
      'Xero invoice ID',
      'Sync status',
      'AccountInvoice row ID',
    ];
  }

  /**
   * @param array<string, mixed> $row
   * @return string[]
   */
  private static function rowToValues(array $row): array {
    $orderId = (int) ($row['order_id'] ?? 0);
    $amount = number_format((float) ($row['total_amount'] ?? 0), 2, '.', '');
    $currency = (string) ($row['currency'] ?? '');
    $amountCell = trim($currency . ' ' . $amount);

    $aiRow = (int) ($row['account_invoice_row_id'] ?? 0);
    $queued = '';
    if ($aiRow <= 0) {
      $queued = 'N/A';
    } else {
      $queued = !empty($row['accounts_needs_update']) ? 'Yes' : 'No';
    }

    $lastSync = trim((string) ($row['last_sync_date'] ?? ''));
    if ($lastSync === '' || $lastSync === '0000-00-00 00:00:00') {
      $lastSync = '';
    } else {
      $lastSync = substr($lastSync, 0, 19);
    }

    $error = CORX_Report_Table::formatErrorDataForDisplay((string) ($row['error_data'] ?? ''), 2000);

    $values = [
      (string) ((int) ($row['contribution_id'] ?? 0)),
      (string) ((int) ($row['contact_id'] ?? 0)),
      (string) ($row['email'] ?? ''),
      (string) ($row['display_name'] ?? ''),
      $orderId > 0 ? (string) $orderId : '',
      (string) ($row['order_source'] ?? ''),
      (string) ($row['receive_date'] ?? ''),
      (string) ($row['contribution_status'] ?? ''),
      (string) ($row['order_status'] ?? ''),
      $amountCell,
      $currency,
      $queued,
      $lastSync,
      $error,
      trim((string) ($row['accounts_invoice_id'] ?? '')),
      (string) ($row['sync_message'] ?? ''),
      $aiRow > 0 ? (string) $aiRow : '',
    ];

    return array_map([self::class, 'sanitizeCsvCell'], $values);
  }
}
