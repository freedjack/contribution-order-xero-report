<?php
/**
 * Smoke-test report SQL when CiviCRM lives in a different MySQL database than WordPress.
 *
 * Recommended (from WordPress root, with WP-CLI):
 *
 *   wp eval-file wp-content/plugins/contribution-order-xero-report/scripts/corx-test-cross-db-queries.php
 *
 * Standalone (path must be the directory that contains wp-load.php):
 *
 *   php wp-content/plugins/contribution-order-xero-report/scripts/corx-test-cross-db-queries.php /path/to/wordpress
 *
 * Exit code 0 = both test queries succeeded; 1 = failure (see JSON stderr/stdout).
 *
 * @package Contribution_Order_Xero_Report
 */

declare(strict_types=1);

$wpLoad = null;
if (defined('ABSPATH')) {
  $wpLoad = ABSPATH . 'wp-load.php';
} elseif (!empty($argv[1])) {
  $root = rtrim((string) $argv[1], '/');
  $wpLoad = $root . '/wp-load.php';
} else {
  // From …/wp-content/plugins/contribution-order-xero-report/scripts → four levels up to WP root.
  $candidate = dirname(__DIR__, 4) . '/wp-load.php';
  if (is_readable($candidate)) {
    $wpLoad = $candidate;
  }
}

if (!$wpLoad || !is_readable($wpLoad)) {
  fwrite(STDERR, "Could not load WordPress. Use one of:\n");
  fwrite(STDERR, "  wp eval-file wp-content/plugins/contribution-order-xero-report/scripts/corx-test-cross-db-queries.php\n");
  fwrite(STDERR, "  php " . ($argv[0] ?? 'corx-test-cross-db-queries.php') . " /path/to/wordpress\n");
  exit(1);
}

require_once $wpLoad;

if (!function_exists('civicrm_initialize')) {
  fwrite(STDERR, "civicrm_initialize() not found — is CiviCRM enabled?\n");
  exit(1);
}

if (!class_exists('CORX_Report_Query', false)) {
  require_once dirname(__DIR__) . '/contribution-order-xero-report.php';
}

$query = new CORX_Report_Query();
$result = $query->smokeTestSqlListingConnection();

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

exit(!empty($result['ok']) ? 0 : 1);
