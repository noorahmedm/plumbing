<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Warehouse extends Model
{
    protected string $table = 'warehouses';

    public function listByBusiness(int $businessId, bool $activeOnly = false): array
    {
        $sql = "
            SELECT w.*,
                   (SELECT COUNT(*) FROM warehouse_locations wl WHERE wl.warehouse_id = w.id AND wl.is_active = 1) AS location_count
            FROM warehouses w
            WHERE w.business_id = :business_id
        ";
        if ($activeOnly) {
            $sql .= " AND w.is_active = 1";
        }
        $sql .= " ORDER BY w.is_default DESC, w.id ASC";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }

    public function getDefault(int $businessId): ?array
    {
        $stmt = $this->db()->prepare("
            SELECT * FROM warehouses WHERE business_id = :business_id AND is_active = 1
            ORDER BY is_default DESC, id ASC LIMIT 1
        ");
        $stmt->execute(['business_id' => $businessId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listLocations(int $warehouseId): array
    {
        $stmt = $this->db()->prepare("SELECT * FROM warehouse_locations WHERE warehouse_id = :wid AND is_active = 1 ORDER BY code ASC");
        $stmt->execute(['wid' => $warehouseId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db()->prepare("
            INSERT INTO warehouses (business_id, code, name, address, is_default, is_active)
            VALUES (:business_id, :code, :name, :address, :is_default, 1)
        ");
        $stmt->execute([
            'business_id' => $data['business_id'],
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'address' => $data['address'] ?: null,
            'is_default' => !empty($data['is_default']) ? 1 : 0,
        ]);
        return (int) $this->db()->lastInsertId();
    }
}
