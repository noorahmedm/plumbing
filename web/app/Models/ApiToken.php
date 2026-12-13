<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class ApiToken extends Model
{
    protected string $table = 'api_tokens';

    public function createToken(int $userId, ?int $deviceId, string $tokenName, string $plainToken, string $expiresAt, string $scope = 'owner'): int
    {
        $hash = hash('sha256', $plainToken);
        $stmt = $this->db()->prepare("
            INSERT INTO api_tokens (user_id, device_id, token_name, token_hash, scope, expires_at)
            VALUES (:user_id, :device_id, :token_name, :token_hash, :scope, :expires_at)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'device_id' => $deviceId,
            'token_name' => $tokenName,
            'token_hash' => $hash,
            'scope' => $scope,
            'expires_at' => $expiresAt,
        ]);
        return (int) $this->db()->lastInsertId();
    }

    public function findValidByPlainToken(string $plainToken): ?array
    {
        $hash = hash('sha256', $plainToken);
        $stmt = $this->db()->prepare("
            SELECT t.*, d.is_authorized AS device_authorized, d.device_uuid
            FROM api_tokens t
            LEFT JOIN sync_devices d ON d.id = t.device_id
            WHERE t.token_hash = :token_hash
              AND t.revoked_at IS NULL
              AND t.expires_at > NOW()
            LIMIT 1
        ");
        $stmt->execute(['token_hash' => $hash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function touch(int $tokenId): void
    {
        $stmt = $this->db()->prepare("UPDATE api_tokens SET last_used_at = NOW() WHERE id = :id");
        $stmt->execute(['id' => $tokenId]);
    }

    public function revoke(int $tokenId): void
    {
        $stmt = $this->db()->prepare("UPDATE api_tokens SET revoked_at = NOW() WHERE id = :id");
        $stmt->execute(['id' => $tokenId]);
    }

    public function revokeAllForDevice(int $deviceId): void
    {
        $stmt = $this->db()->prepare("UPDATE api_tokens SET revoked_at = NOW() WHERE device_id = :device_id AND revoked_at IS NULL");
        $stmt->execute(['device_id' => $deviceId]);
    }
}
