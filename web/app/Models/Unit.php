<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Unit extends Model
{
    protected string $table = 'units';

    public function listByBusiness(int $businessId, bool $activeOnly = false): array
    {
        $sql = "SELECT * FROM units WHERE business_id = :business_id";
        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " ORDER BY is_system DESC, code ASC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }

    public function findByCode(int $businessId, string $code): ?array
    {
        $stmt = $this->db()->prepare("SELECT * FROM units WHERE business_id = :business_id AND code = :code LIMIT 1");
        $stmt->execute(['business_id' => $businessId, 'code' => strtoupper(trim($code))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db()->prepare("
            INSERT INTO units (business_id, code, name, allow_decimal, is_system, is_active)
            VALUES (:business_id, :code, :name, :allow_decimal, 0, 1)
        ");
        $stmt->execute([
            'business_id' => $data['business_id'],
            'code' => strtoupper(trim($data['code'])),
            'name' => $data['name'],
            'allow_decimal' => !empty($data['allow_decimal']) ? 1 : 0,
        ]);
        return (int) $this->db()->lastInsertId();
    }
}
