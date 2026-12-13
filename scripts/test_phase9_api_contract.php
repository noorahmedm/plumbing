<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 9 (Android Project Structure & Full REST API Contract)
 * Run: C:\xampp\php\php.exe scripts\test_phase9_api_contract.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Env;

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
    $headers = $options['headers'] ?? [];
    if (isset($options['json'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($options['json']));
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Accept: application/json';
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $body = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $body];
}

// 1. Verify all 16 Android Compose screens & core Gradle/Kotlin files exist
$androidRoot = dirname(__DIR__) . '/android';
$requiredFiles = [
    'build.gradle.kts', 'settings.gradle.kts', 'gradle.properties',
    'gradle/wrapper/gradle-wrapper.properties',
    'app/build.gradle.kts', 'app/proguard-rules.pro',
    'app/src/main/AndroidManifest.xml',
    'app/src/main/res/xml/network_security_config.xml',
    'app/src/main/java/com/plumbing/erp/PlumbingErpApp.kt',
    'app/src/main/java/com/plumbing/erp/MainActivity.kt',
    'app/src/main/java/com/plumbing/erp/data/local/SessionStore.kt',
    'app/src/main/java/com/plumbing/erp/data/local/Entities.kt',
    'app/src/main/java/com/plumbing/erp/data/local/Daos.kt',
    'app/src/main/java/com/plumbing/erp/data/local/AppDatabase.kt',
    'app/src/main/java/com/plumbing/erp/data/remote/ApiModels.kt',
    'app/src/main/java/com/plumbing/erp/data/remote/AuthInterceptor.kt',
    'app/src/main/java/com/plumbing/erp/data/remote/PlumbingApiService.kt',
    'app/src/main/java/com/plumbing/erp/data/remote/RetrofitClient.kt',
    'app/src/main/java/com/plumbing/erp/data/repository/ErpRepository.kt',
    'app/src/main/java/com/plumbing/erp/sync/SyncWorker.kt',
    'app/src/main/java/com/plumbing/erp/hardware/BarcodeScannerView.kt',
    'app/src/main/java/com/plumbing/erp/hardware/PrinterManager.kt',
    'app/src/main/java/com/plumbing/erp/ui/navigation/Routes.kt',
    'app/src/main/java/com/plumbing/erp/ui/viewmodel/AppViewModel.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/SplashScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/LoginScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/DashboardScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/SalesScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/ProductSearchScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/ProductDetailScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/InventoryScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/CustomersScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/CustomerLedgerScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/PaymentCollectionScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/PurchasesScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/InvoiceHistoryScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/ReportsScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/PrinterSettingsScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/SyncStatusScreen.kt',
    'app/src/main/java/com/plumbing/erp/ui/screens/AppSettingsScreen.kt',
    'app/src/test/java/com/plumbing/erp/SyncStateUnitTest.kt',
];
$missing = array_filter($requiredFiles, static fn(string $f) => !is_file($androidRoot . '/' . $f));
assertTrue(empty($missing), 'All 42 Android project files (including all 16 Compose screens) exist', implode(', ', $missing));

$pdo = Database::connection();

// 2. Owner-only Android API login enforcement
$pdo->prepare("DELETE FROM users WHERE username = 'qa_cashier'")->execute();
$pdo->prepare("
    INSERT INTO users (business_id, role_id, full_name, username, email, password_hash, is_owner, is_active)
    VALUES (1, 3, 'QA Cashier', 'qa_cashier', 'qa_cashier@plumbing.local', :hash, 0, 1)
")->execute(['hash' => password_hash('Cashier@123', PASSWORD_DEFAULT)]);

$staffApiLogin = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => [
        'identifier' => 'qa_cashier',
        'password' => 'Cashier@123',
        'device_uuid' => 'android-staff-blocked',
        'device_name' => 'Staff Phone',
    ],
]);
assertTrue($staffApiLogin['status'] === 403, 'Non-owner user is rejected (403) from Android owner API login', "HTTP {$staffApiLogin['status']}");
$pdo->prepare("DELETE FROM users WHERE username = 'qa_cashier'")->execute();
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'qa_cashier'");

// 3. Full Android Retrofit API contract smoke test as Owner
$login = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => [
        'identifier' => 'owner',
        'password' => 'Owner@12345',
        'device_uuid' => 'android-qa-009',
        'device_name' => 'Pixel 8 Pro',
        'device_model' => 'Pixel 8 Pro',
        'app_version' => '1.0.0',
    ],
]);
$token = json_decode($login['body'], true)['data']['token'] ?? '';
assertTrue($login['status'] === 200 && $token !== '', 'Android Owner login returns 200 + Bearer token');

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
    assertTrue($r['status'] === 200, "Retrofit endpoint GET {$ep} returns 200", "HTTP {$r['status']}");
}

// Test Android offline-style UUID idempotent Sale + Receipt submission
$saleUuid = 'android-uuid-' . bin2hex(random_bytes(6));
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
assertTrue($saleResp1['status'] === 201 && $id1 > 0 && $id1 === $id2, 'Android client_uuid idempotent sale creation returns same invoice on retry');

$pdfRes = httpReq('GET', $baseUrl . "/api/v1/documents/invoice/{$id1}/pdf", ['headers' => $hdr]);
assertTrue($pdfRes['status'] === 200 && str_starts_with($pdfRes['body'], '%PDF-1.4'), 'Android PDF download endpoint returns valid %PDF-1.4 bytes');

// Device revocation test: revoke android-qa-009 -> Bearer token must immediately return 403
$pdo->exec("UPDATE sync_devices SET is_authorized = 0, revoked_at = NOW() WHERE device_uuid = 'android-qa-009'");
$revokedCheck = httpReq('GET', $baseUrl . '/api/v1/dashboard', ['headers' => $hdr]);
assertTrue($revokedCheck['status'] === 403, 'Revoked Android device is immediately blocked with 403', "HTTP {$revokedCheck['status']}");

// Clean up QA device & attempts
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'android-qa-009'");
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
