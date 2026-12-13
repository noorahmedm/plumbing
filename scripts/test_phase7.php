<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 7 (Double-Entry Accounting, Expenses, Banking, Financial Statements)
 * Run: C:\xampp\php\php.exe scripts\test_phase7.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Env;
use App\Core\ValidationException;
use App\Services\AccountingService;
use App\Services\BankingService;
use App\Services\ExpenseService;
use App\Services\FinancialReportService;
use App\Services\InventoryService;
use App\Services\KhataService;
use App\Services\PurchaseService;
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

// Clean slate for Phase 7 accounting verification
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['tax_transactions', 'expenses', 'bank_transactions', 'journal_entries', 'voucher_lines', 'vouchers'] as $tbl) {
    $pdo->exec("TRUNCATE TABLE `{$tbl}`");
}
$pdo->exec('UPDATE cash_accounts SET current_balance = opening_balance');
$pdo->exec('UPDATE bank_accounts SET current_balance = opening_balance');
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

// Ensure stock for Variant 4 (Elbow) exists
$inv = new InventoryService();
$v4Stock = (float) ($pdo->query("SELECT COALESCE(quantity, 0) FROM stock_balances WHERE warehouse_id = 1 AND variant_id = 4")->fetchColumn() ?: 0);
if ($v4Stock < 20) {
    $inv->receiveStock([
        'business_id' => 1, 'warehouse_id' => 1, 'variant_id' => 4, 'unit_id' => 1,
        'qty' => '20', 'unit_cost' => '70.00', 'movement_type' => 'opening', 'notes' => 'Phase 7 opening stock',
    ]);
}

// 1. Verify Phase 7 tables exist
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$phase7Tables = [
    'account_groups', 'accounts', 'vouchers', 'voucher_lines', 'journal_entries',
    'cash_accounts', 'bank_accounts', 'bank_transactions', 'expense_categories',
    'expenses', 'tax_transactions', 'fixed_assets', 'depreciation_entries',
];
assertTrue(empty(array_diff($phase7Tables, $tables)), 'All 13 Phase 7 tables exist');

$accSvc = new AccountingService();
$reports = new FinancialReportService();

// 2. Unbalanced voucher must be rejected
$unbalancedRejected = false;
try {
    $accSvc->postVoucher(1, [
        'voucher_type' => 'journal',
        'voucher_date' => date('Y-m-d'),
        'narration' => 'Unbalanced test',
        'lines' => [
            ['account_id' => $accSvc->accountIdByCode(1, AccountingService::ACC_CASH), 'debit' => '100.00', 'credit' => '0.00'],
            ['account_id' => $accSvc->accountIdByCode(1, AccountingService::ACC_CAPITAL), 'debit' => '0.00', 'credit' => '90.00'],
        ],
    ]);
} catch (ValidationException) {
    $unbalancedRejected = true;
}
assertTrue($unbalancedRejected, 'Unbalanced journal voucher (Dr 100 != Cr 90) is strictly rejected');

// Seed initial Owner Capital ₹10,000.00 in Cash so cash balance stays positive
$accSvc->postVoucher(1, [
    'voucher_type' => 'receipt',
    'voucher_date' => date('Y-m-d'),
    'narration' => 'Owner capital introduced',
    'lines' => [
        ['account_id' => $accSvc->accountIdByCode(1, AccountingService::ACC_CASH), 'debit' => '10000.00', 'credit' => '0.00'],
        ['account_id' => $accSvc->accountIdByCode(1, AccountingService::ACC_CAPITAL), 'debit' => '0.00', 'credit' => '10000.00'],
    ],
]);

// 3. CRITICAL ACCOUNTING TEST (Section 14): Credit Sale with GST
// Sell 1 PCS of Variant 4 @ ₹100.00 + 18% GST -> Gross = ₹118.00, Taxable = ₹100.00, CGST = ₹9.00, SGST = ₹9.00
$salesSvc = new SalesService();
$saleId = $salesSvc->createSale(1, [
    'customer_id' => 2,
    'warehouse_id' => 1,
    'invoice_date' => date('Y-m-d'),
    'price_tier' => 'retail',
    'is_gst' => 1,
    'items' => [[
        'variant_id' => 4,
        'unit_id' => 1,
        'qty' => '1',
        'unit_price' => '100.00',
    ]],
]);

