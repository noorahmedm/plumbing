<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Supplier extends Model
{
    protected string $table = 'suppliers';

    public function listWithBalances(int $businessId, string $search = ''): array
    {
        $where = ['s.business_id = :bid'];
        $params = ['bid' => $businessId];

        if ($search !== '') {
            $where[] = '(s.name LIKE :q1 OR s.company_name LIKE :q2 OR s.phone LIKE :q3 OR s.gstin LIKE :q4)';
            $like = '%' . $search . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        $sql = "
            SELECT s.*,
                   COALESCE((SELECT SUM(p.grand_total) FROM purchases p WHERE p.supplier_id = s.id AND p.status = 'posted'), 0.00) AS total_purchases,
                   COALESCE((SELECT SUM(pp.amount) FROM purchase_payments pp WHERE pp.supplier_id = s.id AND pp.status = 'posted'), 0.00) AS total_payments,
                   COALESCE((SELECT SUM(pr.grand_total) FROM purchase_returns pr WHERE pr.supplier_id = s.id AND pr.status = 'posted'), 0.00) AS total_returns
            FROM suppliers s
            WHERE " . implode(' AND ', $where) . "
            ORDER BY s.name ASC
        ";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $outstanding = bcsub(
                bcadd(number_format((float) $r['opening_balance'], 2, '.', ''), number_format((float) $r['total_purchases'], 2, '.', ''), 2),
                bcadd(number_format((float) $r['total_payments'], 2, '.', ''), number_format((float) $r['total_returns'], 2, '.', ''), 2),
                2
            );
            $r['outstanding_balance'] = $outstanding;
        }
        unset($r);

        return $rows;
    }

    public function getOutstandingBalance(int $supplierId): string
    {
        $stmt = $this->db()->prepare("
            SELECT s.opening_balance,
                   COALESCE((SELECT SUM(p.grand_total) FROM purchases p WHERE p.supplier_id = s.id AND p.status = 'posted'), 0.00) AS total_purchases,
                   COALESCE((SELECT SUM(pp.amount) FROM purchase_payments pp WHERE pp.supplier_id = s.id AND pp.status = 'posted'), 0.00) AS total_payments,
                   COALESCE((SELECT SUM(pr.grand_total) FROM purchase_returns pr WHERE pr.supplier_id = s.id AND pr.status = 'posted'), 0.00) AS total_returns
            FROM suppliers s
            WHERE s.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $supplierId]);
        $r = $stmt->fetch();
        if (!$r) {
            return '0.00';
        }
        return bcsub(
            bcadd(number_format((float) $r['opening_balance'], 2, '.', ''), number_format((float) $r['total_purchases'], 2, '.', ''), 2),
            bcadd(number_format((float) $r['total_payments'], 2, '.', ''), number_format((float) $r['total_returns'], 2, '.', ''), 2),
            2
        );
    }

    public function getLedgerStatement(int $supplierId): array
    {
        $sql = "
            SELECT 'purchase' AS entry_type, p.id AS doc_id, p.purchase_date AS txn_date,
                   p.purchase_number AS doc_number, COALESCE(p.supplier_invoice_no, '-') AS ref_no,
                   0.00 AS debit, p.grand_total AS credit, p.created_at
            FROM purchases p
            WHERE p.supplier_id = :sid1 AND p.status = 'posted'
            UNION ALL
            SELECT 'payment' AS entry_type, pp.id AS doc_id, pp.payment_date AS txn_date,
                   pp.payment_number AS doc_number, COALESCE(pp.reference_no, pp.payment_mode) AS ref_no,
                   pp.amount AS debit, 0.00 AS credit, pp.created_at
            FROM purchase_payments pp
            WHERE pp.supplier_id = :sid2 AND pp.status = 'posted'
            UNION ALL
            SELECT 'debit_note' AS entry_type, pr.id AS doc_id, pr.return_date AS txn_date,
                   pr.debit_note_number AS doc_number, COALESCE(pr.reason, 'Purchase Return') AS ref_no,
                   pr.grand_total AS debit, 0.00 AS credit, pr.created_at
            FROM purchase_returns pr
            WHERE pr.supplier_id = :sid3 AND pr.status = 'posted'
            ORDER BY txn_date ASC, created_at ASC, doc_id ASC
        ";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['sid1' => $supplierId, 'sid2' => $supplierId, 'sid3' => $supplierId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db()->prepare("
            INSERT INTO suppliers (
                business_id, name, company_name, gstin, pan, state_name, state_code,
                phone, email, billing_address, city, pincode, opening_balance, credit_days, notes, is_active
            ) VALUES (
                :business_id, :name, :company_name, :gstin, :pan, :state_name, :state_code,
                :phone, :email, :billing_address, :city, :pincode, :opening_balance, :credit_days, :notes, 1
            )
        ");
        $stmt->execute([
            'business_id' => $data['business_id'],
            'name' => trim($data['name']),
            'company_name' => $data['company_name'] ?: null,
            'gstin' => $data['gstin'] ? strtoupper($data['gstin']) : null,
            'pan' => $data['pan'] ? strtoupper($data['pan']) : null,
            'state_name' => $data['state_name'],
            'state_code' => $data['state_code'],
            'phone' => $data['phone'] ?: null,
            'email' => $data['email'] ?: null,
            'billing_address' => $data['billing_address'] ?: null,
            'city' => $data['city'] ?: null,
            'pincode' => $data['pincode'] ?: null,
            'opening_balance' => number_format((float) ($data['opening_balance'] ?? 0), 2, '.', ''),
            'credit_days' => (int) ($data['credit_days'] ?? 30),
            'notes' => $data['notes'] ?: null,
        ]);
        return (int) $this->db()->lastInsertId();
    }

    public function updateSupplier(int $id, array $data): void
    {
        $stmt = $this->db()->prepare("
            UPDATE suppliers
            SET name = :name, company_name = :company_name, gstin = :gstin, pan = :pan,
                state_name = :state_name, state_code = :state_code, phone = :phone, email = :email,
                billing_address = :billing_address, city = :city, pincode = :pincode,
                credit_days = :credit_days, notes = :notes, is_active = :is_active
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $id,
            'name' => trim($data['name']),
            'company_name' => $data['company_name'] ?: null,
            'gstin' => $data['gstin'] ? strtoupper($data['gstin']) : null,
            'pan' => $data['pan'] ? strtoupper($data['pan']) : null,
            'state_name' => $data['state_name'],
            'state_code' => $data['state_code'],
            'phone' => $data['phone'] ?: null,
            'email' => $data['email'] ?: null,
            'billing_address' => $data['billing_address'] ?: null,
            'city' => $data['city'] ?: null,
            'pincode' => $data['pincode'] ?: null,
            'credit_days' => (int) ($data['credit_days'] ?? 30),
            'notes' => $data['notes'] ?: null,
            'is_active' => !isset($data['is_active']) || !empty($data['is_active']) ? 1 : 0,
        ]);
    }
}
