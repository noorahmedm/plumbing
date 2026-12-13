<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 9 (PWA Mobile App Deliverables & Full REST API v1 Contract)
 * Run: C:\xampp\php\php.exe scripts\test_phase9_api_contract.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Env;

$app = new App();
$app->boot();

$baseUrl = rtrim((string) Env::get('APP_URL', 'http://localhost/plumbing'), '/');
$rootDir = dirname(__DIR__);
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

// 1. Verify native android/ directory is dropped and all PWA deliverables exist
assertTrue(!is_dir($rootDir . '/android'), 'Native android/ directory cleanly removed');

$pwaFiles = [
    'web/app/Controllers/Web/PwaController.php',
    'web/public/sw.js',
    'web/public/offline.html',
    'web/public/assets/js/pwa.js',
    'web/public/assets/icons/icon-192.png',
    'web/public/assets/icons/icon-512.png',
    'web/public/assets/icons/icon-maskable-512.png',
    'web/public/assets/icons/apple-touch-icon.png',
];
$missingPwa = array_filter($pwaFiles, static fn(string $f) => !is_file($rootDir . '/' . $f));
assertTrue(empty($missingPwa), 'All PWA mobile application assets & controller files exist', implode(', ', $missingPwa));

// 2. Verify live HTTP PWA endpoints (Manifest, Service Worker, Offline shell, Icons)
$manifestResp = httpReq('GET', $baseUrl . '/manifest.webmanifest');
$manifest = json_decode($manifestResp['body'], true);
assertTrue(
    $manifestResp['status'] === 200
    && ($manifest['display'] ?? '') === 'standalone'
    && ($manifest['theme_color'] ?? '') === '#17365D'
    && count($manifest['icons'] ?? []) >= 3,
    'GET /manifest.webmanifest returns valid standalone Stitch PWA manifest',
    "HTTP {$manifestResp['status']}"
);

$swResp = httpReq('GET', $baseUrl . '/sw.js');
assertTrue($swResp['status'] === 200 && str_contains($swResp['body'], 'CACHE_NAME'), 'GET /sw.js serves PWA Service Worker cleanly');

$offlineResp = httpReq('GET', $baseUrl . '/offline.html');
assertTrue($offlineResp['status'] === 200 && str_contains($offlineResp['body'], 'PlumbingPro ERP'), 'GET /offline.html serves offline fallback screen');

$pdo = Database::connection();

// 3. Owner-only API login enforcement
$pdo->prepare("DELETE FROM users WHERE username = 'qa_cashier'")->execute();
$pdo->prepare("
    INSERT INTO users (business_id, role_id, full_name, username, email, password_hash, is_owner, is_active)
    VALUES (1, 3, 'QA Cashier', 'qa_cashier', 'qa_cashier@plumbing.local', :hash, 0, 1)
")->execute(['hash' => password_hash('Cashier@123', PASSWORD_DEFAULT)]);

$staffApiLogin = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => [
        'identifier' => 'qa_cashier',
        'password' => 'Cashier@123',
        'device_uuid' => 'pwa-staff-blocked',
        'device_name' => 'Staff Phone',
    ],
]);
assertTrue($staffApiLogin['status'] === 403, 'Non-owner user is rejected (403) from Owner API login', "HTTP {$staffApiLogin['status']}");
$pdo->prepare("DELETE FROM users WHERE username = 'qa_cashier'")->execute();
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'qa_cashier'");

// 4. Full REST API v1 contract smoke test as Owner
$login = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => [
        'identifier' => 'owner',
        'password' => 'Owner@12345',
        'device_uuid' => 'pwa-qa-009',
        'device_name' => 'Owner Mobile PWA',
        'device_model' => 'Chrome Mobile',
        'app_version' => '1.0.0',
    ],
]);
$token = json_decode($login['body'], true)['data']['token'] ?? '';
assertTrue($login['status'] === 200 && $token !== '', 'Owner API login returns 200 + Bearer token');

$hdr = ["Authorization: Bearer {$token}", 'Accept: application/json'];
$endpoints = [
    '/api/v1/dashboard',
    '/api/v1/products',
    '/api/v1/products/1',
    '/api/v1/products/barcode/8901234000011',
    '/api/v1/inventory',
    '/api/v1/customers',
    '/api/v1/khata/customers/2',
    '/api/v1/sales',
    '/api/v1/purchases',
    '/api/v1/reports/gst',
    '/api/v1/accounting/trial-balance',
];
foreach ($endpoints as $ep) {
    $r = httpReq('GET', $baseUrl . $ep, ['headers' => $hdr]);
    assertTrue($r['status'] === 200, "API endpoint GET {$ep} returns 200", "HTTP {$r['status']}");
}

