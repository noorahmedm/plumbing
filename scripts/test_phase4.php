<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 4 (Suppliers, Purchases, Landed Cost, Returns)
 * Run: C:\xampp\php\php.exe scripts\test_phase4.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Env;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Services\SupplierService;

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

// Clean slate for deterministic purchase tests
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['purchase_return_items', 'purchase_returns', 'purchase_payments', 'purchase_items', 'purchases', 'purchase_order_items', 'purchase_orders'] as $tbl) {
    $pdo->exec("TRUNCATE TABLE `{$tbl}`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

// 1. Verify Phase 4 tables exist
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$phase4Tables = [
    'suppliers', 'purchase_orders', 'purchase_order_items', 'goods_receipts',
    'purchases', 'purchase_items', 'purchase_payments', 'purchase_returns', 'purchase_return_items',
];
assertTrue(empty(array_diff($phase4Tables, $tables)), 'All 9 Phase 4 tables exist');

$purService = new PurchaseService();
$supModel = new Supplier();
$purModel = new Purchase();

$beforeStock = (float) ($pdo->query("SELECT COALESCE(quantity, 0) FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 4")->fetchColumn() ?: 0);

// 2. Credit Purchase Test (Intra-state Supplier 1, State 27 -> CGST+SGST, + Freight Landed Cost)
$purId = $purService->createPurchase(1, [
    'supplier_id' => 1,
    'warehouse_id' => 1,
    'supplier_invoice_no' => 'QA-AST-001',
    'purchase_date' => date('Y-m-d'),
    'freight_charges' => '50.00',
    'other_charges' => '0.00',
    'paid_amount' => '0.00',
    'is_gst' => 1,
    'items' => [[
        'variant_id' => 4,
        'unit_id' => 1,
        'qty' => '10',
        'unit_price' => '70.00',
        'discount_amount' => '0.00',
    ]],
]);

$purchase = $purModel->findFull(1, $purId);
assertTrue(
    $purchase !== null &&
    $purchase['taxable_total'] === '700.00' &&
    $purchase['cgst_total'] === '63.00' &&
    $purchase['sgst_total'] === '63.00' &&
    $purchase['igst_total'] === '0.00' &&
    $purchase['grand_total'] === '876.00' &&
    $purchase['items'][0]['landed_unit_cost'] === '75.00',
    'Intra-state credit purchase GST (CGST+SGST) and landed cost ₹75.00 calculated server-side'
);

$afterStock = (float) $pdo->query("SELECT quantity FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 4")->fetchColumn();
assertTrue(abs(($afterStock - $beforeStock) - 10.0) < 0.0001, 'Inventory increased by +10.0000 PCS on purchase');

$supBal1 = $supModel->getOutstandingBalance(1);
assertTrue($supBal1 === '876.00', "Supplier 1 payable increased to ₹876.00 (got {$supBal1})");

// 3. Inter-state Purchase Test (Supplier 2, Gujarat State 24 -> IGST 18%)
$purInterId = $purService->createPurchase(1, [
    'supplier_id' => 2,
    'warehouse_id' => 1,
    'purchase_date' => date('Y-m-d'),
    'paid_amount' => '0.00',
    'is_gst' => 1,
    'items' => [[
        'variant_id' => 5,
        'unit_id' => 1,
        'qty' => '5',
        'unit_price' => '320.00',
    ]],
]);
$interPur = $purModel->findFull(1, $purInterId);
assertTrue(
    (int) $interPur['is_inter_state'] === 1 &&
    $interPur['igst_total'] === '288.00' &&
    $interPur['cgst_total'] === '0.00' &&
    $interPur['grand_total'] === '1888.00',
    'Inter-state credit purchase records IGST ₹288.00 and Grand Total ₹1888.00'
);

// 4. Partial Supplier Payment Test
(new SupplierService())->recordPayment(1, 1, [
    'purchase_id' => $purId,
    'payment_date' => date('Y-m-d'),
    'payment_mode' => 'upi',
    'reference_no' => 'UTR123456',
    'amount' => '376.00',
]);
$purAfterPay = $purModel->findFull(1, $purId);
assertTrue(
    $purAfterPay['paid_amount'] === '376.00' &&
    $purAfterPay['balance_due'] === '500.00' &&
    $purAfterPay['payment_status'] === 'partial' &&
    $supModel->getOutstandingBalance(1) === '500.00',
    'Partial supplier payment reduces bill & supplier payable to ₹500.00'
);

// 5. Purchase Return / Debit Note Test
$retId = $purService->createPurchaseReturn(1, [
    'supplier_id' => 1,
    'warehouse_id' => 1,
    'purchase_id' => $purId,
    'return_date' => date('Y-m-d'),
    'reason' => 'Damaged threads',
    'items' => [[
        'purchase_item_id' => $purchase['items'][0]['id'],
        'variant_id' => 4,
        'unit_id' => 1,
        'qty' => '2',
        'unit_price' => '70.00',
    ]],
]);
$afterReturnStock = (float) $pdo->query("SELECT quantity FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 4")->fetchColumn();
$supBalAfterRet = $supModel->getOutstandingBalance(1);
assertTrue(
    $retId > 0 &&
    abs(($afterReturnStock - $beforeStock) - 8.0) < 0.0001 &&
    $supBalAfterRet === '334.80',
    "Purchase return deducts 2 PCS and reduces Supplier 1 payable to ₹334.80 (got {$supBalAfterRet})"
);

// 6. API v1 & Web Routes Check
$login = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => ['identifier' => 'owner', 'password' => 'Owner@12345', 'device_uuid' => 'test-uuid-p4', 'device_name' => 'Phase4 QA'],
]);
$token = json_decode($login['body'], true)['data']['token'] ?? '';
$authHdr = ["Authorization: Bearer {$token}", 'Accept: application/json'];

foreach (['/api/v1/suppliers', '/api/v1/suppliers/1/ledger', '/api/v1/purchases', "/api/v1/purchases/{$purId}"] as $ep) {
    $res = httpReq('GET', $baseUrl . $ep, ['headers' => $authHdr]);
    assertTrue($res['status'] === 200, "GET {$ep} returns 200", "HTTP {$res['status']}");
}
httpReq('POST', $baseUrl . '/api/v1/auth/logout', ['headers' => $authHdr]);
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'test-uuid-p4'");

$cookie = tempnam(sys_get_temp_dir(), 'p4_cookie_');
$lp = httpReq('GET', $baseUrl . '/login', ['cookie_file' => $cookie]);
preg_match('/name="_csrf"\s+value="([^"]+)"/', $lp['body'], $m);
$webLogin = httpReq('POST', $baseUrl . '/login', [
    'cookie_file' => $cookie,
    'follow' => true,
    'form' => ['_csrf' => $m[1] ?? '', 'identifier' => 'owner', 'password' => 'Owner@12345'],
]);
assertTrue($webLogin['status'] === 200 && str_contains($webLogin['body'], 'Dashboard'), 'Web login succeeds for Phase 4 UI verification');

foreach (['/suppliers', '/suppliers/1/ledger', '/purchases', '/purchases/create', "/purchases/{$purId}", '/purchases/orders', '/purchases/returns'] as $wr) {
    $r = httpReq('GET', $baseUrl . $wr, ['cookie_file' => $cookie]);
    assertTrue($r['status'] === 200, "GET {$wr} returns 200", "HTTP {$r['status']}");
}

@unlink($cookie);
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