$salesVoucher = $pdo->query("
    SELECT * FROM vouchers WHERE reference_type = 'sale' AND reference_id = {$saleId} AND voucher_type = 'sales' LIMIT 1
")->fetch();
$salesLines = $pdo->query("
    SELECT a.code, vl.debit, vl.credit
    FROM voucher_lines vl
    INNER JOIN accounts a ON a.id = vl.account_id
    WHERE vl.voucher_id = {$salesVoucher['id']}
")->fetchAll();

$byCode = [];
foreach ($salesLines as $l) {
    $byCode[$l['code']] = $l;
}
assertTrue(
    $salesVoucher['total_debit'] === '118.00' &&
    $salesVoucher['total_credit'] === '118.00' &&
    ($byCode['1100']['debit'] ?? '') === '118.00' &&
    ($byCode['4010']['credit'] ?? '') === '100.00' &&
    ($byCode['2110']['credit'] ?? '') === '9.00' &&
    ($byCode['2120']['credit'] ?? '') === '9.00',
    'Critical Accounting Test: Sales Voucher posts Dr AR 118.00 = Cr Revenue 100.00 + Cr CGST 9.00 + Cr SGST 9.00'
);

// 4. Khata Partial Payment Voucher Test (₹50.00 Cash)
$cashBefore = (float) $pdo->query('SELECT current_balance FROM cash_accounts WHERE id = 1')->fetchColumn();
(new KhataService())->recordReceipt(1, 2, [
    'sale_id' => $saleId,
    'receipt_date' => date('Y-m-d'),
    'payment_mode' => 'cash',
    'amount' => '50.00',
]);
$cashAfter = (float) $pdo->query('SELECT current_balance FROM cash_accounts WHERE id = 1')->fetchColumn();
assertTrue(abs(($cashAfter - $cashBefore) - 50.0) < 0.01, 'Customer payment receipt increases Cash balance by ₹50.00 and credits AR');

// 5. Credit Purchase Voucher Test (10 PCS @ ₹70 + 18% GST = ₹826.00)
$purId = (new PurchaseService())->createPurchase(1, [
    'supplier_id' => 1,
    'warehouse_id' => 1,
    'purchase_date' => date('Y-m-d'),
    'is_gst' => 1,
    'items' => [['variant_id' => 4, 'unit_id' => 1, 'qty' => '10', 'unit_price' => '70.00']],
]);
$purVoucher = $pdo->query("SELECT * FROM vouchers WHERE reference_type = 'purchase' AND reference_id = {$purId} LIMIT 1")->fetch();
assertTrue($purVoucher !== false && $purVoucher['total_debit'] === '826.00' && $purVoucher['total_credit'] === '826.00', 'Purchase Voucher posts Dr Inventory + Dr Input GST = Cr AP (₹826.00)');

// 6. Sales Return Accounting Reversal Test (Return 1 PCS from Sale)
$saleRow = (new \App\Models\Sale())->findFull(1, $saleId);
$retId = $salesSvc->createSalesReturn(1, [
    'sale_id' => $saleId,
    'return_date' => date('Y-m-d'),
    'restock_inventory' => 1,
    'refund_mode' => 'credit_adjustment',
    'items' => [['sale_item_id' => $saleRow['items'][0]['id'], 'unit_id' => 1, 'qty' => '1']],
]);
$cnVoucher = $pdo->query("SELECT * FROM vouchers WHERE reference_type = 'sales_return' AND reference_id = {$retId} AND voucher_type = 'credit_note' LIMIT 1")->fetch();
assertTrue($cnVoucher !== false && $cnVoucher['total_debit'] === '118.00', 'Sales return posts Credit Note accounting reversal (₹118.00)');

// 7. Expense, Contra & Bank Charges Test
(new ExpenseService())->recordExpense(1, [
    'expense_category_id' => 3, // Electricity
    'expense_date' => date('Y-m-d'),
    'payee_name' => 'MSEDCL',
    'payment_mode' => 'cash',
    'amount' => '500.00',
]);
$banking = new BankingService();
$banking->postContra(1, ['contra_type' => 'deposit', 'txn_date' => date('Y-m-d'), 'amount' => '2000.00', 'description' => 'Bank deposit']);
$banking->postBankCharge(1, 1, '50.00', date('Y-m-d'), 'Monthly SMS fee');
$bankBal = (string) $pdo->query('SELECT current_balance FROM bank_accounts WHERE id = 1')->fetchColumn();
assertTrue($bankBal === '1950.00', "Banking contra (+2000) & charge (-50) yields Bank Balance ₹1950.00 (got {$bankBal})");

// 8. Trial Balance & Balance Sheet Integrity
$tb = $reports->getTrialBalance(1);
$bs = $reports->getBalanceSheet(1);
$pnl = $reports->getProfitAndLoss(1, date('Y-01-01'), date('Y-12-31'));
assertTrue(
    $tb['is_balanced'] === true && bccomp($tb['total_debit'], $tb['total_credit'], 2) === 0,
    "Trial Balance is balanced: Dr {$tb['total_debit']} === Cr {$tb['total_credit']}"
);
assertTrue(
    $bs['is_balanced'] === true && bccomp($bs['total_assets'], $bs['total_liabilities_and_equity'], 2) === 0,
    "Balance Sheet is balanced: Assets {$bs['total_assets']} === L+E {$bs['total_liabilities_and_equity']}"
);
assertTrue(isset($pnl['gross_profit']) && isset($pnl['net_profit']), "Profit & Loss generated (Net Profit: {$pnl['net_profit']})");

// 9. API v1 & Web UI Routes Check
$login = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => ['identifier' => 'owner', 'password' => 'Owner@12345', 'device_uuid' => 'test-uuid-p7', 'device_name' => 'Phase7 QA'],
]);
$token = json_decode($login['body'], true)['data']['token'] ?? '';
$authHdr = ["Authorization: Bearer {$token}", 'Accept: application/json'];