// 5. Idempotent offline UUID sale submission + PDF binary check
$saleUuid = 'pwa-uuid-' . bin2hex(random_bytes(6));
$saleResp1 = httpReq('POST', $baseUrl . '/api/v1/sales', [
    'headers' => $hdr,
    'json' => [
        'customer_id' => 2,
        'warehouse_id' => 1,
        'invoice_date' => date('Y-m-d'),
        'price_tier' => 'retail',
        'is_gst' => 1,
        'client_uuid' => $saleUuid,
        'items' => [['variant_id' => 4, 'unit_id' => 1, 'qty' => '1']],
        'payments' => [['payment_mode' => 'upi', 'amount' => '112.00']],
    ],
]);
$saleResp2 = httpReq('POST', $baseUrl . '/api/v1/sales', [
    'headers' => $hdr,
    'json' => [
        'customer_id' => 2,
        'warehouse_id' => 1,
        'invoice_date' => date('Y-m-d'),
        'price_tier' => 'retail',
        'is_gst' => 1,
        'client_uuid' => $saleUuid,
        'items' => [['variant_id' => 4, 'unit_id' => 1, 'qty' => '1']],
        'payments' => [['payment_mode' => 'upi', 'amount' => '112.00']],
    ],
]);
$id1 = json_decode($saleResp1['body'], true)['data']['id'] ?? 0;
$id2 = json_decode($saleResp2['body'], true)['data']['id'] ?? -1;
assertTrue($saleResp1['status'] === 201 && $id1 > 0 && $id1 === $id2, 'PWA/API client_uuid idempotent sale creation returns same invoice on retry');

$pdfRes = httpReq('GET', $baseUrl . "/api/v1/documents/invoice/{$id1}/pdf", ['headers' => $hdr]);
assertTrue($pdfRes['status'] === 200 && str_starts_with($pdfRes['body'], '%PDF-1.4'), 'PDF invoice download endpoint returns valid %PDF-1.4 bytes');

// 6. Web PWA mobile shell & session-backed offline sync route check
$cookieFile = tempnam(sys_get_temp_dir(), 'erp_pwa_cookie_');
$loginPage = httpReq('GET', $baseUrl . '/login', ['cookie_file' => $cookieFile]);
preg_match('/name="_csrf"\s+value="([^"]+)"/', $loginPage['body'], $mCsrf);
$csrf = $mCsrf[1] ?? '';
$webLogin = httpReq('POST', $baseUrl . '/login', [
    'cookie_file' => $cookieFile,
    'follow' => true,
    'form' => ['_csrf' => $csrf, 'identifier' => 'owner', 'password' => 'Owner@12345'],
]);
assertTrue(
    $webLogin['status'] === 200 && str_contains($webLogin['body'], 'pwa-bottom-nav') && str_contains($webLogin['body'], 'manifest.webmanifest'),
    'Authenticated Web shell renders PWA manifest link and Stitch 5-tab mobile bottom nav'
);

preg_match('/name="csrf-token"\s+content="([^"]+)"/', $webLogin['body'], $mMeta);
$metaCsrf = $mMeta[1] ?? $csrf;
$pwaSync = httpReq('POST', $baseUrl . '/pwa/sync-batch', [
    'cookie_file' => $cookieFile,
    'headers' => ["X-CSRF-Token: {$metaCsrf}", 'Accept: application/json'],
    'json' => [
        'operations' => [[
            'client_uuid' => 'pwa-web-' . bin2hex(random_bytes(5)),
            'operation_type' => 'receipt',
            'payload' => ['customer_id' => 2, 'receipt_date' => date('Y-m-d'), 'payment_mode' => 'cash', 'amount' => '5.00'],
        ]],
    ],
]);
$pwaSyncJson = json_decode($pwaSync['body'], true);
assertTrue(
    $pwaSync['status'] === 200 && ($pwaSyncJson['data']['results'][0]['status'] ?? '') === 'synchronized',
    'Session-authenticated POST /pwa/sync-batch synchronizes IndexedDB offline queue via SyncService',
    $pwaSync['body']
);
@unlink($cookieFile);

// 7. Device revocation test: revoke pwa-qa-009 -> Bearer token must immediately return 403
$pdo->exec("UPDATE sync_devices SET is_authorized = 0, revoked_at = NOW() WHERE device_uuid = 'pwa-qa-009'");
$revokedCheck = httpReq('GET', $baseUrl . '/api/v1/dashboard', ['headers' => $hdr]);
assertTrue($revokedCheck['status'] === 403, 'Revoked sync device is immediately blocked with 403', "HTTP {$revokedCheck['status']}");

// Clean up QA device & attempts
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'pwa-qa-009'");
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
