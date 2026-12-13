<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Phase 1
 * Run: C:\xampp\php\php.exe scripts\test_phase1.php
 */

require_once dirname(__DIR__) . '/web/app/Core/Env.php';

use App\Core\Env;

Env::load(dirname(__DIR__) . '/.env');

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

function httpRequest(string $method, string $url, array $options = []): array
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
        $payload = json_encode($options['json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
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
        return ['status' => 0, 'body' => '', 'headers' => '', 'error' => $err];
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

// 1. Database & Schema Checks
$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    Env::get('DB_HOST', '127.0.0.1'),
    (int) Env::get('DB_PORT', 3306),
    Env::get('DB_DATABASE', 'plumbing_erp'),
    Env::get('DB_CHARSET', 'utf8mb4')
);
$pdo = new PDO($dsn, Env::get('DB_USERNAME', 'root'), Env::get('DB_PASSWORD', ''), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$expectedTables = [
    'api_tokens', 'app_settings', 'audit_logs', 'business_settings', 'businesses',
    'financial_years', 'invoice_sequences', 'login_attempts', 'migrations',
    'password_resets', 'permissions', 'role_permissions', 'roles',
    'sync_devices', 'user_sessions', 'users',
];
assertTrue(empty(array_diff($expectedTables, $tables)), 'All 16 Phase 1 tables exist');

$engineCheck = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND ENGINE != 'InnoDB'")->fetchColumn();
assertTrue((int) $engineCheck === 0, 'All tables use InnoDB engine');

$ownerRow = $pdo->query("SELECT * FROM users WHERE username = 'owner' LIMIT 1")->fetch();
assertTrue($ownerRow !== false && password_verify('Owner@12345', $ownerRow['password_hash']), 'Seeded owner password verifies cleanly');

// 2. Security: sensitive files/directories must be blocked
$envResp = httpRequest('GET', $baseUrl . '/.env');
assertTrue(in_array($envResp['status'], [403, 404], true), '.env is blocked from HTTP access', "HTTP {$envResp['status']}");

$dbDirResp = httpRequest('GET', $baseUrl . '/database/migrate.php');
assertTrue(in_array($dbDirResp['status'], [403, 404], true), 'database/ directory is blocked from HTTP access', "HTTP {$dbDirResp['status']}");

// 3. API Health & Auth Enforcement
$health = httpRequest('GET', $baseUrl . '/api/v1/health');
$healthJson = json_decode($health['body'], true);
assertTrue($health['status'] === 200 && ($healthJson['data']['database'] ?? '') === 'connected', 'GET /api/v1/health returns connected', "HTTP {$health['status']}");

$unauthApi = httpRequest('GET', $baseUrl . '/api/v1/dashboard', ['headers' => ['Accept: application/json']]);
assertTrue($unauthApi['status'] === 401, 'Unauthenticated GET /api/v1/dashboard returns 401', "HTTP {$unauthApi['status']}");

$unauthWeb = httpRequest('GET', $baseUrl . '/dashboard');
assertTrue($unauthWeb['status'] === 302, 'Unauthenticated GET /dashboard redirects to /login', "HTTP {$unauthWeb['status']}");

// 4. API Owner Login + Bearer Auth + Dashboard + Logout
$badLogin = httpRequest('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => [
        'identifier' => 'owner',
        'password' => 'WrongPassword',
        'device_uuid' => 'test-uuid-001',
        'device_name' => 'Pixel QA',
    ],
]);
assertTrue($badLogin['status'] === 401, 'API login rejects invalid password with 401', "HTTP {$badLogin['status']}");

$apiLogin = httpRequest('POST', $baseUrl . '/api/v1/auth/login', [
    'json' => [
        'identifier' => 'owner',
        'password' => 'Owner@12345',
        'device_uuid' => 'test-uuid-001',
        'device_name' => 'Pixel QA',
        'device_model' => 'Pixel 8',
        'app_version' => '1.0.0',
    ],
]);
$apiLoginJson = json_decode($apiLogin['body'], true);
$bearerToken = $apiLoginJson['data']['token'] ?? '';
assertTrue($apiLogin['status'] === 200 && $bearerToken !== '', 'API owner login succeeds and issues Bearer token', "HTTP {$apiLogin['status']}");

$meResp = httpRequest('GET', $baseUrl . '/api/v1/auth/me', [
    'headers' => ["Authorization: Bearer {$bearerToken}", 'Accept: application/json'],
]);
$meJson = json_decode($meResp['body'], true);
assertTrue($meResp['status'] === 200 && ($meJson['data']['user']['username'] ?? '') === 'owner', 'GET /api/v1/auth/me returns owner profile');

