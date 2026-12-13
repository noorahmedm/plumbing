<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class NotificationService
{
    public function syncAlerts(int $businessId): void
    {
        $pdo = Database::connection();

        // 1. Low Stock Alerts
        $lowStock = (new InventoryService())->getLowStockAlerts($businessId);
        foreach ($lowStock as $item) {
            $this->upsertNotification(
                $businessId,
                'low_stock',
                'low_stock_' . $item['variant_id'] . '_' . date('Y-m-d'),
                "Low Stock: {$item['product_name']}",
                "SKU {$item['sku']} has {$item['total_qty']} {$item['base_unit_code']} (Reorder: {$item['reorder_level']}).",
                '/inventory'
            );
        }

        // 2. Overdue Customer Invoices
        $overdueCust = (new KhataService())->getOverdueInvoices($businessId);
        foreach (array_slice($overdueCust, 0, 10) as $oc) {
            $this->upsertNotification(
                $businessId,
                'customer_due',
                'cust_due_' . $oc['id'] . '_' . date('Y-m-d'),
                "Overdue Invoice {$oc['invoice_number']}",
                "{$oc['customer_name']} owes ₹{$oc['balance_due']} ({$oc['overdue_days']} days overdue).",
                '/khata/customers/' . $oc['customer_id']
            );
        }

        // 3. Overdue Supplier Bills
        $supStmt = $pdo->prepare("
            SELECT p.id, p.purchase_number, p.balance_due, p.supplier_id, s.name AS supplier_name
            FROM purchases p
            INNER JOIN suppliers s ON s.id = p.supplier_id
            WHERE p.business_id = :bid AND p.status = 'posted' AND p.balance_due > 0
              AND p.due_date IS NOT NULL AND p.due_date < CURDATE()
            LIMIT 10
        ");
        $supStmt->execute(['bid' => $businessId]);
        foreach ($supStmt->fetchAll() as $sp) {
            $this->upsertNotification(
                $businessId,
                'supplier_due',
                'sup_due_' . $sp['id'] . '_' . date('Y-m-d'),
                "Supplier Bill Due: {$sp['purchase_number']}",
                "{$sp['supplier_name']} payable ₹{$sp['balance_due']} is overdue.",
                '/suppliers/' . $sp['supplier_id'] . '/ledger'
            );
        }

        // 4. Daily Business Summary Notification
        $dash = (new DashboardService())->getOverview($businessId)['kpis'];
        $this->upsertNotification(
            $businessId,
            'daily_summary',
            'daily_summary_' . date('Y-m-d'),
            'Daily Business Summary (' . date('d-m-Y') . ')',
            "Sales: ₹{$dash['today_sales']} | Purchases: ₹{$dash['today_purchases']} | Collections: ₹{$dash['today_collections']} | Expenses: ₹{$dash['today_expenses']}",
            '/dashboard'
        );
    }

    public function listRecent(int $businessId, int $limit = 50): array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM notifications
            WHERE business_id = :bid
            ORDER BY is_read ASC, id DESC
            LIMIT " . max(1, min(100, $limit))
        );
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    public function markRead(int $businessId, int $id): void
    {
        Database::connection()->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND business_id = :bid")
            ->execute(['id' => $id, 'bid' => $businessId]);
    }

    private function upsertNotification(int $businessId, string $type, string $dedupeKey, string $title, string $message, string $link): void
    {
        $stmt = Database::connection()->prepare("
            INSERT INTO notifications (business_id, notification_type, dedupe_key, title, message, link_url)
            VALUES (:bid, :ntype, :dkey, :title, :msg, :link)
            ON DUPLICATE KEY UPDATE title = VALUES(title), message = VALUES(message)
        ");
        $stmt->execute([
            'bid' => $businessId,
            'ntype' => $type,
            'dkey' => $dedupeKey,
            'title' => substr($title, 0, 150),
            'msg' => substr($message, 0, 500),
            'link' => $link,
        ]);
    }
}
