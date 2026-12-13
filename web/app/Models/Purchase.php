<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Purchase extends Model
{
    protected string $table = 'purchases';

    public function listByBusiness(int $businessId, array $filters = []): array
    {
        $where = ['p.business_id = :bid'];
        $params = ['bid' => $businessId];

        if (!empty($filters['supplier_id'])) {
            $where[] = 'p.supplier_id = :sid';
            $params['sid'] = (int) $filters['supplier_id'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.purchase_number LIKE :q1 OR p.supplier_invoice_no LIKE :q2 OR s.name LIKE :q3)';
            $like = '%' . trim((string) $filters['q']) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        $sql = "
            SELECT p.*, s.name AS supplier_name, s.gstin AS supplier_gstin, w.code AS warehouse_code
            FROM purchases p
            INNER JOIN suppliers s ON s.id = p.supplier_id
            INNER JOIN warehouses w ON w.id = p.warehouse_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.id DESC
            LIMIT 100
        ";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findFull(int $businessId, int $purchaseId): ?array
    {
        $stmt = $this->db()->prepare("
            SELECT p.*, s.name AS supplier_name, s.company_name AS supplier_company, s.gstin AS supplier_gstin,
                   s.state_name AS supplier_state, s.state_code AS supplier_state_code,
                   s.phone AS supplier_phone, s.billing_address AS supplier_address,
                   w.name AS warehouse_name, w.code AS warehouse_code
            FROM purchases p
            INNER JOIN suppliers s ON s.id = p.supplier_id
            INNER JOIN warehouses w ON w.id = p.warehouse_id
            WHERE p.business_id = :bid AND p.id = :id
            LIMIT 1
        ");
        $stmt->execute(['bid' => $businessId, 'id' => $purchaseId]);
        $purchase = $stmt->fetch();
        if (!$purchase) {
            return null;
        }

        $iStmt = $this->db()->prepare("
            SELECT pi.*, pv.sku, pv.variant_name, pr.name AS product_name,
                   u.code AS unit_code, bu.code AS base_unit_code
            FROM purchase_items pi
            INNER JOIN product_variants pv ON pv.id = pi.variant_id
            INNER JOIN products pr ON pr.id = pv.product_id
            INNER JOIN units u ON u.id = pi.unit_id
            INNER JOIN units bu ON bu.id = pr.base_unit_id
            WHERE pi.purchase_id = :pid
            ORDER BY pi.id ASC
        ");
        $iStmt->execute(['pid' => $purchaseId]);

        $payStmt = $this->db()->prepare("
            SELECT * FROM purchase_payments
            WHERE purchase_id = :pid
            ORDER BY id DESC
        ");
        $payStmt->execute(['pid' => $purchaseId]);

        $retStmt = $this->db()->prepare("
            SELECT * FROM purchase_returns
            WHERE purchase_id = :pid
            ORDER BY id DESC
        ");
        $retStmt->execute(['pid' => $purchaseId]);

        $purchase['items'] = $iStmt->fetchAll();
        $purchase['payments'] = $payStmt->fetchAll();
        $purchase['returns'] = $retStmt->fetchAll();
        return $purchase;
    }

    public function listPurchaseOrders(int $businessId): array
    {
        $stmt = $this->db()->prepare("
            SELECT po.*, s.name AS supplier_name, w.code AS warehouse_code
            FROM purchase_orders po
            INNER JOIN suppliers s ON s.id = po.supplier_id
            INNER JOIN warehouses w ON w.id = po.warehouse_id
            WHERE po.business_id = :bid
            ORDER BY po.id DESC
            LIMIT 100
        ");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    public function listReturns(int $businessId): array
    {
        $stmt = $this->db()->prepare("
            SELECT pr.*, s.name AS supplier_name, p.purchase_number
            FROM purchase_returns pr
            INNER JOIN suppliers s ON s.id = pr.supplier_id
            LEFT JOIN purchases p ON p.id = pr.purchase_id
            WHERE pr.business_id = :bid
            ORDER BY pr.id DESC
            LIMIT 100
        ");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }
}