$dashApi = httpRequest('GET', $baseUrl . '/api/v1/dashboard', [
    'headers' => ["Authorization: Bearer {$bearerToken}", 'Accept: application/json'],
]);
$dashJson = json_decode($dashApi['body'], true);
assertTrue($dashApi['status'] === 200 && isset($dashJson['data']['kpis']['today_sales']), 'GET /api/v1/dashboard returns live KPIs');

$apiLogout = httpRequest('POST', $baseUrl . '/api/v1/auth/logout', [
    'headers' => ["Authorization: Bearer {$bearerToken}", 'Accept: application/json'],
]);
assertTrue($apiLogout['status'] === 200, 'POST /api/v1/auth/logout revokes token');

$meAfterLogout = httpRequest('GET', $baseUrl . '/api/v1/auth/me', [
    'headers' => ["Authorization: Bearer {$bearerToken}", 'Accept: application/json'],
]);
assertTrue($meAfterLogout['status'] === 401, 'Revoked Bearer token is rejected with 401');

// 5. Web Session + CSRF End-to-End Flow
$cookieFile = tempnam(sys_get_temp_dir(), 'erp_cookie_');
$loginPage = httpRequest('GET', $baseUrl . '/login', ['cookie_file' => $cookieFile]);
$csrfMatch = preg_match('/name="_csrf"\s+value="([^"]+)"/', $loginPage['body'], $m);
$csrfToken = $csrfMatch ? $m[1] : '';
assertTrue($loginPage['status'] === 200 && $csrfToken !== '', 'GET /login renders form with CSRF token');

// Invalid CSRF rejected with 403
$badCsrf = httpRequest('POST', $baseUrl . '/login', [
    'cookie_file' => $cookieFile,
    'form' => ['_csrf' => 'invalid-token', 'identifier' => 'owner', 'password' => 'Owner@12345'],
]);
assertTrue($badCsrf['status'] === 403, 'POST /login rejects invalid CSRF token with 403', "HTTP {$badCsrf['status']}");

// Valid Web login -> redirect to /dashboard
$webLogin = httpRequest('POST', $baseUrl . '/login', [
    'cookie_file' => $cookieFile,
    'follow' => true,
    'form' => ['_csrf' => $csrfToken, 'identifier' => 'owner', 'password' => 'Owner@12345'],
]);
assertTrue($webLogin['status'] === 200 && str_contains($webLogin['body'], 'Executive Dashboard'), 'Web login succeeds and loads Dashboard');

$settingsPage = httpRequest('GET', $baseUrl . '/settings/business', ['cookie_file' => $cookieFile]);
assertTrue($settingsPage['status'] === 200 && str_contains($settingsPage['body'], 'Business Identity'), 'GET /settings/business renders business settings');

$usersPage = httpRequest('GET', $baseUrl . '/users', ['cookie_file' => $cookieFile]);
assertTrue($usersPage['status'] === 200 && str_contains($usersPage['body'], 'Roles &amp; Granular Permissions'), 'GET /users renders users, roles, and devices');

$auditPage = httpRequest('GET', $baseUrl . '/audit-logs', ['cookie_file' => $cookieFile]);
assertTrue($auditPage['status'] === 200 && str_contains($auditPage['body'], 'Immutable Audit Logs'), 'GET /audit-logs renders audit trail');

// Web logout
preg_match('/name="_csrf"\s+value="([^"]+)"/', $settingsPage['body'], $m2);
$logoutCsrf = $m2[1] ?? $csrfToken;
$webLogout = httpRequest('POST', $baseUrl . '/logout', [
    'cookie_file' => $cookieFile,
    'form' => ['_csrf' => $logoutCsrf],
]);
assertTrue($webLogout['status'] === 302, 'POST /logout redirects cleanly');

$dashAfterLogout = httpRequest('GET', $baseUrl . '/dashboard', ['cookie_file' => $cookieFile]);
assertTrue($dashAfterLogout['status'] === 302, 'GET /dashboard after logout redirects to /login');

@unlink($cookieFile);

// Clean up test device & test login_attempts created during QA run
$pdo->exec("DELETE FROM sync_devices WHERE device_uuid = 'test-uuid-001'");
$pdo->exec("DELETE FROM login_attempts WHERE identifier = 'owner'");

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
