<?php
declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'Plumbing ERP & Accounting'),
    'env' => Env::get('APP_ENV', 'local'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', 'http://localhost/plumbing'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Kolkata'),
    'key' => (string) Env::get('APP_KEY', ''),
    'session_lifetime' => (int) Env::get('SESSION_LIFETIME', 480),
    'session_secure' => Env::bool('SESSION_SECURE', false),
    'api_token_ttl_hours' => (int) Env::get('API_TOKEN_TTL_HOURS', 720),
    'login_max_attempts' => (int) Env::get('LOGIN_MAX_ATTEMPTS', 5),
    'login_lockout_minutes' => (int) Env::get('LOGIN_LOCKOUT_MINUTES', 15),
];
