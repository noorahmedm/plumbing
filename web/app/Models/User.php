<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    protected string $table = 'users';

    public function findByIdentifier(string $identifier): ?array
    {
        $stmt = $this->db()->prepare("
            SELECT u.*, r.slug AS role_slug, r.name AS role_name
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE (u.username = :username OR u.email = :email)
            LIMIT 1
        ");
        $stmt->execute([
            'username' => trim($identifier),
            'email' => trim($identifier),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findWithRole(int $id): ?array
    {
        $stmt = $this->db()->prepare("
            SELECT u.*, r.slug AS role_slug, r.name AS role_name
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getPermissions(int $roleId): array
    {
        $stmt = $this->db()->prepare("
            SELECT p.slug
            FROM permissions p
            INNER JOIN role_permissions rp ON rp.permission_id = p.id
            WHERE rp.role_id = :role_id
        ");
        $stmt->execute(['role_id' => $roleId]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
    }

    public function listByBusiness(int $businessId): array
    {
        $stmt = $this->db()->prepare("
            SELECT u.id, u.business_id, u.role_id, u.full_name, u.username, u.email, u.phone,
                   u.is_owner, u.is_active, u.last_login_at, u.last_login_ip, u.created_at,
                   r.name AS role_name, r.slug AS role_slug
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.business_id = :business_id
            ORDER BY u.is_owner DESC, u.id ASC
        ");
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db()->prepare("
            INSERT INTO users (business_id, role_id, full_name, username, email, phone, password_hash, is_owner, is_active)
            VALUES (:business_id, :role_id, :full_name, :username, :email, :phone, :password_hash, :is_owner, :is_active)
        ");
        $stmt->execute([
            'business_id' => $data['business_id'],
            'role_id' => $data['role_id'],
            'full_name' => $data['full_name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password_hash' => $data['password_hash'],
            'is_owner' => $data['is_owner'] ?? 0,
            'is_active' => $data['is_active'] ?? 1,
        ]);
        return (int) $this->db()->lastInsertId();
    }

    public function updateUser(int $id, array $data): void
    {
        $stmt = $this->db()->prepare("
            UPDATE users
            SET role_id = :role_id,
                full_name = :full_name,
                email = :email,
                phone = :phone,
                is_active = :is_active
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $id,
            'role_id' => $data['role_id'],
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'is_active' => $data['is_active'],
        ]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $stmt = $this->db()->prepare("UPDATE users SET password_hash = :hash, must_change_password = 0 WHERE id = :id");
        $stmt->execute(['id' => $id, 'hash' => $hash]);
    }

    public function recordLogin(int $id, string $ip): void
    {
        $stmt = $this->db()->prepare("UPDATE users SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id");
        $stmt->execute(['id' => $id, 'ip' => $ip]);
    }

    public function existsUsernameOrEmail(string $username, string $email, ?int $ignoreId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM users WHERE (username = :username OR email = :email)";
        $params = ['username' => $username, 'email' => $email];
        if ($ignoreId !== null) {
            $sql .= " AND id != :ignore_id";
            $params['ignore_id'] = $ignoreId;
        }
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }
}