foreach (['/api/v1/accounting/trial-balance', '/api/v1/accounting/pnl', '/api/v1/accounting/balance-sheet', '/api/v1/accounting/daybook', '/api/v1/expenses'] as $ep) {
    $res = httpReq('GET', $baseUrl . $ep, ['headers' => $authHdr]);
    assertTrue($res['status'] === 200, "GET {$ep} returns 200", "HTTP {$res['status']}");
}
httpReq('POST', $baseUrl . '/api/v1/auth/logout', ['headers' => $authHdr]);
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'test-uuid-p7'");

$cookie = tempnam(sys_get_temp_dir(), 'p7_cookie_');
$lp = httpReq('GET', $baseUrl . '/login', ['cookie_file' => $cookie]);
preg_match('/name="_csrf"\s+value="([^"]+)"/', $lp['body'], $m);
$wl = httpReq('POST', $baseUrl . '/login', [
    'cookie_file' => $cookie, 'follow' => true,
    'form' => ['_csrf' => $m[1] ?? '', 'identifier' => 'owner', 'password' => 'Owner@12345'],
]);
assertTrue($wl['status'] === 200 && str_contains($wl['body'], 'Dashboard'), 'Web login succeeded for Phase 7 UI verification');

foreach (['/accounting/accounts', '/accounting/vouchers', '/accounting/ledger', '/accounting/statements', '/expenses', '/banking'] as $wr) {
    $r = httpReq('GET', $baseUrl . $wr, ['cookie_file' => $cookie]);
    assertTrue($r['status'] === 200, "GET {$wr} returns 200", "HTTP {$r['status']}");
}

@unlink($cookie);
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
