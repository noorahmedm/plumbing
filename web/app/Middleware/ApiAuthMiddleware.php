<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\AuthenticationException;
use App\Core\Request;
use App\Services\AuthService;

final class ApiAuthMiddleware
{
    public function handle(Request $request, callable $next): void
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            throw new AuthenticationException('Missing Bearer authorization token.');
        }

        $auth = new AuthService();
        $auth->authenticateBearer($token);
        $next($request);
    }
}
