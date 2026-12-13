<?php
declare(strict_types=1);

namespace App\Core;

/**
 * HTTP Request wrapper supporting both Web form and JSON REST API requests.
 */
final class Request
{
    private ?array $jsonBody = null;
    private string $basePath;
    private string $path;

    public function __construct()
    {
        $this->basePath = $this->detectBasePath();
        $this->path = $this->detectPath();
    }

    public function method(): string
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper((string) $_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                return $override;
            }
        }
        return $method;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }

    public function expectsJson(): bool
    {
        if ($this->isApi()) {
            return true;
        }
        $accept = strtolower((string) $this->header('Accept', ''));
        $xhr = strtolower((string) $this->header('X-Requested-With', ''));
        return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $_GET;
        }
        return $_GET[$key] ?? $default;
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        $data = $this->all();
        if ($key === null) {
            return $data;
        }
        return $data[$key] ?? $default;
    }

    public function all(): array
    {
        $contentType = strtolower((string) $this->header('Content-Type', ''));
        if (str_contains($contentType, 'application/json')) {
            return array_merge($_GET, $this->json());
        }
        return array_merge($_GET, $_POST);
    }

    public function json(): array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            $this->jsonBody = [];
            return $this->jsonBody;
        }
        $decoded = json_decode($raw, true);
        $this->jsonBody = is_array($decoded) ? $decoded : [];
        return $this->jsonBody;
    }

    public function header(string $name, mixed $default = null): mixed
    {
        $normalized = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$normalized])) {
            return $_SERVER[$normalized];
        }
        if ($name === 'Content-Type' && isset($_SERVER['CONTENT_TYPE'])) {
            return $_SERVER['CONTENT_TYPE'];
        }
        if ($name === 'Authorization') {
            if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
                return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
            }
            if (function_exists('apache_request_headers')) {
                $headers = apache_request_headers();
                foreach ($headers as $k => $v) {
                    if (strcasecmp($k, 'Authorization') === 0) {
                        return $v;
                    }
                }
            }
        }
        return $default;
    }

    public function bearerToken(): ?string
    {
        $auth = (string) $this->header('Authorization', '');
        if (preg_match('/^\s*Bearer\s+(.+)$/i', $auth, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    public function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function userAgent(): string
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 255);
    }

    public function file(string $key): ?array
    {
        if (!isset($_FILES[$key]) || !is_array($_FILES[$key])) {
            return null;
        }
        if (($_FILES[$key]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $_FILES[$key];
    }

    private function detectBasePath(): string
    {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $scriptDir = rtrim(dirname($scriptName), '/');
        if ($scriptDir === '' || $scriptDir === '.') {
            return '';
        }

        $uriPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (str_ends_with($scriptDir, '/web/public') && !str_starts_with($uriPath, $scriptDir)) {
            return substr($scriptDir, 0, -strlen('/web/public')) ?: '';
        }

        return $scriptDir;
    }

    private function detectPath(): string
    {
        $uriPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uriPath = rawurldecode($uriPath);

        if ($this->basePath !== '' && str_starts_with($uriPath, $this->basePath)) {
            $uriPath = substr($uriPath, strlen($this->basePath));
        }

        $uriPath = '/' . ltrim($uriPath, '/');
        if ($uriPath !== '/' && str_ends_with($uriPath, '/')) {
            $uriPath = rtrim($uriPath, '/');
        }
        return $uriPath;
    }
}
