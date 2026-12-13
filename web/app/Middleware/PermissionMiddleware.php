<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\AuthorizationException;
use App\Core\Request;

final class PermissionMiddleware
{
    public function __construct(private readonly string $permission)
    {
    }

    public function handle(Request $request, callable $next): void
    {
        if (!Auth::can($this->permission)) {
            throw new AuthorizationException("Missing required permission: {$this->permission}");
        }
        $next($request);
    }
}
