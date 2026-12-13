<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Product extends Model
{
    protected string $table = 'products';

    public function paginate(int $businessId, array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $where = ['p.business_id = :business_id'];
        $params = ['business_id' => $businessId];

        if (!empty($filters['q'])) {
            $where[] = "(p.name LIKE :q1 OR p.hsn_code LIKE :q2 OR EXISTS (
                SELECT 1 FROM product_variants pv
                LEFT JOIN product_barcodes pb ON pb.variant_id = pv.id
                WHERE pv.product_id = p.id AND (pv.sku LIKE :q3 OR pv.variant_name LIKE :q4 OR pb.barcode LIKE :q5)
            ))";
            $like = '%' . trim((string) $filters['q']) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
        }

        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :category_id';
            $params['category_id'] = (int) $filters['category_id'];
        }

        if (!empty($filters['brand_id'])) {
            $where[] = 'p.brand_id = :brand_id';
            $params['brand_id'] = (int) $filters['brand_id'];
        }

        if (isset($filters['is_cuttable_pipe']) && $filters['is_cuttable_pipe'] !== '') {
            $where[] = 'p.is_cuttable_pipe = :is_cuttable_pipe';
            $params['is_cuttable_pipe'] = (int) $filters['is_cuttable_pipe'];
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db()->prepare("SELECT COUNT(*) FROM products p WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "
            SELECT p.*,
                   c.name AS category_name,
                   b.name AS brand_name,
                   u.code AS base_unit_code,
                   u.name AS base_unit_name,
                   tr.name AS tax_name,
                   tr.rate_percent AS gst_rate,
                   (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1) AS variant_count,
                   (SELECT pv.sku FROM product_variants pv WHERE pv.product_id = p.id ORDER BY pv.is_default DESC, pv.id ASC LIMIT 1) AS primary_sku,
                   (SELECT pv.retail_price FROM product_variants pv WHERE pv.product_id = p.id ORDER BY pv.is_default DESC, pv.id ASC LIMIT 1) AS primary_retail_price,
                   (SELECT pv.wholesale_price FROM product_variants pv WHERE pv.product_id = p.id ORDER BY pv.is_default DESC, pv.id ASC LIMIT 1) AS primary_wholesale_price,
                   (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1) AS primary_image
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN brands b ON b.id = p.brand_id
            INNER JOIN units u ON u.id = p.base_unit_id
            INNER JOIN tax_rates tr ON tr.id = p.tax_rate_id
            WHERE {$whereSql}
            ORDER BY p.id DESC
            LIMIT {$perPage} OFFSET {$offset}
        ";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function findFull(int $businessId, int $productId): ?array
    {
        $stmt = $this->db()->prepare("
            SELECT p.*,
                   c.name AS category_name,
                   b.name AS brand_name,
                   u.code AS base_unit_code,
                   u.name AS base_unit_name,
                   tr.name AS tax_name,
                   tr.rate_percent AS gst_rate,
                   tr.cgst_percent,
                   tr.sgst_percent,
                   tr.igst_percent
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN brands b ON b.id = p.brand_id
            INNER JOIN units u ON u.id = p.base_unit_id
            INNER JOIN tax_rates tr ON tr.id = p.tax_rate_id
            WHERE p.business_id = :business_id AND p.id = :id
            LIMIT 1
        ");
        $stmt->execute(['business_id' => $businessId, 'id' => $productId]);
        $product = $stmt->fetch();
        if (!$product) {
            return null;
        }

        $vStmt = $this->db()->prepare("
            SELECT pv.*
            FROM product_variants pv
            WHERE pv.product_id = :product_id
            ORDER BY pv.is_default DESC, pv.id ASC
        ");
        $vStmt->execute(['product_id' => $productId]);
        $variants = $vStmt->fetchAll();

        $bStmt = $this->db()->prepare("
            SELECT pb.*, u.code AS unit_code
            FROM product_barcodes pb
            LEFT JOIN units u ON u.id = pb.unit_id
            WHERE pb.variant_id = :variant_id
            ORDER BY pb.is_primary DESC, pb.id ASC
        ");
        $ppStmt = $this->db()->prepare("
            SELECT pp.*, pl.name AS price_list_name, pl.slug AS price_list_slug, u.code AS unit_code
            FROM product_prices pp
            INNER JOIN price_lists pl ON pl.id = pp.price_list_id
            INNER JOIN units u ON u.id = pp.unit_id
            WHERE pp.variant_id = :variant_id
            ORDER BY pl.id ASC, pp.min_qty ASC
        ");

        foreach ($variants as &$variant) {
            $bStmt->execute(['variant_id' => $variant['id']]);
            $variant['barcodes'] = $bStmt->fetchAll();

            $ppStmt->execute(['variant_id' => $variant['id']]);
            $variant['tier_prices'] = $ppStmt->fetchAll();
        }
        unset($variant);

        $uStmt = $this->db()->prepare("
            SELECT pu.*, u.code AS unit_code, u.name AS unit_name, u.allow_decimal
            FROM product_units pu
            INNER JOIN units u ON u.id = pu.unit_id
            WHERE pu.product_id = :product_id
            ORDER BY (pu.unit_id = :base_unit_id) DESC, pu.conversion_factor DESC
        ");
        $uStmt->execute([
            'product_id' => $productId,
            'base_unit_id' => $product['base_unit_id'],
        ]);

        $iStmt = $this->db()->prepare("SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, sort_order ASC");
        $iStmt->execute(['product_id' => $productId]);

        $product['variants'] = $variants;
        $product['units'] = $uStmt->fetchAll();
        $product['images'] = $iStmt->fetchAll();
        return $product;
    }

    public function findByBarcode(int $businessId, string $barcode): ?array
    {
        $stmt = $this->db()->prepare("
            SELECT pb.barcode, pb.unit_id AS barcode_unit_id, pv.*,
                   p.name AS product_name, p.hsn_code, p.base_unit_id, p.is_cuttable_pipe, p.tax_inclusive,
                   u.code AS base_unit_code, tr.rate_percent AS gst_rate, tr.cgst_percent, tr.sgst_percent, tr.igst_percent,
                   c.name AS category_name, b.name AS brand_name
            FROM product_barcodes pb
            INNER JOIN product_variants pv ON pv.id = pb.variant_id
            INNER JOIN products p ON p.id = pv.product_id
            INNER JOIN units u ON u.id = p.base_unit_id
            INNER JOIN tax_rates tr ON tr.id = p.tax_rate_id
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN brands b ON b.id = p.brand_id
            WHERE pb.business_id = :business_id AND pb.barcode = :barcode AND p.is_active = 1 AND pv.is_active = 1
            LIMIT 1
        ");
        $stmt->execute(['business_id' => $businessId, 'barcode' => trim($barcode)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
