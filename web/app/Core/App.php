<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Application bootstrapper: autoloading, env, timezone, session, and centralized exception handling.
 */
final class App
{
    private array $config = [];

    public function boot(): void
    {
        $rootDir = dirname(__DIR__, 3);
        require_once __DIR__ . '/Env.php';
        Env::load($rootDir . '/.env');

        spl_autoload_register(function (string $class): void {
            if (!str_starts_with($class, 'App\\')) {
                return;
            }
            $relative = str_replace('\\', '/', substr($class, 4));
            $file = dirname(__DIR__) . '/' . $relative . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        });

        $this->config = require dirname(__DIR__, 2) . '/config/app.php';
        date_default_timezone_set((string) ($this->config['timezone'] ?? 'Asia/Kolkata'));
        mb_internal_encoding('UTF-8');

        require_once __DIR__ . '/Exceptions.php';
    }

    public function run(): void
    {
        $this->boot();
        $request = new Request();
        View::setBasePath($request->basePath());

        if (!$request->isApi()) {
            Session::start($this->config);
        }

        try {
            $router = new Router();
            $registerRoutes = require dirname(__DIR__, 2) . '/config/routes.php';
            $registerRoutes($router);
            $router->dispatch($request);
        } catch (Throwable $e) {
            $this->handleException($e, $request);
        }
    }

    public function config(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    private function handleException(Throwable $e, Request $request): void
    {
        $status = $e instanceof HttpException ? $e->statusCode : 500;
        $errors = $e instanceof HttpException ? $e->errors : [];

        if ($status >= 500) {
            $this->logError($e, $request);
        }

        if ($request->expectsJson()) {
            $message = ($status >= 500 && !($this->config['debug'] ?? false))
                ? 'An unexpected server error occurred.'
                : $e->getMessage();

            $meta = [];
            if (($this->config['debug'] ?? false) && $status >= 500) {
                $meta['exception'] = get_class($e);
                $meta['file'] = $e->getFile();
                $meta['line'] = $e->getLine();
            }

            Response::json(null, $message, $status, $meta, $errors);
        }

        if ($e instanceof AuthenticationException) {
            Session::flash('warning', $e->getMessage());
            Response::redirect(View::url('/login'));
        }

        if ($e instanceof ValidationException) {
            Session::flashOldInput($request->all());
            foreach ($e->errors as $err) {
                Session::flash('danger', $err);
            }
            $referer = $_SERVER['HTTP_REFERER'] ?? View::url('/dashboard');
            Response::redirect($referer);
        }

        $viewName = match ($status) {
            403 => 'errors/403',
            404 => 'errors/404',
            default => 'errors/500',
        };

        $html = View::render($viewName, [
            'title' => "Error {$status}",
            'statusCode' => $status,
            'message' => ($status >= 500 && !($this->config['debug'] ?? false))
                ? 'An internal server error occurred. Please check system logs.'
                : $e->getMessage(),
            'debug' => (bool) ($this->config['debug'] ?? false),
            'trace' => $e->getTraceAsString(),
        ], Auth::check() ? 'layouts/app' : 'layouts/auth');

        Response::html($html, $status);
    }

    private function logError(Throwable $e, Request $request): void
    {
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $line = sprintf(
            "[%s] %s: %s in %s:%d (%s %s)\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $request->method(),
            $request->path()
        );
        @file_put_contents($logDir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
