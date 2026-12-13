<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\AuthenticationException;
use App\Core\Request;
use App\Services\AuthService;

final class AuthMiddleware
{
    public function handle(Request $request, callable $next): void
    {
        $auth = new AuthService();
        if (!$auth->authenticateSession()) {
            throw new AuthenticationException('Please sign in to continue.');
        }
        $next($request);
    }
}
