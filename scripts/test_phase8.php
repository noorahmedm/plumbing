<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 8 (GST Reports, PDF, Print, Notifications, Backups)
 * Run: C:\xampp\php\php.exe scripts\test_phase8.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Env;
use App\Models\Business;
use App\Models\Sale;
use App\Services\BackupService;
use App\Services\NotificationService;
use App\Services\PdfService;
use App\Services\ReportService;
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

// 1. Verify Phase 8 tables exist
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$phase8Tables = ['document_templates', 'document_share_links', 'attachments', 'notifications', 'backups'];
assertTrue(empty(array_diff($phase8Tables, $tables)), 'All 5 Phase 8 tables exist');

// Ensure at least one posted sale exists for PDF / Print / GST tests
$saleId = (int) ($pdo->query("SELECT id FROM sales WHERE status = 'posted' ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 0);
if ($saleId === 0) {
    $saleId = (new SalesService())->createSale(1, [
        'customer_id' => 2, 'warehouse_id' => 1, 'invoice_date' => date('Y-m-d'),
        'price_tier' => 'retail', 'is_gst' => 1,
        'items' => [['variant_id' => 4, 'unit_id' => 1, 'qty' => '2', 'unit_price' => '95.00']],
    ]);
}

// 2. GST & Operational Reports Check
$repSvc = new ReportService();
$gst = $repSvc->getGstReport(1, date('Y-01-01'), date('Y-12-31'));
$ops = $repSvc->getOperationalReports(1, date('Y-01-01'), date('Y-12-31'));
assertTrue(isset($gst['gstr3b']['net_gst_payable']) && isset($gst['gstr1']['hsn_summary']), 'GSTR-1 and GSTR-3B preparation reports generated');
assertTrue(isset($ops['product_sales']) && isset($ops['customer_sales']), 'Operational profitability and sales reports generated');

// 3. Pure-PHP PDF Generation Check
$sale = (new Sale())->findFull(1, $saleId);
$biz = (new Business())->find(1);
$pdfBytes = (new PdfService())->renderInvoicePdf($biz, $sale);
assertTrue(str_starts_with($pdfBytes, '%PDF-1.4') && str_contains($pdfBytes, '%%EOF'), 'Pure-PHP PdfService generates valid %PDF-1.4 invoice binary');

// 4. Notification Sync Check
$notifSvc = new NotificationService();
$notifSvc->syncAlerts(1);
$notifs = $notifSvc->listRecent(1, 20);
assertTrue(count($notifs) >= 1, 'NotificationService generates real alerts in DB');

// 5. Protected Backup & SHA-256 Integrity Check
$bkSvc = new BackupService();
$bk = $bkSvc->createBackup(1, 'manual');
$verified = $bkSvc->verifyAndGetPath(1, (int) $bk['id']);
assertTrue(is_file($verified['full_path']) && $verified['record']['sha256_checksum'] === hash_file('sha256', $verified['full_path']), 'Backup created in protected storage with valid SHA-256 checksum');

// Verify backup file is NOT publicly reachable over HTTP
$pubCheck = httpReq('GET', $baseUrl . '/web/storage/backups/' . $bk['backup_name']);
assertTrue(in_array($pubCheck['status'], [403, 404], true), 'Backup file is blocked from public HTTP access', "HTTP {$pubCheck['status']}");

// 6. Secure WhatsApp Share Token Link Check
$shareToken = bin2hex(random_bytes(24));
$pdo->prepare("INSERT INTO document_share_links (business_id, document_type, document_id, share_token, expires_at) VALUES (1, 'sale', :sid, :tok, DATE_ADD(NOW(), INTERVAL 1 DAY))")
    ->execute(['sid' => $saleId, 'tok' => $shareToken]);
$shareRes = httpReq('GET', $baseUrl . '/share/' . $shareToken);
assertTrue($shareRes['status'] === 200 && str_contains($shareRes['body'], $sale['invoice_number']), 'Public WhatsApp share token renders invoice cleanly');

// 7. API v1 & Web UI Checks
$login = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => ['identifier' => 'owner', 'password' => 'Owner@12345', 'device_uuid' => 'test-uuid-p8', 'device_name' => 'Phase8 QA'],
]);
$token = json_decode($login['body'], true)['data']['token'] ?? '';
$authHdr = ["Authorization: Bearer {$token}", 'Accept: application/json'];

foreach (['/api/v1/reports/gst', '/api/v1/reports/operational', '/api/v1/notifications', "/api/v1/documents/invoice/{$saleId}/pdf"] as $ep) {
    $res = httpReq('GET', $baseUrl . $ep, ['headers' => $authHdr]);
    assertTrue($res['status'] === 200, "GET {$ep} returns 200", "HTTP {$res['status']}");
}
httpReq('POST', $baseUrl . '/api/v1/auth/logout', ['headers' => $authHdr]);
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'test-uuid-p8'");

$cookie = tempnam(sys_get_temp_dir(), 'p8_cookie_');
$lp = httpReq('GET', $baseUrl . '/login', ['cookie_file' => $cookie]);
preg_match('/name="_csrf"\s+value="([^"]+)"/', $lp['body'], $m);
$wl = httpReq('POST', $baseUrl . '/login', [
    'cookie_file' => $cookie, 'follow' => true,
    'form' => ['_csrf' => $m[1] ?? '', 'identifier' => 'owner', 'password' => 'Owner@12345'],
]);
assertTrue($wl['status'] === 200 && str_contains($wl['body'], 'Dashboard'), 'Web login succeeded for Phase 8 UI verification');

foreach ([
    '/reports', '/reports/gst', '/reports/export?type=sales_gst',
    "/documents/invoice/{$saleId}/print?format=A4",
    "/documents/invoice/{$saleId}/print?format=80mm",
    "/documents/invoice/{$saleId}/print?format=58mm",
    "/documents/invoice/{$saleId}/pdf",
    '/documents/customer/2/pdf',
    '/documents/barcodes',
    '/notifications',
    '/backups',
] as $wr) {
    $r = httpReq('GET', $baseUrl . $wr, ['cookie_file' => $cookie]);
    assertTrue($r['status'] === 200, "GET {$wr} returns 200", "HTTP {$r['status']}");
}

@unlink($cookie);
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
