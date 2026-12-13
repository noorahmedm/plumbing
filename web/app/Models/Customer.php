<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Customer extends Model
{
    protected string $table = 'customers';

    public function listWithBalances(int $businessId, string $search = '', string $type = ''): array
    {
        $where = ['c.business_id = :bid'];
        $params = ['bid' => $businessId];

        if ($search !== '') {
            $where[] = '(c.name LIKE :q1 OR c.company_name LIKE :q2 OR c.phone LIKE :q3 OR c.gstin LIKE :q4)';
            $like = '%' . $search . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        if ($type !== '') {
            $where[] = 'c.customer_type = :ctype';
            $params['ctype'] = $type;
        }

        $hasReceipts = $this->hasTable('payment_receipts');
        $hasAdj = $this->hasTable('customer_adjustments');

        $receiptExpr = $hasReceipts
            ? "COALESCE((SELECT SUM(pr.amount) FROM payment_receipts pr WHERE pr.customer_id = c.id AND pr.status = 'posted'), 0.00)"
            : "0.00";
        $debitAdjExpr = $hasAdj
            ? "COALESCE((SELECT SUM(ca.amount) FROM customer_adjustments ca WHERE ca.customer_id = c.id AND ca.status = 'posted' AND ca.adjustment_type = 'debit'), 0.00)"
            : "0.00";
        $creditAdjExpr = $hasAdj
            ? "COALESCE((SELECT SUM(ca.amount) FROM customer_adjustments ca WHERE ca.customer_id = c.id AND ca.status = 'posted' AND ca.adjustment_type = 'credit'), 0.00)"
            : "0.00";

        $sql = "
            SELECT c.*, pl.name AS price_list_name,
                   COALESCE((SELECT SUM(s.grand_total) FROM sales s WHERE s.customer_id = c.id AND s.status = 'posted'), 0.00) AS total_sales,
                   COALESCE((SELECT SUM(sp.amount) FROM sale_payments sp INNER JOIN sales s2 ON s2.id = sp.sale_id WHERE sp.customer_id = c.id AND sp.status = 'posted' AND s2.status = 'posted'), 0.00) AS total_invoice_payments,
                   {$receiptExpr} AS total_khata_receipts,
                   COALESCE((SELECT SUM(sr.grand_total) FROM sales_returns sr WHERE sr.customer_id = c.id AND sr.status = 'posted'), 0.00) AS total_returns,
                   {$debitAdjExpr} AS total_debit_adj,
                   {$creditAdjExpr} AS total_credit_adj
            FROM customers c
            LEFT JOIN price_lists pl ON pl.id = c.price_list_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY c.is_walk_in DESC, c.name ASC
        ";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $debits = bcadd(
                bcadd(number_format((float) $r['opening_balance'], 2, '.', ''), number_format((float) $r['total_sales'], 2, '.', ''), 2),
                number_format((float) $r['total_debit_adj'], 2, '.', ''),
                2
            );
            $credits = bcadd(
                bcadd(number_format((float) $r['total_invoice_payments'], 2, '.', ''), number_format((float) $r['total_khata_receipts'], 2, '.', ''), 2),
                bcadd(number_format((float) $r['total_returns'], 2, '.', ''), number_format((float) $r['total_credit_adj'], 2, '.', ''), 2),
                2
            );
            $r['outstanding_balance'] = bcsub($debits, $credits, 2);
        }
        unset($r);

        return $rows;
    }

    public function getOutstandingBalance(int $customerId): string
    {
        $hasReceipts = $this->hasTable('payment_receipts');
        $hasAdj = $this->hasTable('customer_adjustments');

        $receiptExpr = $hasReceipts
            ? "COALESCE((SELECT SUM(pr.amount) FROM payment_receipts pr WHERE pr.customer_id = c.id AND pr.status = 'posted'), 0.00)"
            : "0.00";
        $debitAdjExpr = $hasAdj
            ? "COALESCE((SELECT SUM(ca.amount) FROM customer_adjustments ca WHERE ca.customer_id = c.id AND ca.status = 'posted' AND ca.adjustment_type = 'debit'), 0.00)"
            : "0.00";
        $creditAdjExpr = $hasAdj
            ? "COALESCE((SELECT SUM(ca.amount) FROM customer_adjustments ca WHERE ca.customer_id = c.id AND ca.status = 'posted' AND ca.adjustment_type = 'credit'), 0.00)"
            : "0.00";

        $stmt = $this->db()->prepare("
            SELECT c.opening_balance,
                   COALESCE((SELECT SUM(s.grand_total) FROM sales s WHERE s.customer_id = c.id AND s.status = 'posted'), 0.00) AS total_sales,
                   COALESCE((SELECT SUM(sp.amount) FROM sale_payments sp INNER JOIN sales s2 ON s2.id = sp.sale_id WHERE sp.customer_id = c.id AND sp.status = 'posted' AND s2.status = 'posted'), 0.00) AS total_invoice_payments,
                   {$receiptExpr} AS total_khata_receipts,
                   COALESCE((SELECT SUM(sr.grand_total) FROM sales_returns sr WHERE sr.customer_id = c.id AND sr.status = 'posted'), 0.00) AS total_returns,
                   {$debitAdjExpr} AS total_debit_adj,
                   {$creditAdjExpr} AS total_credit_adj
            FROM customers c
            WHERE c.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $customerId]);
        $r = $stmt->fetch();
        if (!$r) {
            return '0.00';
        }
        $debits = bcadd(
            bcadd(number_format((float) $r['opening_balance'], 2, '.', ''), number_format((float) $r['total_sales'], 2, '.', ''), 2),
            number_format((float) $r['total_debit_adj'], 2, '.', ''),
            2
        );
        $credits = bcadd(
            bcadd(number_format((float) $r['total_invoice_payments'], 2, '.', ''), number_format((float) $r['total_khata_receipts'], 2, '.', ''), 2),
            bcadd(number_format((float) $r['total_returns'], 2, '.', ''), number_format((float) $r['total_credit_adj'], 2, '.', ''), 2),
            2
        );
        return bcsub($debits, $credits, 2);
    }

    public function create(array $data): int
    {
        $stmt = $this->db()->prepare("
            INSERT INTO customers (
                business_id, customer_type, price_list_id, name, company_name, phone, email,
                gstin, pan, state_name, state_code, billing_address, delivery_address, city, pincode,
                credit_limit, opening_balance, credit_days, is_walk_in, notes, is_active
            ) VALUES (
                :business_id, :customer_type, :price_list_id, :name, :company_name, :phone, :email,
                :gstin, :pan, :state_name, :state_code, :billing_address, :delivery_address, :city, :pincode,
                :credit_limit, :opening_balance, :credit_days, 0, :notes, 1
            )
        ");
        $stmt->execute([
            'business_id' => $data['business_id'],
            'customer_type' => $data['customer_type'] ?? 'retail',
            'price_list_id' => !empty($data['price_list_id']) ? (int) $data['price_list_id'] : null,
            'name' => trim($data['name']),
            'company_name' => ($data['company_name'] ?? '') ?: null,
            'phone' => ($data['phone'] ?? '') ?: null,
            'email' => ($data['email'] ?? '') ?: null,
            'gstin' => !empty($data['gstin']) ? strtoupper((string) $data['gstin']) : null,
            'pan' => !empty($data['pan']) ? strtoupper((string) $data['pan']) : null,
            'state_name' => $data['state_name'],
            'state_code' => $data['state_code'],
            'billing_address' => ($data['billing_address'] ?? '') ?: null,
            'delivery_address' => ($data['delivery_address'] ?? '') ?: null,
            'city' => ($data['city'] ?? '') ?: null,
            'pincode' => ($data['pincode'] ?? '') ?: null,
            'credit_limit' => number_format((float) ($data['credit_limit'] ?? 0), 2, '.', ''),
            'opening_balance' => number_format((float) ($data['opening_balance'] ?? 0), 2, '.', ''),
            'credit_days' => (int) ($data['credit_days'] ?? 0),
            'notes' => ($data['notes'] ?? '') ?: null,
        ]);
        return (int) $this->db()->lastInsertId();
    }

    private function hasTable(string $table): bool
    {
        $tables = $this->db()->query("SHOW TABLES LIKE '{$table}'")->fetchAll();
        return !empty($tables);
    }
}
