<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\FinancialYear;
use PDO;

/**
 * Dashboard Metrics Service.
 * Queries live database tables only. As later phases create sales, purchases,
 * inventory, cash/bank, and accounting tables, those queries light up automatically.
 */
final class DashboardService
{
    public function getOverview(int $businessId): array
    {
        $pdo = Database::connection();
        $business = (new Business())->find($businessId);
        $currentFy = (new FinancialYear())->getCurrent($businessId);
        $auditLogs = (new AuditLog())->latest($businessId, 8);

        $existingTables = $this->getExistingTables($pdo);

        $todaySales = $this->sumIfTable($pdo, $existingTables, 'sales', "
            SELECT COALESCE(SUM(grand_total), 0.00)
            FROM sales
            WHERE business_id = :bid AND status = 'posted' AND DATE(invoice_date) = CURDATE()
        ", $businessId);

        $todayPurchases = $this->sumIfTable($pdo, $existingTables, 'purchases', "
            SELECT COALESCE(SUM(grand_total), 0.00)
            FROM purchases
            WHERE business_id = :bid AND status = 'posted' AND DATE(purchase_date) = CURDATE()
        ", $businessId);

        $todayCollections = $this->sumIfTable($pdo, $existingTables, 'payment_receipts', "
            SELECT COALESCE(SUM(amount), 0.00)
            FROM payment_receipts
            WHERE business_id = :bid AND status = 'posted' AND DATE(receipt_date) = CURDATE()
        ", $businessId);

        $todayExpenses = $this->sumIfTable($pdo, $existingTables, 'expenses', "
            SELECT COALESCE(SUM(amount), 0.00)
            FROM expenses
            WHERE business_id = :bid AND status = 'posted' AND DATE(expense_date) = CURDATE()
        ", $businessId);

        $customerOutstanding = $this->sumIfTable($pdo, $existingTables, 'sales', "
            SELECT COALESCE(SUM(balance_due), 0.00)
            FROM sales
            WHERE business_id = :bid AND status = 'posted' AND balance_due > 0
        ", $businessId);

        $supplierOutstanding = $this->sumIfTable($pdo, $existingTables, 'purchases', "
            SELECT COALESCE(SUM(balance_due), 0.00)
            FROM purchases
            WHERE business_id = :bid AND status = 'posted' AND balance_due > 0
        ", $businessId);

        $stockValuation = $this->sumIfTable($pdo, $existingTables, 'stock_balances', "
            SELECT COALESCE(SUM(quantity * avg_cost), 0.00)
            FROM stock_balances
            WHERE business_id = :bid AND quantity > 0
        ", $businessId);

        $cashBalance = $this->sumIfTable($pdo, $existingTables, 'cash_accounts', "
            SELECT COALESCE(SUM(current_balance), 0.00)
            FROM cash_accounts
            WHERE business_id = :bid AND is_active = 1
        ", $businessId);

        $bankBalance = $this->sumIfTable($pdo, $existingTables, 'bank_accounts', "
            SELECT COALESCE(SUM(current_balance), 0.00)
            FROM bank_accounts
            WHERE business_id = :bid AND is_active = 1
        ", $businessId);

        // Live Phase 1 operational counts
        $stmtUsers = $pdo->prepare("SELECT COUNT(*) FROM users WHERE business_id = :bid AND is_active = 1");
        $stmtUsers->execute(['bid' => $businessId]);
        $activeUsersCount = (int) $stmtUsers->fetchColumn();

        $stmtDevices = $pdo->prepare("SELECT COUNT(*) FROM sync_devices WHERE business_id = :bid AND is_authorized = 1");
        $stmtDevices->execute(['bid' => $businessId]);
        $authorizedDevicesCount = (int) $stmtDevices->fetchColumn();

        $stmtProducts = in_array('products', $existingTables, true)
            ? $this->countIfTable($pdo, 'products', $businessId)
            : 0;

        $grossProfit = '0.00';
        $netProfit = '0.00';
        if (in_array('journal_entries', $existingTables, true) && $currentFy) {
            $pnl = (new FinancialReportService())->getProfitAndLoss($businessId, $currentFy['start_date'], $currentFy['end_date']);
            $grossProfit = $pnl['gross_profit'];
            $netProfit = $pnl['net_profit'];
        }

        $schemaPhase = (int) ($pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'schema_phase' LIMIT 1")->fetchColumn() ?: 1);

        $monthlySeries = $this->buildMonthlyChartSeries($pdo, $existingTables, $businessId);

        return [
            'business' => $business,
            'financial_year' => $currentFy,
            'kpis' => [
                'today_sales' => number_format((float) $todaySales, 2, '.', ''),
                'today_purchases' => number_format((float) $todayPurchases, 2, '.', ''),
                'today_collections' => number_format((float) $todayCollections, 2, '.', ''),
                'today_expenses' => number_format((float) $todayExpenses, 2, '.', ''),
                'gross_profit' => $grossProfit,
                'net_profit' => $netProfit,
                'customer_outstanding' => number_format((float) $customerOutstanding, 2, '.', ''),
                'supplier_outstanding' => number_format((float) $supplierOutstanding, 2, '.', ''),
                'stock_valuation' => number_format((float) $stockValuation, 2, '.', ''),
                'cash_balance' => number_format((float) $cashBalance, 2, '.', ''),
                'bank_balance' => number_format((float) $bankBalance, 2, '.', ''),
            ],
            'system_stats' => [
                'active_users' => $activeUsersCount,
                'authorized_devices' => $authorizedDevicesCount,
                'total_products' => $stmtProducts,
                'schema_phase' => $schemaPhase,
            ],
            'monthly_chart' => $monthlySeries,
            'recent_audit_logs' => $auditLogs,
        ];
    }

    private function getExistingTables(PDO $pdo): array
    {
        return $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    private function sumIfTable(PDO $pdo, array $tables, string $table, string $sql, int $businessId): float
    {
        if (!in_array($table, $tables, true)) {
            return 0.00;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['bid' => $businessId]);
        return (float) $stmt->fetchColumn();
    }

    private function countIfTable(PDO $pdo, string $table, int $businessId): int
    {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE business_id = :bid");
        $stmt->execute(['bid' => $businessId]);
        return (int) $stmt->fetchColumn();
    }

    private function buildMonthlyChartSeries(PDO $pdo, array $tables, int $businessId): array
    {
        $labels = [];
        $sales = [];
        $purchases = [];

        $hasSales = in_array('sales', $tables, true);
        $hasPurchases = in_array('purchases', $tables, true);

        for ($i = 5; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-{$i} months"));
            $labels[] = date('M Y', strtotime($ym . '-01'));

            if ($hasSales) {
                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(grand_total), 0)
                    FROM sales
                    WHERE business_id = :bid AND status = 'posted' AND DATE_FORMAT(invoice_date, '%Y-%m') = :ym
                ");
                $stmt->execute(['bid' => $businessId, 'ym' => $ym]);
                $sales[] = round((float) $stmt->fetchColumn(), 2);
            } else {
                $sales[] = 0.0;
            }

            if ($hasPurchases) {
                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(grand_total), 0)
                    FROM purchases
                    WHERE business_id = :bid AND status = 'posted' AND DATE_FORMAT(purchase_date, '%Y-%m') = :ym
                ");
                $stmt->execute(['bid' => $businessId, 'ym' => $ym]);
                $purchases[] = round((float) $stmt->fetchColumn(), 2);
            } else {
                $purchases[] = 0.0;
            }
        }

        return [
            'labels' => $labels,
            'sales' => $sales,
            'purchases' => $purchases,
        ];
    }
}
