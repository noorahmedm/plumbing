<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight regex router with middleware pipeline support.
 */
final class Router
{
    private array $routes = [];

    public function get(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    public function add(string $method, string $path, array|callable $handler, array $middleware = []): void
    {
        $normalized = '/' . ltrim($path, '/');
        if ($normalized !== '/' && str_ends_with($normalized, '/')) {
            $normalized = rtrim($normalized, '/');
        }

        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized);
        $regex = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $normalized,
            'regex' => $regex,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            $coreAction = function (Request $req) use ($route, $params): void {
                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $action] = $handler;
                    $controller = new $class();
                    $controller->$action($req, $params);
                    return;
                }
                $handler($req, $params);
            };

            $pipeline = array_reduce(
                array_reverse($route['middleware']),
                static function (callable $next, mixed $mw): callable {
                    return static function (Request $req) use ($next, $mw): void {
                        if (is_string($mw)) {
                            $instance = new $mw();
                            $instance->handle($req, $next);
                            return;
                        }
                        if (is_array($mw)) {
                            [$class, $arg] = $mw;
                            $instance = new $class($arg);
                            $instance->handle($req, $next);
                            return;
                        }
                        $mw($req, $next);
                    };
                },
                $coreAction
            );

            $pipeline($request);
            return;
        }

        throw new NotFoundException("Route not found: {$method} {$path}");
    }
}
