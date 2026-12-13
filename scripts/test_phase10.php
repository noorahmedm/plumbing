<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 10 (Offline Sync, Conflict Resolution, CI/CD & Docs)
 * Run: C:\xampp\php\php.exe scripts\test_phase10.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Env;

$app = new App();
$app->boot();

$baseUrl = rtrim((string) Env::get('APP_URL', 'http://localhost/plumbing'), '/');
$rootDir = dirname(__DIR__);
$pdo = Database::connection();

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
    curl_setopt($ch, CURLOPT_HEADER, true);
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

    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        return ['status' => 0, 'headers' => '', 'body' => '', 'error' => $err];
    }

    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'status' => $status,
        'headers' => substr($raw, 0, $headerSize),
        'body' => substr($raw, $headerSize),
    ];
}

// 1. Verify Phase 10 database tables exist
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
assertTrue(
    in_array('sync_operations', $tables, true) && in_array('sync_conflicts', $tables, true),
    'Phase 10 sync tables (sync_operations, sync_conflicts) exist'
);

// 2. Verify CI/CD workflows & documentation deliverables exist
$requiredArtifacts = [
    '.github/workflows/web-ci.yml',
    '.github/workflows/android-debug.yml',
    '.github/workflows/android-release.yml',
    '.github/workflows/deploy-hostinger.yml',
    'docs/data-dictionary.md',
    'docs/api-documentation.md',
    'docs/hostinger-deployment.md',
    'docs/backup-recovery-guide.md',
    'docs/android-installation.md',
    'docs/qa-security-checklist.md',
    'README.md',
];
$missingArtifacts = array_filter($requiredArtifacts, static fn(string $p): bool => !is_file($rootDir . '/' . $p));
assertTrue(empty($missingArtifacts), 'All GitHub Actions workflows and documentation deliverables exist', implode(', ', $missingArtifacts));

// 3. Authenticate Owner device via API
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");
$login = httpReq('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => [
        'identifier' => 'owner',
        'password' => 'Owner@12345',
        'device_uuid' => 'android-qa-010',
        'device_name' => 'QA Sync Device',
        'device_model' => 'Pixel 8',
        'app_version' => '1.0.0',
    ],
]);
$token = json_decode($login['body'], true)['data']['token'] ?? '';
assertTrue($login['status'] === 200 && $token !== '', 'Owner sync device authenticated cleanly', "HTTP {$login['status']}");

$hdr = ["Authorization: Bearer {$token}", 'Accept: application/json'];

