<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 5 (Customers, POS, Sales, Credit Notes, Returns)
 * Run: C:\xampp\php\php.exe scripts\test_phase5.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Env;
use App\Core\ValidationException;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\InventoryService;
use App\Services\SalesService;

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

// Clean slate for deterministic sales tests (also clear Phase 6 receipt/adjustment tables if migrated so repeat runs are idempotent)
$existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['customer_adjustments', 'receipt_allocations', 'payment_receipts', 'credit_notes', 'sales_return_items', 'sales_returns', 'delivery_items', 'delivery_challans', 'sale_payments', 'sale_items', 'sales', 'quotation_items', 'quotations'] as $tbl) {
    if (in_array($tbl, $existingTables, true)) {
        $pdo->exec("TRUNCATE TABLE `{$tbl}`");
    }
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

// Ensure sufficient pipe stock in WH 1 Variant 1
$inv = new InventoryService();
$curStock = (float) ($pdo->query("SELECT COALESCE(quantity, 0) FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 1")->fetchColumn() ?: 0);
if ($curStock < 30.0) {
    $inv->receiveStock([
        'business_id' => 1, 'warehouse_id' => 1, 'variant_id' => 1, 'unit_id' => 1,
        'qty' => '10', 'unit_cost' => '285.00', 'movement_type' => 'opening', 'notes' => 'Phase 5 seed stock',
    ]);
}
$stockStart = (float) $pdo->query("SELECT quantity FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 1")->fetchColumn();

// 1. Verify Phase 5 tables exist
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$phase5Tables = [
    'customers', 'quotations', 'quotation_items', 'sales_orders', 'sales_order_items',
    'sales', 'sale_items', 'sale_payments', 'delivery_challans', 'delivery_items',
    'sales_returns', 'sales_return_items', 'credit_notes',
];
assertTrue(empty(array_diff($phase5Tables, $tables)), 'All 13 Phase 5 tables exist');

$salesSvc = new SalesService();
$saleModel = new Sale();
$custModel = new Customer();

// 2. Credit Sale (Intra-state Customer 2, Retail tier, 2 MTR of Variant 1 @ ₹120 + 18% GST = ₹283.00 rounded)
$saleId = $salesSvc->createSale(1, [
    'customer_id' => 2,
    'warehouse_id' => 1,
    'invoice_date' => date('Y-m-d'),
    'price_tier' => 'retail',
    'is_gst' => 1,
    'client_uuid' => 'qa-sale-uuid-001',
    'items' => [[
        'variant_id' => 1,
        'unit_id' => 2, // MTR
        'qty' => '2',
    ]],
]);

$sale = $saleModel->findFull(1, $saleId);
assertTrue(
    $sale !== null &&
    $sale['taxable_total'] === '240.00' &&
    $sale['cgst_total'] === '21.60' &&
    $sale['sgst_total'] === '21.60' &&
    $sale['grand_total'] === '283.00' &&
    $sale['balance_due'] === '283.00',
    'Server calculates retail credit GST invoice exact (₹240 + ₹21.60 CGST + ₹21.60 SGST = ₹283.00)'
);

$stockAfterSale = (float) $pdo->query("SELECT quantity FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 1")->fetchColumn();
assertTrue(abs(($stockStart - $stockAfterSale) - 2.0) < 0.0001, 'Stock deducted by 2.0000 MTR on sale');
assertTrue($custModel->getOutstandingBalance(2) === '283.00', 'Customer 2 outstanding balance updated to ₹283.00');

// 3. Idempotency check (same client_uuid returns existing saleId without re-deducting stock)
$dupId = $salesSvc->createSale(1, [
    'customer_id' => 2,
    'warehouse_id' => 1,
    'invoice_date' => date('Y-m-d'),
    'price_tier' => 'retail',
    'is_gst' => 1,
    'client_uuid' => 'qa-sale-uuid-001',
    'items' => [['variant_id' => 1, 'unit_id' => 2, 'qty' => '2']],
]);
$stockAfterDup = (float) $pdo->query("SELECT quantity FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 1")->fetchColumn();
assertTrue($dupId === $saleId && abs($stockAfterDup - $stockAfterSale) < 0.0001, 'Duplicate client_uuid prevented double invoice & stock deduction');

// 4. Inter-State Wholesale Split Payment Sale (Customer 3 Gujarat State 24, 1 PCS = 3 MTR @ ₹108*3=₹324 + 18% IGST ₹58.32 = ₹382.00)
$wsSaleId = $salesSvc->createSale(1, [
    'customer_id' => 3,
    'warehouse_id' => 1,
    'invoice_date' => date('Y-m-d'),
    'price_tier' => 'wholesale',
    'sale_mode' => 'wholesale',
    'is_gst' => 1,
    'items' => [['variant_id' => 1, 'unit_id' => 1, 'qty' => '1']],
    'payments' => [
        ['payment_mode' => 'cash', 'amount' => '200.00'],
        ['payment_mode' => 'upi', 'amount' => '182.00'],
    ],
]);
$wsSale = $saleModel->findFull(1, $wsSaleId);
assertTrue(
    (int) $wsSale['is_inter_state'] === 1 &&
    $wsSale['taxable_total'] === '324.00' &&
    $wsSale['igst_total'] === '58.32' &&
    $wsSale['grand_total'] === '382.00' &&
    $wsSale['payment_status'] === 'paid',
    'Wholesale inter-state IGST + unit price scaling (1 PCS=3 MTR) + split payment exact'
);

// 5. Partial Sales Return + Credit Note + Restock Test (Return 1 MTR from Sale 1 -> ₹141.60)
$retId = $salesSvc->createSalesReturn(1, [
    'sale_id' => $saleId,
    'return_date' => date('Y-m-d'),
    'restock_inventory' => 1,
    'refund_mode' => 'credit_adjustment',
    'reason' => 'Excess pipe returned',
    'items' => [[
        'sale_item_id' => $sale['items'][0]['id'],
        'unit_id' => 2,
        'qty' => '1',
    ]],
]);
$stockAfterRet = (float) $pdo->query("SELECT quantity FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 1")->fetchColumn();
$custBalAfterRet = $custModel->getOutstandingBalance(2);
assertTrue(
    $retId > 0 &&
    abs(($stockAfterRet - ($stockAfterSale - 3.0)) - 1.0) < 0.0001 &&
    $custBalAfterRet === '141.40',
    "Partial sales return restocks +1.0000 MTR and adjusts Customer 2 balance to ₹141.40 (got {$custBalAfterRet})"
);

// Prevent returning more than remaining quantity
$overReturnBlocked = false;
try {
    $salesSvc->createSalesReturn(1, [
        'sale_id' => $saleId,
        'return_date' => date('Y-m-d'),
        'items' => [['sale_item_id' => $sale['items'][0]['id'], 'unit_id' => 2, 'qty' => '5']],
    ]);
} catch (ValidationException) {
    $overReturnBlocked = true;
}
assertTrue($overReturnBlocked, 'Over-returning more than remaining sold quantity is blocked');

// 6. Walk-in customer credit guard
$walkInBlocked = false;
try {
    $salesSvc->createSale(1, [
        'customer_id' => 1, 'warehouse_id' => 1, 'invoice_date' => date('Y-m-d'), 'price_tier' => 'retail',
        'items' => [['variant_id' => 1, 'unit_id' => 2, 'qty' => '1']],
    ]);
} catch (ValidationException) {
    $walkInBlocked = true;
}
assertTrue($walkInBlocked, 'Walk-in cash customer cannot create unpaid credit sale');

// 7. Controlled Cancellation / Reversal restores stock
$salesSvc->cancelSale(1, $wsSaleId, 'QA reversal test');
$wsAfterCancel = $saleModel->findFull(1, $wsSaleId);
$stockAfterCancel = (float) $pdo->query("SELECT quantity FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 1")->fetchColumn();
assertTrue(
    $wsAfterCancel['status'] === 'cancelled' && abs(($stockAfterCancel - $stockAfterRet) - 3.0) < 0.0001,
    'Controlled sale cancellation restores +3.0000 MTR stock and marks invoice cancelled'
);

// 8. API v1 & Web UI Routes Check
$login = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => ['identifier' => 'owner', 'password' => 'Owner@12345', 'device_uuid' => 'test-uuid-p5', 'device_name' => 'Phase5 QA'],
]);
$token = json_decode($login['body'], true)['data']['token'] ?? '';
$authHdr = ["Authorization: Bearer {$token}", 'Accept: application/json'];

