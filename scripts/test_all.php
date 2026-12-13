<?php
declare(strict_types=1);

/**
 * Master Verification Runner (Migrations + Phases 1..10)
 * Run: C:\xampp\php\php.exe scripts\test_all.php
 */

$rootDir = dirname(__DIR__);
$phpBin = PHP_BINARY ?: 'php';

$scripts = [
    'Database Migrations' => 'database/migrate.php',
    'Phase 1: Foundation & Auth' => 'scripts/test_phase1.php',
    'Phase 2: Catalog, Units & GST' => 'scripts/test_phase2.php',
    'Phase 3: Inventory & Pipe Cut-Length' => 'scripts/test_phase3.php',
    'Phase 4: Suppliers & Purchases' => 'scripts/test_phase4.php',
    'Phase 5: Customers, POS & Sales' => 'scripts/test_phase5.php',
    'Phase 6: Customer Khata & Collections' => 'scripts/test_phase6.php',
    'Phase 7: Double-Entry Accounting & Financials' => 'scripts/test_phase7.php',
    'Phase 8: GST Reports, Print, PDF & Backups' => 'scripts/test_phase8.php',
    'Phase 9: Android Project & API Contract' => 'scripts/test_phase9_api_contract.php',
    'Phase 10: Offline Sync, Conflicts & CI/Docs' => 'scripts/test_phase10.php',
];

$overallPass = true;
$summaries = [];

foreach ($scripts as $label => $relPath) {
    $fullPath = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
    echo "=== Running {$label} ({$relPath}) ===\n";

    $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($fullPath);
    $output = [];
    $exitCode = 0;
    exec($cmd . ' 2>&1', $output, $exitCode);
    $text = implode("\n", $output);
    echo $text . "\n\n";

    $summaryLine = 'exit=' . $exitCode;
    if (preg_match('/Summary:\s*(.+)$/m', $text, $m)) {
        $summaryLine = trim($m[1]);
    }
    $summaries[] = [
        'label' => $label,
        'exit' => $exitCode,
        'summary' => $summaryLine,
    ];

    if ($exitCode !== 0) {
        $overallPass = false;
    }
}

echo "==================== MASTER TEST SUMMARY ====================\n";
foreach ($summaries as $s) {
    $badge = $s['exit'] === 0 ? '[PASS]' : '[FAIL]';
    echo sprintf("%-6s %-45s %s\n", $badge, $s['label'], $s['summary']);
}
echo "=============================================================\n";

exit($overallPass ? 0 : 1);
