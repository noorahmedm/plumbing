<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class AuditLog extends Model
{
    protected string $table = 'audit_logs';

    public function create(array $data): void
    {
        $stmt = $this->db()->prepare("
            INSERT INTO audit_logs (
                business_id, user_id, module, action, entity_type, entity_id,
                description, old_values, new_values, ip_address, user_agent
            ) VALUES (
                :business_id, :user_id, :module, :action, :entity_type, :entity_id,
                :description, :old_values, :new_values, :ip_address, :user_agent
            )
        ");
        $stmt->execute([
            'business_id' => $data['business_id'],
            'user_id' => $data['user_id'],
            'module' => $data['module'],
            'action' => $data['action'],
            'entity_type' => $data['entity_type'] ?? null,
            'entity_id' => $data['entity_id'] ?? null,
            'description' => $data['description'],
            'old_values' => isset($data['old_values']) ? json_encode($data['old_values'], JSON_UNESCAPED_UNICODE) : null,
            'new_values' => isset($data['new_values']) ? json_encode($data['new_values'], JSON_UNESCAPED_UNICODE) : null,
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
        ]);
    }

    public function latest(int $businessId, int $limit = 50, ?string $module = null): array
    {
        $sql = "
            SELECT a.*, u.full_name AS user_name, u.username
            FROM audit_logs a
            LEFT JOIN users u ON u.id = a.user_id
            WHERE a.business_id = :business_id
        ";
        $params = ['business_id' => $businessId];
        if ($module !== null && $module !== '') {
            $sql .= " AND a.module = :module";
            $params['module'] = $module;
        }
        $sql .= " ORDER BY a.id DESC LIMIT " . max(1, min(200, $limit));

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
