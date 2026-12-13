<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Brand extends Model
{
    protected string $table = 'brands';

    public function listByBusiness(int $businessId, bool $activeOnly = false): array
    {
        $sql = "
            SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id = b.id) AS product_count
            FROM brands b
            WHERE b.business_id = :business_id
        ";
        if ($activeOnly) {
            $sql .= " AND b.is_active = 1";
        }
        $sql .= " ORDER BY b.name ASC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db()->prepare("
            INSERT INTO brands (business_id, name, slug, description, is_active)
            VALUES (:business_id, :name, :slug, :description, :is_active)
        ");
        $stmt->execute([
            'business_id' => $data['business_id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?: null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
        return (int) $this->db()->lastInsertId();
    }

    public function updateBrand(int $id, array $data): void
    {
        $stmt = $this->db()->prepare("
            UPDATE brands SET name = :name, description = :description, is_active = :is_active WHERE id = :id
        ");
        $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'description' => $data['description'] ?: null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }
}
