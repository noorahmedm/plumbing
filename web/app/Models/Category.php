<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Category extends Model
{
    protected string $table = 'categories';

    public function listByBusiness(int $businessId, bool $activeOnly = false): array
    {
        $sql = "
            SELECT c.*, p.name AS parent_name,
                   (SELECT COUNT(*) FROM products pr WHERE pr.category_id = c.id) AS product_count
            FROM categories c
            LEFT JOIN categories p ON p.id = c.parent_id
            WHERE c.business_id = :business_id
        ";
        if ($activeOnly) {
            $sql .= " AND c.is_active = 1";
        }
        $sql .= " ORDER BY COALESCE(c.parent_id, c.id) ASC, c.parent_id IS NOT NULL ASC, c.name ASC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db()->prepare("
            INSERT INTO categories (business_id, parent_id, name, slug, code, description, is_active)
            VALUES (:business_id, :parent_id, :name, :slug, :code, :description, :is_active)
        ");
        $stmt->execute([
            'business_id' => $data['business_id'],
            'parent_id' => $data['parent_id'] ?: null,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'code' => $data['code'] ?: null,
            'description' => $data['description'] ?: null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
        return (int) $this->db()->lastInsertId();
    }

    public function updateCategory(int $id, array $data): void
    {
        $stmt = $this->db()->prepare("
            UPDATE categories
            SET parent_id = :parent_id, name = :name, code = :code, description = :description, is_active = :is_active
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $id,
            'parent_id' => $data['parent_id'] ?: null,
            'name' => $data['name'],
            'code' => $data['code'] ?: null,
            'description' => $data['description'] ?: null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }
}
