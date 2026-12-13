<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Database-backed login rate limiter.
 */
final class RateLimiter
{
    public static function ensureNotBlocked(string $identifier, string $ip, int $maxAttempts = 5, int $lockoutMinutes = 15): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM login_attempts
            WHERE (identifier = :identifier OR ip_address = :ip)
              AND succeeded = 0
              AND attempted_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)
        ");
        $stmt->execute([
            'identifier' => strtolower(trim($identifier)),
            'ip' => $ip,
            'minutes' => $lockoutMinutes,
        ]);

        $failures = (int) $stmt->fetchColumn();
        if ($failures >= $maxAttempts) {
            throw new RateLimitException(
                "Too many failed login attempts. Please wait {$lockoutMinutes} minutes before trying again."
            );
        }
    }

    public static function record(string $identifier, string $ip, string $channel, bool $succeeded): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            INSERT INTO login_attempts (identifier, ip_address, channel, succeeded, attempted_at)
            VALUES (:identifier, :ip, :channel, :succeeded, NOW())
        ");
        $stmt->execute([
            'identifier' => strtolower(trim($identifier)),
            'ip' => $ip,
            'channel' => $channel === 'api' ? 'api' : 'web',
            'succeeded' => $succeeded ? 1 : 0,
        ]);

        if ($succeeded) {
            $clear = $pdo->prepare("
                DELETE FROM login_attempts
                WHERE identifier = :identifier AND ip_address = :ip AND succeeded = 0
            ");
            $clear->execute([
                'identifier' => strtolower(trim($identifier)),
                'ip' => $ip,
            ]);
        }
    }
}
