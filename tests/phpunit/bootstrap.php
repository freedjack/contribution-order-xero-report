<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
  define('ABSPATH', dirname(__DIR__, 2) . '/tests/phpunit/stubs/');
}

if (!defined('CORX_REPORT_VERSION')) {
  define('CORX_REPORT_VERSION', '1.0.0-test');
  define('CORX_REPORT_DIR', dirname(__DIR__, 2) . '/');
  define('CORX_REPORT_URL', 'http://example.test/wp-content/plugins/contribution-order-xero-report/');
}

if (!class_exists('WP_List_Table')) {
  require_once ABSPATH . 'class-wp-list-table.php';
}

if (!function_exists('esc_html')) {
  function esc_html($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
  }
}

if (!function_exists('esc_attr')) {
  function esc_attr($text) {
    return esc_html($text);
  }
}

if (!function_exists('esc_url')) {
  function esc_url($url) {
    return (string) $url;
  }
}

if (!function_exists('__')) {
  function __($text, $domain = 'default') {
    return $text;
  }
}

if (!function_exists('_n')) {
  function _n($single, $plural, $number, $domain = 'default') {
    return $number === 1 ? $single : $plural;
  }
}

if (!function_exists('wp_json_encode')) {
  function wp_json_encode($data, $options = 0, $depth = 512) {
    return json_encode($data, $options, $depth);
  }
}

require_once dirname(__DIR__, 2) . '/includes/class-corx-link-builder.php';
require_once dirname(__DIR__, 2) . '/includes/class-corx-invoice-detach.php';
require_once dirname(__DIR__, 2) . '/includes/class-corx-report-query.php';
require_once dirname(__DIR__, 2) . '/includes/class-corx-report-csv.php';
require_once dirname(__DIR__, 2) . '/includes/class-corx-report-table.php';

require_once __DIR__ . '/includes/test-wpdb.php';
require_once __DIR__ . '/includes/reflection-helper.php';
