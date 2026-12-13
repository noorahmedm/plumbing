<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Role extends Model
{
    protected string $table = 'roles';

    public function listByBusiness(int $businessId): array
    {
        $stmt = $this->db()->prepare("
            SELECT r.*,
                   (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS user_count,
                   (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count
            FROM roles r
            WHERE r.business_id = :business_id
            ORDER BY r.id ASC
        ");
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }

    public function allPermissions(): array
    {
        return $this->db()->query("SELECT * FROM permissions ORDER BY module ASC, id ASC")->fetchAll();
    }

    public function getRolePermissionIds(int $roleId): array
    {
        $stmt = $this->db()->prepare("SELECT permission_id FROM role_permissions WHERE role_id = :role_id");
        $stmt->execute(['role_id' => $roleId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: []);
    }

    public function syncPermissions(int $roleId, array $permissionIds): void
    {
        $del = $this->db()->prepare("DELETE FROM role_permissions WHERE role_id = :role_id");
        $del->execute(['role_id' => $roleId]);

        $ins = $this->db()->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)");
        foreach ($permissionIds as $pid) {
            $ins->execute(['role_id' => $roleId, 'permission_id' => (int) $pid]);
        }
    }
}
