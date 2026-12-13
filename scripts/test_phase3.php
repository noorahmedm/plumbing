<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 3 (Inventory Engine & Pipe-Cutting)
 * Run: C:\xampp\php\php.exe scripts\test_phase3.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Env;
use App\Core\ValidationException;
use App\Services\InventoryService;

$app = new App();
$app->boot();

$baseUrl = rtrim((string) Env::get('APP_URL', 'http://localhost/plumbing'), '/');
$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " -> {$detail}" : '') . "\n";
    }
}

function httpReq(string $method, string $url, array $options = []): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
    } elseif ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    }
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $options['follow'] ?? false);
    if (!empty($options['cookie_file'])) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $options['cookie_file']);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $options['cookie_file']);
    }
    $headers = $options['headers'] ?? [];
    if (isset($options['json'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($options['json']));
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Accept: application/json';
    } elseif (isset($options['form'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($options['form']));
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $body = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $body];
}

$pdo = Database::connection();

// Clean slate for deterministic inventory tests
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['stock_count_items', 'stock_counts', 'stock_transfer_items', 'stock_transfers', 'stock_adjustment_items', 'stock_adjustments', 'stock_movements', 'stock_lots', 'stock_balances', 'stock_reservations'] as $tbl) {
    $pdo->exec("TRUNCATE TABLE `{$tbl}`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

// 1. Verify all 13 Phase 3 tables exist
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$phase3Tables = [
    'warehouses', 'warehouse_locations', 'stock_batches', 'stock_balances',
    'stock_lots', 'stock_movements', 'stock_adjustments', 'stock_adjustment_items',
    'stock_transfers', 'stock_transfer_items', 'stock_reservations',
    'stock_counts', 'stock_count_items',
];
assertTrue(empty(array_diff($phase3Tables, $tables)), 'All 13 Phase 3 tables exist');

$inv = new InventoryService();

// 2. CRITICAL INVENTORY TEST (Section 14)
// Purchase/Receive: 10 pieces x 3 meters = 30 meters (Variant 1 = Astral CPVC 20mm x 3MTR, Unit 1 = PCS, Unit 2 = MTR)
$rec = $inv->receiveStock([
    'business_id' => 1,
    'warehouse_id' => 1,
    'variant_id' => 1,
    'unit_id' => 1, // PCS (1 PCS = 3 MTR)
    'qty' => '10',
    'unit_cost' => '285.00', // 95/mtr * 3m
    'movement_type' => 'purchase',
    'notes' => 'Critical test purchase 10x3m',
]);
assertTrue($rec['base_qty'] === '30.0000' && $rec['balance_after'] === '30.0000', 'Receive 10 PCS (3m each) = 30.0000 MTR');

// Deduct/Sale: 2 meters
$ded = $inv->deductStock([
    'business_id' => 1,
    'warehouse_id' => 1,
    'variant_id' => 1,
    'unit_id' => 2, // MTR
    'qty' => '2',
    'movement_type' => 'sale',
    'notes' => 'Critical test sale 2m',
]);
assertTrue($ded['base_qty_deducted'] === '2.0000' && $ded['balance_after'] === '28.0000', 'Deduct 2 MTR leaves exactly 28.0000 MTR');

// Verify whole pipes + cut remnant integrity (no stock duplication)
$lotSummary = $pdo->query("
    SELECT lot_type, COALESCE(SUM(pieces_remaining), 0) AS pieces, COALESCE(SUM(total_length_remaining), 0) AS total_len
    FROM stock_lots
    WHERE warehouse_id = 1 AND variant_id = 1 AND status = 'available'
    GROUP BY lot_type
")->fetchAll(PDO::FETCH_UNIQUE);

assertTrue(
    (int) ($lotSummary['full_pipe']['pieces'] ?? 0) === 9 &&
    number_format((float) ($lotSummary['full_pipe']['total_len'] ?? 0), 4, '.', '') === '27.0000',
    '9 whole 3m pipes remain (27.0000 MTR)'
);
assertTrue(
    (int) ($lotSummary['cut_remnant']['pieces'] ?? 0) === 1 &&
    number_format((float) ($lotSummary['cut_remnant']['total_len'] ?? 0), 4, '.', '') === '1.0000',
    '1 cut remnant of 1.0000 MTR tracked accurately'
);

// Next sale of 1 MTR should consume the 1.0000m cut remnant first without cutting another full pipe!
$dedRemnant = $inv->deductStock([
    'business_id' => 1,
    'warehouse_id' => 1,
    'variant_id' => 1,
    'unit_id' => 2,
    'qty' => '1',
    'movement_type' => 'sale',
]);
$remLeft = (int) $pdo->query("SELECT COUNT(*) FROM stock_lots WHERE variant_id = 1 AND lot_type = 'cut_remnant' AND status = 'available'")->fetchColumn();
assertTrue($dedRemnant['balance_after'] === '27.0000' && $remLeft === 0, 'Selling 1 MTR consumes cut remnant first, leaving 9 whole pipes (27.0000 MTR)');

// 3. Negative Stock Prevention Test
$negBlocked = false;
try {
    $inv->deductStock([
        'business_id' => 1,
        'warehouse_id' => 1,
        'variant_id' => 1,
        'unit_id' => 2,
        'qty' => '500',
        'movement_type' => 'sale',
    ]);
} catch (ValidationException) {
    $negBlocked = true;
}
assertTrue($negBlocked, 'Negative stock is strictly prevented');

// 4. Warehouse Transfer Test (Transfer 1 PCS = 3 MTR from WH 1 to WH 2)
$inv->transferStock(1, [
    'from_warehouse_id' => 1,
    'to_warehouse_id' => 2,
    'variant_id' => 1,
    'unit_id' => 1,
    'qty' => '1',
    'notes' => 'Transfer 1 pipe to godown',
]);
$wh1Qty = $pdo->query('SELECT quantity FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 1')->fetchColumn();
$wh2Qty = $pdo->query('SELECT quantity FROM stock_balances WHERE warehouse_id = 2 AND variant_id = 1')->fetchColumn();
assertTrue($wh1Qty === '24.0000' && $wh2Qty === '3.0000', 'Warehouse transfer atomic: WH1=24.0000, WH2=3.0000');

// 5. Physical Count Verification Test
$inv->recordPhysicalCount(1, 2, 1, '2.5000', 'Physical cycle count');
$wh2AfterCount = $pdo->query('SELECT quantity FROM stock_balances WHERE warehouse_id = 2 AND variant_id = 1')->fetchColumn();
assertTrue($wh2AfterCount === '2.5000', 'Physical stock count variance adjusts WH2 balance to 2.5000');

// 6. API & Web Endpoints Check
$login = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => ['identifier' => 'owner', 'password' => 'Owner@12345', 'device_uuid' => 'test-uuid-p3', 'device_name' => 'Phase3 QA'],
]);
$token = json_decode($login['body'], true)['data']['token'] ?? '';
$authHdr = ["Authorization: Bearer {$token}", 'Accept: application/json'];

foreach (['/api/v1/inventory', '/api/v1/inventory/lots', '/api/v1/inventory/movements', '/api/v1/inventory/low-stock'] as $ep) {
    $res = httpReq('GET', $baseUrl . $ep, ['headers' => $authHdr]);
    assertTrue($res['status'] === 200, "GET {$ep} returns 200");
}

$apiAdj = httpReq('POST', $baseUrl . '/api/v1/inventory/adjustments', [
    'headers' => $authHdr,
    'json' => [
        'warehouse_id' => 1,
        'variant_id' => 4,
        'unit_id' => 1,
        'reason_type' => 'opening',
        'qty' => '25',
        'unit_cost' => '70.00',
        'notes' => 'Opening elbow stock via API',
    ],
]);
assertTrue($apiAdj['status'] === 201, 'POST /api/v1/inventory/adjustments returns 201');

httpReq('POST', $baseUrl . '/api/v1/auth/logout', ['headers' => $authHdr]);
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'test-uuid-p3'");

$cookie = tempnam(sys_get_temp_dir(), 'p3_cookie_');
$lp = httpReq('GET', $baseUrl . '/login', ['cookie_file' => $cookie]);
preg_match('/name="_csrf"\s+value="([^"]+)"/', $lp['body'], $m);
httpReq('POST', $baseUrl . '/login', ['cookie_file' => $cookie, 'follow' => true, 'form' => ['_csrf' => $m[1] ?? '', 'identifier' => 'owner', 'password' => 'Owner@12345']]);

foreach (['/inventory', '/inventory/lots', '/inventory/movements', '/inventory/adjustments', '/inventory/warehouses'] as $wr) {
    $r = httpReq('GET', $baseUrl . $wr, ['cookie_file' => $cookie]);
    assertTrue($r['status'] === 200, "GET {$wr} returns 200");
}

@unlink($cookie);
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