// Pick an active variant with stock >= 5 in warehouse 1
$stockRow = $pdo->query("
    SELECT sb.variant_id, (sb.quantity - sb.reserved_qty) AS available_base_qty, p.base_unit_id
    FROM stock_balances sb
    INNER JOIN product_variants pv ON pv.id = sb.variant_id AND pv.is_active = 1
    INNER JOIN products p ON p.id = pv.product_id AND p.is_active = 1
    WHERE sb.business_id = 1 AND sb.warehouse_id = 1 AND (sb.quantity - sb.reserved_qty) >= 5
    ORDER BY (sb.quantity - sb.reserved_qty) DESC
    LIMIT 1
")->fetch();
assertTrue($stockRow !== false, 'Found active variant with available stock for batch sync test');

$variantId = (int) $stockRow['variant_id'];
$unitId = (int) $stockRow['base_unit_id'];
$initialStock = (float) $stockRow['available_base_qty'];
$customerId = (int) ($pdo->query("SELECT id FROM customers WHERE business_id = 1 AND is_active = 1 ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1);

$saleUuid = 'sync-sale-' . bin2hex(random_bytes(6));
$receiptUuid = 'sync-rcpt-' . bin2hex(random_bytes(6));
$conflictUuid = 'sync-conflict-' . bin2hex(random_bytes(6));

// 4. POST /api/v1/sync/batch with valid sale + valid receipt
$batch1 = httpReq('POST', $baseUrl . '/api/v1/sync/batch', [
    'headers' => $hdr,
    'json' => [
        'operations' => [
            [
                'client_uuid' => $saleUuid,
                'operation_type' => 'sale',
                'payload' => [
                    'customer_id' => $customerId,
                    'warehouse_id' => 1,
                    'invoice_date' => date('Y-m-d'),
                    'price_tier' => 'retail',
                    'is_gst' => 1,
                    'items' => [['variant_id' => $variantId, 'unit_id' => $unitId, 'qty' => '1']],
                    'payments' => [['payment_mode' => 'cash', 'amount' => '50.00']],
                ],
            ],
            [
                'client_uuid' => $receiptUuid,
                'operation_type' => 'receipt',
                'payload' => [
                    'customer_id' => $customerId,
                    'receipt_date' => date('Y-m-d'),
                    'payment_mode' => 'upi',
                    'amount' => '10.00',
                    'notes' => 'Phase 10 sync QA receipt',
                ],
            ],
        ],
    ],
]);
$batch1Json = json_decode($batch1['body'], true);
$res1 = $batch1Json['data']['results'] ?? [];
$saleRes1 = $res1[0] ?? [];
$rcptRes1 = $res1[1] ?? [];
assertTrue(
    $batch1['status'] === 200
    && ($saleRes1['status'] ?? '') === 'synchronized' && (int) ($saleRes1['server_entity_id'] ?? 0) > 0
    && ($rcptRes1['status'] ?? '') === 'synchronized' && (int) ($rcptRes1['server_entity_id'] ?? 0) > 0,
    'POST /api/v1/sync/batch synchronizes offline sale and receipt operations',
    $batch1['body']
);

$stockAfterSale = (float) $pdo->query("SELECT (quantity - reserved_qty) FROM stock_balances WHERE business_id = 1 AND warehouse_id = 1 AND variant_id = {$variantId}")->fetchColumn();
assertTrue(abs(($initialStock - 1.0) - $stockAfterSale) < 0.001, 'Batch synced sale deducted server stock accurately');

// 5. Idempotency replay of the exact same sale client_uuid
$batchReplay = httpReq('POST', $baseUrl . '/api/v1/sync/batch', [
    'headers' => $hdr,
    'json' => [
        'operations' => [
            [
                'client_uuid' => $saleUuid,
                'operation_type' => 'sale',
                'payload' => [
                    'customer_id' => $customerId,
                    'warehouse_id' => 1,
                    'invoice_date' => date('Y-m-d'),
                    'price_tier' => 'retail',
                    'is_gst' => 1,
                    'items' => [['variant_id' => $variantId, 'unit_id' => $unitId, 'qty' => '1']],
                    'payments' => [['payment_mode' => 'cash', 'amount' => '50.00']],
                ],
            ],
        ],
    ],
]);
$replayJson = json_decode($batchReplay['body'], true);
$replayItem = $replayJson['data']['results'][0] ?? [];
$stockAfterReplay = (float) $pdo->query("SELECT (quantity - reserved_qty) FROM stock_balances WHERE business_id = 1 AND warehouse_id = 1 AND variant_id = {$variantId}")->fetchColumn();
assertTrue(
    $batchReplay['status'] === 200
    && ($replayItem['status'] ?? '') === 'synchronized'
    && (int) ($replayItem['server_entity_id'] ?? -1) === (int) $saleRes1['server_entity_id']
    && abs($stockAfterReplay - $stockAfterSale) < 0.001,
    'Replaying identical client_uuid is idempotent and does not duplicate sale or stock deduction'
);

// 6. Conflict detection: impossible qty must fail with status=conflict and NOT overwrite server stock
$batchConflict = httpReq('POST', $baseUrl . '/api/v1/sync/batch', [
    'headers' => $hdr,
    'json' => [
        'operations' => [
            [
                'client_uuid' => $conflictUuid,
                'operation_type' => 'sale',
                'payload' => [
                    'customer_id' => $customerId,
                    'warehouse_id' => 1,
                    'invoice_date' => date('Y-m-d'),
                    'price_tier' => 'retail',
                    'is_gst' => 1,
                    'items' => [['variant_id' => $variantId, 'unit_id' => $unitId, 'qty' => '999999']],
                    'payments' => [],
                ],
            ],
        ],
    ],
]);
$conflictJson = json_decode($batchConflict['body'], true);
$conflictItem = $conflictJson['data']['results'][0] ?? [];
$stockAfterConflict = (float) $pdo->query("SELECT (quantity - reserved_qty) FROM stock_balances WHERE business_id = 1 AND warehouse_id = 1 AND variant_id = {$variantId}")->fetchColumn();

$conflictRowStmt = $pdo->prepare("SELECT * FROM sync_conflicts WHERE client_uuid = :cuuid LIMIT 1");
$conflictRowStmt->execute(['cuuid' => $conflictUuid]);
$conflictRow = $conflictRowStmt->fetch();

$notifStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE dedupe_key = :dkey");
$notifStmt->execute(['dkey' => 'sync_conflict_' . $conflictUuid]);
$notifCount = (int) $notifStmt->fetchColumn();

assertTrue(
    ($conflictItem['status'] ?? '') === 'conflict'
    && $conflictRow !== false
    && $conflictRow['resolution_status'] === 'unresolved'
    && $notifCount === 1
    && abs($stockAfterConflict - $stockAfterSale) < 0.001,
    'Conflicting offline sale creates sync_conflicts + notification and never overwrites server stock'
);

// 7. GET /api/v1/sync/status & GET /api/v1/sync/pull
$statusResp = httpReq('GET', $baseUrl . '/api/v1/sync/status', ['headers' => $hdr]);
$statusJson = json_decode($statusResp['body'], true);
assertTrue(
    $statusResp['status'] === 200
    && isset($statusJson['data']['counts'], $statusJson['data']['conflicts']),
    'GET /api/v1/sync/status returns operation counts and conflict queue',
    "HTTP {$statusResp['status']}"
);

$pullResp = httpReq('GET', $baseUrl . '/api/v1/sync/pull', ['headers' => $hdr]);
$pullJson = json_decode($pullResp['body'], true);
assertTrue(
    $pullResp['status'] === 200
    && is_array($pullJson['data']['inventory'] ?? null)
    && is_array($pullJson['data']['customers'] ?? null),
    'GET /api/v1/sync/pull returns authoritative inventory and customer snapshots',
    "HTTP {$pullResp['status']}"
);

// 8. Authenticated Web GET /sync-conflicts and POST /sync-conflicts/{id}/resolve
$cookieFile = tempnam(sys_get_temp_dir(), 'erp_sync_cookie_');
$loginPage = httpReq('GET', $baseUrl . '/login', ['cookie_file' => $cookieFile]);
preg_match('/name="_csrf"\s+value="([^"]+)"/', $loginPage['body'], $mLogin);
$csrfLogin = $mLogin[1] ?? '';

$webLogin = httpReq('POST', $baseUrl . '/login', [
    'cookie_file' => $cookieFile,
    'follow' => true,
    'form' => ['_csrf' => $csrfLogin, 'identifier' => 'owner', 'password' => 'Owner@12345'],
]);
assertTrue($webLogin['status'] === 200, 'Web owner login succeeded for sync monitor QA');

$syncPage = httpReq('GET', $baseUrl . '/sync-conflicts', ['cookie_file' => $cookieFile]);
assertTrue(
    $syncPage['status'] === 200 && str_contains($syncPage['body'], 'Mobile Sync Status') && str_contains($syncPage['body'], substr($conflictUuid, 0, 12)),
    'GET /sync-conflicts displays recorded conflict in Web monitor',
    "HTTP {$syncPage['status']}"
);

preg_match('/name="_csrf"\s+value="([^"]+)"/', $syncPage['body'], $mResolve);
$csrfResolve = $mResolve[1] ?? $csrfLogin;
$conflictId = (int) $conflictRow['id'];
$resolvePost = httpReq('POST', $baseUrl . "/sync-conflicts/{$conflictId}/resolve", [
    'cookie_file' => $cookieFile,
    'follow' => true,
    'form' => ['_csrf' => $csrfResolve, 'action' => 'keep_server'],
]);
$updatedStatus = $pdo->query("SELECT resolution_status FROM sync_conflicts WHERE id = {$conflictId}")->fetchColumn();
assertTrue(
    $resolvePost['status'] === 200 && $updatedStatus === 'resolved_server_kept',
    'POST /sync-conflicts/{id}/resolve marks conflict resolved_server_kept'
);

@unlink($cookieFile);
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'android-qa-010'");
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
