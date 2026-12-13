<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class SyncDevice extends Model
{
    protected string $table = 'sync_devices';

    public function registerOrTouch(int $businessId, int $userId, array $info): int
    {
        $existing = $this->findByUuid($info['device_uuid']);
        if ($existing !== null) {
            if ((int) $existing['is_authorized'] === 0) {
                throw new \App\Core\AuthorizationException('This device has been revoked by the owner.');
            }
            $stmt = $this->db()->prepare("
                UPDATE sync_devices
                SET device_name = :device_name,
                    device_model = :device_model,
                    app_version = :app_version,
                    last_seen_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                'id' => $existing['id'],
                'device_name' => $info['device_name'],
                'device_model' => $info['device_model'] ?? null,
                'app_version' => $info['app_version'] ?? null,
            ]);
            return (int) $existing['id'];
        }

        $stmt = $this->db()->prepare("
            INSERT INTO sync_devices (
                business_id, user_id, device_uuid, device_name, device_model, platform, app_version,
                is_authorized, authorized_at, last_seen_at
            ) VALUES (
                :business_id, :user_id, :device_uuid, :device_name, :device_model, 'android', :app_version,
                1, NOW(), NOW()
            )
        ");
        $stmt->execute([
            'business_id' => $businessId,
            'user_id' => $userId,
            'device_uuid' => $info['device_uuid'],
            'device_name' => $info['device_name'],
            'device_model' => $info['device_model'] ?? null,
            'app_version' => $info['app_version'] ?? null,
        ]);
        return (int) $this->db()->lastInsertId();
    }

    public function findByUuid(string $uuid): ?array
    {
        $stmt = $this->db()->prepare("SELECT * FROM sync_devices WHERE device_uuid = :uuid LIMIT 1");
        $stmt->execute(['uuid' => $uuid]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listByBusiness(int $businessId): array
    {
        $stmt = $this->db()->prepare("
            SELECT d.*, u.full_name, u.username
            FROM sync_devices d
            INNER JOIN users u ON u.id = d.user_id
            WHERE d.business_id = :business_id
            ORDER BY d.id DESC
        ");
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }

    public function setAuthorization(int $deviceId, bool $authorized): void
    {
        $stmt = $this->db()->prepare("
            UPDATE sync_devices
            SET is_authorized = :auth,
                authorized_at = CASE WHEN :auth_flag = 1 THEN NOW() ELSE authorized_at END,
                revoked_at = CASE WHEN :revoke_flag = 0 THEN NOW() ELSE NULL END
            WHERE id = :id
        ");
        $val = $authorized ? 1 : 0;
        $stmt->execute([
            'id' => $deviceId,
            'auth' => $val,
            'auth_flag' => $val,
            'revoke_flag' => $val,
        ]);
    }
}
