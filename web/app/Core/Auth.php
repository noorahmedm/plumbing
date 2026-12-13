<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Holds the authenticated user context (web session or API Bearer token).
 */
final class Auth
{
    private static ?array $user = null;
    private static array $permissions = [];
    private static ?int $tokenId = null;
    private static ?int $deviceId = null;

    public static function setUser(array $user, array $permissions = [], ?int $tokenId = null, ?int $deviceId = null): void
    {
        self::$user = $user;
        self::$permissions = $permissions;
        self::$tokenId = $tokenId;
        self::$deviceId = $deviceId;
    }

    public static function clear(): void
    {
        self::$user = null;
        self::$permissions = [];
        self::$tokenId = null;
        self::$deviceId = null;
    }

    public static function check(): bool
    {
        return self::$user !== null;
    }

    public static function user(): ?array
    {
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::$user !== null ? (int) self::$user['id'] : null;
    }

    public static function businessId(): int
    {
        return self::$user !== null ? (int) self::$user['business_id'] : 1;
    }

    public static function isOwner(): bool
    {
        return self::$user !== null && ((int) (self::$user['is_owner'] ?? 0) === 1);
    }

    public static function tokenId(): ?int
    {
        return self::$tokenId;
    }

    public static function deviceId(): ?int
    {
        return self::$deviceId;
    }

    public static function permissions(): array
    {
        return self::$permissions;
    }

    public static function can(string $permission): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::isOwner()) {
            return true;
        }
        return in_array($permission, self::$permissions, true);
    }
}