foreach (['/api/v1/customers', '/api/v1/sales', "/api/v1/sales/{$saleId}", '/api/v1/quotations'] as $ep) {
    $res = httpReq('GET', $baseUrl . $ep, ['headers' => $authHdr]);
    assertTrue($res['status'] === 200, "GET {$ep} returns 200", "HTTP {$res['status']}");
}
httpReq('POST', $baseUrl . '/api/v1/auth/logout', ['headers' => $authHdr]);
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'test-uuid-p5'");

$cookie = tempnam(sys_get_temp_dir(), 'p5_cookie_');
$lp = httpReq('GET', $baseUrl . '/login', ['cookie_file' => $cookie]);
preg_match('/name="_csrf"\s+value="([^"]+)"/', $lp['body'], $m);
$wl = httpReq('POST', $baseUrl . '/login', [
    'cookie_file' => $cookie, 'follow' => true,
    'form' => ['_csrf' => $m[1] ?? '', 'identifier' => 'owner', 'password' => 'Owner@12345'],
]);
assertTrue($wl['status'] === 200 && str_contains($wl['body'], 'Dashboard'), 'Web login succeeded for Phase 5 UI verification');

foreach (['/pos', '/sales', "/sales/{$saleId}", '/sales/quotations', '/sales/returns', '/sales/challans', '/customers'] as $wr) {
    $r = httpReq('GET', $baseUrl . $wr, ['cookie_file' => $cookie]);
    assertTrue($r['status'] === 200, "GET {$wr} returns 200", "HTTP {$r['status']}");
}

@unlink($cookie);
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
