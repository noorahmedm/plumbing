<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 2 (Catalog, Units, Conversions, GST, API & Web)
 * Run: C:\xampp\php\php.exe scripts\test_phase2.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Core\Env;
use App\Services\GstService;
use App\Services\UnitConversionService;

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

// 1. Database Tables & Seed Checks
$pdo = \App\Core\Database::connection();
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$phase2Tables = [
    'categories', 'brands', 'units', 'tax_rates', 'price_lists',
    'products', 'product_variants', 'product_units', 'product_barcodes',
    'product_images', 'product_prices',
];
assertTrue(empty(array_diff($phase2Tables, $tables)), 'All 11 Phase 2 tables exist');

$catCount = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$unitCount = (int) $pdo->query('SELECT COUNT(*) FROM units')->fetchColumn();
$prodCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
assertTrue($catCount >= 24, "Plumbing categories seeded ({$catCount})");
assertTrue($unitCount >= 8, "Standard measurement units seeded ({$unitCount})");
assertTrue($prodCount >= 5, "Sample plumbing products seeded ({$prodCount})");

// 2. UnitConversionService Precision Tests
$converter = new UnitConversionService();
// Product 1 = 3m CPVC pipe (Unit 1=PCS, 2=MTR, 3=FT)
assertTrue($converter->toBaseUnit(1, '1', 1) === '3.0000', 'Product 1: 1 PCS = 3.0000 MTR');
assertTrue($converter->toBaseUnit(1, '2.5', 1) === '7.5000', 'Product 1: 2.5 PCS = 7.5000 MTR');
assertTrue($converter->fromBaseUnit(1, '1', 3) === '3.2808', 'Product 1: 1 MTR = 3.2808 FT');
// Product 2 = 6m PVC pipe (different conversion factor!)
assertTrue($converter->toBaseUnit(2, '1', 1) === '6.0000', 'Product 2: 1 PCS = 6.0000 MTR (per-product factor)');

// 3. GstService Tests
$gst = new GstService();
$intraEx = $gst->calculateLine(1, 100, 0, 18, false, false);
assertTrue(
    $intraEx['taxable_value'] === '100.00' && $intraEx['cgst_amount'] === '9.00' && $intraEx['sgst_amount'] === '9.00' && $intraEx['line_total'] === '118.00',
    'GST exclusive intra-state 18% calculation exact'
);

$interEx = $gst->calculateLine(1, 100, 0, 18, true, false);
assertTrue(
    $interEx['taxable_value'] === '100.00' && $interEx['igst_amount'] === '18.00' && $interEx['cgst_amount'] === '0.00' && $interEx['line_total'] === '118.00',
    'GST exclusive inter-state 18% calculation exact'
);

$intraInc = $gst->calculateLine(1, 118, 0, 18, false, true);
assertTrue(
    $intraInc['taxable_value'] === '100.00' && $intraInc['cgst_amount'] === '9.00' && $intraInc['sgst_amount'] === '9.00' && $intraInc['line_total'] === '118.00',
    'GST inclusive intra-state 18% reverse calculation exact'
);

// 4. API v1 Catalog & Product Endpoints
$login = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => [
        'identifier' => 'owner',
        'password' => 'Owner@12345',
        'device_uuid' => 'test-uuid-p2',
        'device_name' => 'Phase2 QA',
    ],
]);
$token = json_decode($login['body'], true)['data']['token'] ?? '';
assertTrue($login['status'] === 200 && $token !== '', 'API owner login succeeded for Phase 2 tests');

$authHdr = ["Authorization: Bearer {$token}", 'Accept: application/json'];

foreach (['/api/v1/categories', '/api/v1/brands', '/api/v1/units', '/api/v1/tax-rates', '/api/v1/products', '/api/v1/products/1'] as $ep) {
    $res = httpReq('GET', $baseUrl . $ep, ['headers' => $authHdr]);
    assertTrue($res['status'] === 200, "GET {$ep} returns 200");
}

$barcodeRes = httpReq('GET', $baseUrl . '/api/v1/products/barcode/8901234000011', ['headers' => $authHdr]);
$barcodeJson = json_decode($barcodeRes['body'], true);
assertTrue($barcodeRes['status'] === 200 && ($barcodeJson['data']['sku'] ?? '') === 'AST-CPVC-20MM', 'Barcode lookup returns AST-CPVC-20MM');

$convRes = httpReq('GET', $baseUrl . '/api/v1/products/1/convert?qty=2&from_unit_id=1&to_unit_id=2', ['headers' => $authHdr]);
$convJson = json_decode($convRes['body'], true);
assertTrue($convRes['status'] === 200 && ($convJson['data']['converted_qty'] ?? '') === '6.0000', 'API unit conversion 2 PCS -> 6.0000 MTR');

$createProd = httpReq('POST', $baseUrl . '/api/v1/products', [
    'headers' => $authHdr,
    'json' => [
        'name' => 'QA Test UPVC Tee 32mm',
        'category_id' => 9,
        'brand_id' => 1,
        'base_unit_id' => 1,
        'tax_rate_id' => 4,
        'hsn_code' => '39174000',
        'variants' => [[
            'sku' => 'QA-TEE-32MM',
            'variant_name' => '32mm UPVC Tee',
            'barcode' => '8909999000011',
            'purchase_price' => '32.00',
            'mrp' => '55.00',
            'retail_price' => '45.00',
            'wholesale_price' => '38.00',
            'min_selling_price' => '35.00',
        ]],
    ],
]);
$createdJson = json_decode($createProd['body'], true);
$createdId = (int) ($createdJson['data']['id'] ?? 0);
assertTrue($createProd['status'] === 201 && $createdId > 0, 'POST /api/v1/products creates product + variant + barcode', "HTTP {$createProd['status']} " . substr($createProd['body'], 0, 250));

// Clean up QA product
if ($createdId > 0) {
    $pdo->prepare('DELETE FROM products WHERE id = :id')->execute(['id' => $createdId]);
}
httpReq('POST', $baseUrl . '/api/v1/auth/logout', ['headers' => $authHdr]);
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'test-uuid-p2'");

// 5. Web UI Routes Verification
$cookie = tempnam(sys_get_temp_dir(), 'p2_cookie_');
$loginPage = httpReq('GET', $baseUrl . '/login', ['cookie_file' => $cookie]);
preg_match('/name="_csrf"\s+value="([^"]+)"/', $loginPage['body'], $m);
$csrf = $m[1] ?? '';

$webLogin = httpReq('POST', $baseUrl . '/login', [
    'cookie_file' => $cookie,
    'follow' => true,
    'form' => ['_csrf' => $csrf, 'identifier' => 'owner', 'password' => 'Owner@12345'],
]);
assertTrue($webLogin['status'] === 200, 'Web login succeeded for Phase 2 UI verification');

foreach (['/products', '/products/create', '/products/1', '/products/1/edit', '/catalog/masters'] as $webRoute) {
    $r = httpReq('GET', $baseUrl . $webRoute, ['cookie_file' => $cookie]);
    assertTrue($r['status'] === 200, "GET {$webRoute} returns 200");
}

@unlink($cookie);
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
