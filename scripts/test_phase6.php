<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 6 (Customer Khata, Receipts, Credit Limits)
 * Run: C:\xampp\php\php.exe scripts\test_phase6.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Env;
use App\Core\ValidationException;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\KhataService;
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

// Clean slate for Khata tests
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['customer_adjustments', 'receipt_allocations', 'payment_receipts'] as $tbl) {
    $pdo->exec("TRUNCATE TABLE `{$tbl}`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

// 1. Verify Phase 6 tables exist
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$phase6Tables = ['payment_receipts', 'receipt_allocations', 'customer_adjustments'];
assertTrue(empty(array_diff($phase6Tables, $tables)), 'All 3 Phase 6 tables exist');

$khataSvc = new KhataService();
$salesSvc = new SalesService();
$custModel = new Customer();
$saleModel = new Sale();

// Ensure Customer 4 (Ramesh Plumber, limit 25000) has clean credit invoice of ₹283.00
$pdo->exec("DELETE FROM sales WHERE customer_id = 4");
$saleId = $salesSvc->createSale(1, [
    'customer_id' => 4,
    'warehouse_id' => 1,
    'invoice_date' => date('Y-m-d', strtotime('-20 days')),
    'due_date' => date('Y-m-d', strtotime('-5 days')),
    'price_tier' => 'retail',
    'is_gst' => 1,
    'items' => [['variant_id' => 1, 'unit_id' => 2, 'qty' => '2']],
]);
assertTrue($custModel->getOutstandingBalance(4) === '283.00', 'Customer 4 credit invoice sets balance to ₹283.00');

// 2. Partial Payment Receipt Test (Section 14) + Idempotency
$rctId = $khataSvc->recordReceipt(1, 4, [
    'receipt_date' => date('Y-m-d'),
    'payment_mode' => 'upi',
    'reference_no' => 'UPI-KHATA-001',
    'amount' => '100.00',
    'client_uuid' => 'qa-rct-uuid-001',
]);
$dupRctId = $khataSvc->recordReceipt(1, 4, [
    'receipt_date' => date('Y-m-d'),
    'payment_mode' => 'upi',
    'amount' => '100.00',
    'client_uuid' => 'qa-rct-uuid-001',
]);
$saleAfterPay = $saleModel->findFull(1, $saleId);
assertTrue(
    $rctId === $dupRctId &&
    $saleAfterPay['paid_amount'] === '100.00' &&
    $saleAfterPay['balance_due'] === '183.00' &&
    $saleAfterPay['payment_status'] === 'partial' &&
    $custModel->getOutstandingBalance(4) === '183.00',
    'Partial Khata payment ₹100.00 reduces invoice & customer balance to ₹183.00 (idempotent)'
);

// 3. Advance Receipt Overpayment Test (Pay ₹250 -> allocates ₹183 to invoice, ₹67 becomes unallocated advance)
$advRctId = $khataSvc->recordReceipt(1, 4, [
    'receipt_date' => date('Y-m-d'),
    'payment_mode' => 'cash',
    'amount' => '250.00',
]);
$rctRow = $pdo->query("SELECT * FROM payment_receipts WHERE id = {$advRctId}")->fetch();
$saleSettled = $saleModel->findFull(1, $saleId);
assertTrue(
    $saleSettled['payment_status'] === 'paid' &&
    $rctRow['allocated_amount'] === '183.00' &&
    $rctRow['unallocated_advance'] === '67.00' &&
    $custModel->getOutstandingBalance(4) === '-67.00',
    'Advance receipt settles invoice ₹183.00 and tracks ₹67.00 advance credit'
);

// 4. Receipt Reversal Test
$khataSvc->reverseReceipt(1, $advRctId, 'Cheque / cash entry error');
$saleReopened = $saleModel->findFull(1, $saleId);
assertTrue(
    $saleReopened['balance_due'] === '183.00' &&
    $saleReopened['payment_status'] === 'partial' &&
    $custModel->getOutstandingBalance(4) === '183.00',
    'Receipt reversal restores invoice balance_due to ₹183.00'
);

// 5. Debit & Credit Adjustment Test
$khataSvc->recordAdjustment(1, 4, [
    'adjustment_date' => date('Y-m-d'),
    'adjustment_type' => 'credit',
    'amount' => '33.00',
    'reason' => 'Goodwill round-off discount',
]);
assertTrue($custModel->getOutstandingBalance(4) === '150.00', 'Credit adjustment ₹33.00 brings Customer 4 balance to ₹150.00');

// 6. Credit Limit Enforcement Test
$khataSvc->updateCreditPolicy(1, 4, '200.00', 15);
$limitBlocked = false;
try {
    $salesSvc->createSale(1, [
        'customer_id' => 4,
        'warehouse_id' => 1,
        'invoice_date' => date('Y-m-d'),
        'price_tier' => 'retail',
        'items' => [['variant_id' => 1, 'unit_id' => 2, 'qty' => '2']], // ₹283 + ₹150 = ₹433 > ₹200 limit
    ]);
} catch (ValidationException) {
    $limitBlocked = true;
}
assertTrue($limitBlocked, 'Credit limit enforcement blocks sale exceeding ₹200.00 limit');
$khataSvc->updateCreditPolicy(1, 4, '25000.00', 15);

// 7. WhatsApp Reminder & Overdue Check
$stmtData = $khataSvc->getKhataStatement(1, 4);
$overdue = $khataSvc->getOverdueInvoices(1);
assertTrue(
    !empty($stmtData['whatsapp_reminder_url']) &&
    str_starts_with($stmtData['whatsapp_reminder_url'], 'https://wa.me/') &&
    count($overdue) >= 1,
    'Overdue report and WhatsApp payment reminder URL generated accurately'
);

// 8. API v1 & Web UI Routes Check
$login = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => ['identifier' => 'owner', 'password' => 'Owner@12345', 'device_uuid' => 'test-uuid-p6', 'device_name' => 'Phase6 QA'],
]);
$token = json_decode($login['body'], true)['data']['token'] ?? '';
$authHdr = ["Authorization: Bearer {$token}", 'Accept: application/json'];

foreach (['/api/v1/khata', '/api/v1/khata/overdue', '/api/v1/khata/customers/4'] as $ep) {
    $res = httpReq('GET', $baseUrl . $ep, ['headers' => $authHdr]);
    assertTrue($res['status'] === 200, "GET {$ep} returns 200", "HTTP {$res['status']}");
}
httpReq('POST', $baseUrl . '/api/v1/auth/logout', ['headers' => $authHdr]);
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'test-uuid-p6'");

$cookie = tempnam(sys_get_temp_dir(), 'p6_cookie_');
$lp = httpReq('GET', $baseUrl . '/login', ['cookie_file' => $cookie]);
preg_match('/name="_csrf"\s+value="([^"]+)"/', $lp['body'], $m);
$wl = httpReq('POST', $baseUrl . '/login', [
    'cookie_file' => $cookie, 'follow' => true,
    'form' => ['_csrf' => $m[1] ?? '', 'identifier' => 'owner', 'password' => 'Owner@12345'],
]);
assertTrue($wl['status'] === 200 && str_contains($wl['body'], 'Dashboard'), 'Web login succeeded for Phase 6 UI verification');

foreach (['/khata', '/khata/overdue', '/khata/customers/4'] as $wr) {
    $r = httpReq('GET', $baseUrl . $wr, ['cookie_file' => $cookie]);
    assertTrue($r['status'] === 200, "GET {$wr} returns 200", "HTTP {$r['status']}");
}

@unlink($cookie);
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
