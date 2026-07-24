<?php

defined('ABSPATH') || exit;

/**
 * Reports whether required WooCommerce / CiviCRM / integration dependencies are available.
 */
class CORX_Dependencies {

  /**
   * @return string[] Human-readable labels for missing dependencies.
   */
  public static function getMissing(): array {
    $missing = [];

    if (!class_exists('WooCommerce')) {
      $missing[] = 'WooCommerce';
    }

    if (!function_exists('civicrm_api') && !function_exists('civicrm_initialize')) {
      $missing[] = 'CiviCRM for WordPress';
    }

    if (!function_exists('WPCV_WCI')) {
      $missing[] = 'wpcv-woo-civi-integration';
    }

    if (!self::hasCivixeroAccountInvoice()) {
      $missing[] = 'nz.co.fuzion.civixero (CiviCRM extension)';
    }

    return $missing;
  }

  public static function allPresent(): bool {
    return empty(self::getMissing());
  }

  private static function hasCivixeroAccountInvoice(): bool {
    if (!self::bootstrapCivi()) {
      return false;
    }

    try {
      $result = civicrm_api('AccountInvoice', 'getfields', [
        'version' => 3,
        'action' => 'get',
      ]);
      return empty($result['is_error']);
    } catch (\Throwable $e) {
      return false;
    }
  }

  private static function bootstrapCivi(): bool {
    if (function_exists('WPCV_WCI')) {
      $wpcv = call_user_func('WPCV_WCI');
      if (is_object($wpcv) && method_exists($wpcv, 'boot_civi')) {
        return (bool) $wpcv->boot_civi();
      }
    }
    if (!defined('CIVICRM_UF') && function_exists('civicrm_initialize')) {
      call_user_func('civicrm_initialize');
    }
    return function_exists('civicrm_api');
  }
}
