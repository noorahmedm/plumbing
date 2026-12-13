<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class UserSession extends Model
{
    protected string $table = 'user_sessions';

    public function start(int $userId, string $sessionId, string $ip, string $userAgent): void
    {
        $stmt = $this->db()->prepare("
            INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, login_at, last_activity_at, is_active)
            VALUES (:user_id, :session_id, :ip_address, :user_agent, NOW(), NOW(), 1)
            ON DUPLICATE KEY UPDATE last_activity_at = NOW(), is_active = 1, logout_at = NULL
        ");
        $stmt->execute([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
        ]);
    }

    public function touch(string $sessionId): void
    {
        $stmt = $this->db()->prepare("UPDATE user_sessions SET last_activity_at = NOW() WHERE session_id = :sid AND is_active = 1");
        $stmt->execute(['sid' => $sessionId]);
    }

    public function close(string $sessionId): void
    {
        $stmt = $this->db()->prepare("UPDATE user_sessions SET is_active = 0, logout_at = NOW() WHERE session_id = :sid");
        $stmt->execute(['sid' => $sessionId]);
    }

    public function recentForBusiness(int $businessId, int $limit = 25): array
    {
        $stmt = $this->db()->prepare("
            SELECT s.*, u.full_name, u.username, r.name AS role_name
            FROM user_sessions s
            INNER JOIN users u ON u.id = s.user_id
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.business_id = :business_id
            ORDER BY s.id DESC
            LIMIT " . max(1, min(100, $limit))
        );
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }
}
