<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

if (!defined('ABSPATH')) {
  define('ABSPATH', dirname(__DIR__) . '/stubs/');
}

final class Test_CORX_Report_Csv extends TestCase {

  public function test_sanitize_csv_cell_prefixes_formula_characters(): void {
    $this->assertSame("'=1+1", CORX_Report_Csv::sanitizeCsvCell('=1+1'));
    $this->assertSame("'+123", CORX_Report_Csv::sanitizeCsvCell('+123'));
    $this->assertSame("'-456", CORX_Report_Csv::sanitizeCsvCell('-456'));
    $this->assertSame("'@SUM(A1)", CORX_Report_Csv::sanitizeCsvCell('@SUM(A1)'));
  }

  public function test_sanitize_csv_cell_leaves_safe_values_unchanged(): void {
    $this->assertSame('john@example.com', CORX_Report_Csv::sanitizeCsvCell('john@example.com'));
    $this->assertSame('Synced', CORX_Report_Csv::sanitizeCsvCell('Synced'));
    $this->assertSame('', CORX_Report_Csv::sanitizeCsvCell(''));
  }
}
