<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Sale extends Model
{
    protected string $table = 'sales';

    public function listByBusiness(int $businessId, array $filters = []): array
    {
        $where = ['s.business_id = :bid'];
        $params = ['bid' => $businessId];

        if (!empty($filters['q'])) {
            $where[] = '(s.invoice_number LIKE :q1 OR c.name LIKE :q2 OR c.phone LIKE :q3)';
            $like = '%' . trim((string) $filters['q']) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        if (!empty($filters['customer_id'])) {
            $where[] = 's.customer_id = :cid';
            $params['cid'] = (int) $filters['customer_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 's.status = :st';
            $params['st'] = $filters['status'];
        }

        $sql = "
            SELECT s.*, c.name AS customer_name, c.phone AS customer_phone, c.customer_type, w.code AS warehouse_code
            FROM sales s
            INNER JOIN customers c ON c.id = s.customer_id
            INNER JOIN warehouses w ON w.id = s.warehouse_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY s.id DESC
            LIMIT 100
        ";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findFull(int $businessId, int $saleId): ?array
    {
        $stmt = $this->db()->prepare("
            SELECT s.*, c.name AS customer_name, c.company_name AS customer_company, c.phone AS customer_phone,
                   c.gstin AS customer_gstin, c.state_name AS customer_state, c.state_code AS customer_state_code,
                   c.billing_address AS customer_address, c.city AS customer_city, c.pincode AS customer_pincode,
                   w.name AS warehouse_name, w.code AS warehouse_code,
                   u.full_name AS salesperson_name
            FROM sales s
            INNER JOIN customers c ON c.id = s.customer_id
            INNER JOIN warehouses w ON w.id = s.warehouse_id
            LEFT JOIN users u ON u.id = s.salesperson_id
            WHERE s.business_id = :bid AND s.id = :id
            LIMIT 1
        ");
        $stmt->execute(['bid' => $businessId, 'id' => $saleId]);
        $sale = $stmt->fetch();
        if (!$sale) {
            return null;
        }

        $iStmt = $this->db()->prepare("
            SELECT si.*, pv.sku, pv.variant_name, pr.name AS product_name, pr.hsn_code,
                   u.code AS unit_code, bu.code AS base_unit_code
            FROM sale_items si
            INNER JOIN product_variants pv ON pv.id = si.variant_id
            INNER JOIN products pr ON pr.id = pv.product_id
            INNER JOIN units u ON u.id = si.unit_id
            INNER JOIN units bu ON bu.id = pr.base_unit_id
            WHERE si.sale_id = :sid
            ORDER BY si.id ASC
        ");
        $iStmt->execute(['sid' => $saleId]);

        $pStmt = $this->db()->prepare("SELECT * FROM sale_payments WHERE sale_id = :sid ORDER BY id ASC");
        $pStmt->execute(['sid' => $saleId]);

        $rStmt = $this->db()->prepare("SELECT * FROM sales_returns WHERE sale_id = :sid ORDER BY id DESC");
        $rStmt->execute(['sid' => $saleId]);

        $sale['items'] = $iStmt->fetchAll();
        $sale['payments'] = $pStmt->fetchAll();
        $sale['returns'] = $rStmt->fetchAll();
        return $sale;
    }

    public function listQuotations(int $businessId): array
    {
        $stmt = $this->db()->prepare("
            SELECT q.*, c.name AS customer_name
            FROM quotations q
            INNER JOIN customers c ON c.id = q.customer_id
            WHERE q.business_id = :bid
            ORDER BY q.id DESC
            LIMIT 100
        ");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    public function listReturns(int $businessId): array
    {
        $stmt = $this->db()->prepare("
            SELECT sr.*, c.name AS customer_name, s.invoice_number, cn.credit_note_number
            FROM sales_returns sr
            INNER JOIN customers c ON c.id = sr.customer_id
            INNER JOIN sales s ON s.id = sr.sale_id
            LEFT JOIN credit_notes cn ON cn.sales_return_id = sr.id
            WHERE sr.business_id = :bid
            ORDER BY sr.id DESC
            LIMIT 100
        ");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    public function listChallans(int $businessId): array
    {
        $stmt = $this->db()->prepare("
            SELECT dc.*, c.name AS customer_name, s.invoice_number
            FROM delivery_challans dc
            INNER JOIN customers c ON c.id = dc.customer_id
            LEFT JOIN sales s ON s.id = dc.sale_id
            WHERE dc.business_id = :bid
            ORDER BY dc.id DESC
            LIMIT 100
        ");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }
}
