<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Analytical & Indian GST Preparation Reports (GSTR-1, GSTR-3B, Sales, Purchase, Inventory).
 */
final class ReportService
{
    public function getGstReport(int $businessId, string $fromDate, string $toDate): array
    {
        $pdo = Database::connection();

        // Sales GST Register
        $sStmt = $pdo->prepare("
            SELECT s.id, s.invoice_number, s.invoice_date, s.is_inter_state, s.taxable_total,
                   s.cgst_total, s.sgst_total, s.igst_total, s.tax_total, s.grand_total,
                   c.name AS customer_name, c.gstin AS customer_gstin, c.state_code
            FROM sales s
            INNER JOIN customers c ON c.id = s.customer_id
            WHERE s.business_id = :bid AND s.status = 'posted' AND s.is_gst = 1
              AND s.invoice_date BETWEEN :f AND :t
            ORDER BY s.invoice_date ASC, s.id ASC
        ");
        $sStmt->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);
        $salesReg = $sStmt->fetchAll();

        // Purchase Input GST Register
        $pStmt = $pdo->prepare("
            SELECT p.id, p.purchase_number, p.supplier_invoice_no, p.purchase_date, p.is_inter_state,
                   p.taxable_total, p.cgst_total, p.sgst_total, p.igst_total, p.tax_total, p.grand_total,
                   sup.name AS supplier_name, sup.gstin AS supplier_gstin, sup.state_code
            FROM purchases p
            INNER JOIN suppliers sup ON sup.id = p.supplier_id
            WHERE p.business_id = :bid AND p.status = 'posted' AND p.is_gst = 1
              AND p.purchase_date BETWEEN :f AND :t
            ORDER BY p.purchase_date ASC, p.id ASC
        ");
        $pStmt->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);
        $purchaseReg = $pStmt->fetchAll();

        // Credit Notes (Sales Returns) & Debit Notes (Purchase Returns)
        $cnStmt = $pdo->prepare("
            SELECT COALESCE(SUM(taxable_total), 0) AS taxable, COALESCE(SUM(cgst_total), 0) AS cgst,
                   COALESCE(SUM(sgst_total), 0) AS sgst, COALESCE(SUM(igst_total), 0) AS igst
            FROM sales_returns
            WHERE business_id = :bid AND status = 'posted' AND return_date BETWEEN :f AND :t
        ");
        $cnStmt->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);
        $cnTotals = $cnStmt->fetch();

        $dnStmt = $pdo->prepare("
            SELECT COALESCE(SUM(taxable_total), 0) AS taxable, COALESCE(SUM(cgst_total), 0) AS cgst,
                   COALESCE(SUM(sgst_total), 0) AS sgst, COALESCE(SUM(igst_total), 0) AS igst
            FROM purchase_returns
            WHERE business_id = :bid AND status = 'posted' AND return_date BETWEEN :f AND :t
        ");
        $dnStmt->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);
        $dnTotals = $dnStmt->fetch();

        // HSN-wise Outward Summary for GSTR-1 Table 12
        $hsnStmt = $pdo->prepare("
            SELECT COALESCE(pr.hsn_code, 'UNSPECIFIED') AS hsn_code, u.code AS uqc,
                   SUM(si.base_qty) AS total_qty,
                   SUM(si.taxable_value) AS taxable_value,
                   SUM(si.cgst_amount) AS cgst_amount,
                   SUM(si.sgst_amount) AS sgst_amount,
                   SUM(si.igst_amount) AS igst_amount,
                   SUM(si.line_total) AS total_value
            FROM sale_items si
            INNER JOIN sales s ON s.id = si.sale_id
            INNER JOIN product_variants pv ON pv.id = si.variant_id
            INNER JOIN products pr ON pr.id = pv.product_id
            INNER JOIN units u ON u.id = pr.base_unit_id
            WHERE s.business_id = :bid AND s.status = 'posted' AND s.is_gst = 1
              AND s.invoice_date BETWEEN :f AND :t
            GROUP BY pr.hsn_code, u.code
            ORDER BY hsn_code ASC
        ");
        $hsnStmt->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);
        $hsnSummary = $hsnStmt->fetchAll();

        // GSTR-1 B2B vs B2C categorization
        $b2b = [];
        $b2c = [];
        $outTaxable = '0.00';
        $outCgst = '0.00';
        $outSgst = '0.00';
        $outIgst = '0.00';

        foreach ($salesReg as $row) {
            if (!empty($row['customer_gstin'])) {
                $b2b[] = $row;
            } else {
                $b2c[] = $row;
            }
            $outTaxable = bcadd($outTaxable, (string) $row['taxable_total'], 2);
            $outCgst = bcadd($outCgst, (string) $row['cgst_total'], 2);
            $outSgst = bcadd($outSgst, (string) $row['sgst_total'], 2);
            $outIgst = bcadd($outIgst, (string) $row['igst_total'], 2);
        }

        // Net Output GST after Credit Notes
        $netOutTaxable = bcsub($outTaxable, number_format((float) $cnTotals['taxable'], 2, '.', ''), 2);
        $netOutCgst = bcsub($outCgst, number_format((float) $cnTotals['cgst'], 2, '.', ''), 2);
        $netOutSgst = bcsub($outSgst, number_format((float) $cnTotals['sgst'], 2, '.', ''), 2);
        $netOutIgst = bcsub($outIgst, number_format((float) $cnTotals['igst'], 2, '.', ''), 2);

        // Input Tax Credit (ITC) from Purchases minus Debit Notes
        $inTaxable = '0.00';
        $inCgst = '0.00';
        $inSgst = '0.00';
        $inIgst = '0.00';
        foreach ($purchaseReg as $row) {
            $inTaxable = bcadd($inTaxable, (string) $row['taxable_total'], 2);
            $inCgst = bcadd($inCgst, (string) $row['cgst_total'], 2);
            $inSgst = bcadd($inSgst, (string) $row['sgst_total'], 2);
            $inIgst = bcadd($inIgst, (string) $row['igst_total'], 2);
        }
        $netInCgst = bcsub($inCgst, number_format((float) $dnTotals['cgst'], 2, '.', ''), 2);
        $netInSgst = bcsub($inSgst, number_format((float) $dnTotals['sgst'], 2, '.', ''), 2);
        $netInIgst = bcsub($inIgst, number_format((float) $dnTotals['igst'], 2, '.', ''), 2);

        $totalOutputTax = bcadd(bcadd($netOutCgst, $netOutSgst, 2), $netOutIgst, 2);
        $totalInputItc = bcadd(bcadd($netInCgst, $netInSgst, 2), $netInIgst, 2);

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'sales_register' => $salesReg,
            'purchase_register' => $purchaseReg,
            'gstr1' => [
                'b2b_count' => count($b2b),
                'b2c_count' => count($b2c),
                'b2b' => $b2b,
                'b2c' => $b2c,
                'hsn_summary' => $hsnSummary,
            ],
            'gstr3b' => [
                'outward_taxable' => $netOutTaxable,
                'outward_cgst' => $netOutCgst,
                'outward_sgst' => $netOutSgst,
                'outward_igst' => $netOutIgst,
                'total_output_tax' => $totalOutputTax,
                'itc_cgst' => $netInCgst,
                'itc_sgst' => $netInSgst,
                'itc_igst' => $netInIgst,
                'total_itc' => $totalInputItc,
                'net_gst_payable' => bcsub($totalOutputTax, $totalInputItc, 2),
            ],
        ];
    }

    public function getOperationalReports(int $businessId, string $fromDate, string $toDate): array
    {
        $pdo = Database::connection();

        // Product-wise Sales & Profitability
        $prodSales = $pdo->prepare("
            SELECT pv.sku, p.name AS product_name, pv.variant_name, u.code AS base_unit,
                   SUM(si.base_qty) AS qty_sold,
                   SUM(si.taxable_value) AS revenue,
                   SUM(si.base_qty * si.cost_per_base_unit) AS total_cogs,
                   SUM(si.taxable_value) - SUM(si.base_qty * si.cost_per_base_unit) AS gross_profit
            FROM sale_items si
            INNER JOIN sales s ON s.id = si.sale_id
            INNER JOIN product_variants pv ON pv.id = si.variant_id
            INNER JOIN products p ON p.id = pv.product_id
            INNER JOIN units u ON u.id = p.base_unit_id
            WHERE s.business_id = :bid AND s.status = 'posted' AND s.invoice_date BETWEEN :f AND :t
            GROUP BY pv.id
            ORDER BY revenue DESC
        ");
        $prodSales->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);

        // Customer-wise Sales
        $custSales = $pdo->prepare("
            SELECT c.name AS customer_name, c.customer_type, COUNT(s.id) AS invoice_count,
                   COALESCE(SUM(s.grand_total), 0.00) AS total_billed,
                   COALESCE(SUM(s.balance_due), 0.00) AS balance_due
            FROM sales s
            INNER JOIN customers c ON c.id = s.customer_id
            WHERE s.business_id = :bid AND s.status = 'posted' AND s.invoice_date BETWEEN :f AND :t
            GROUP BY c.id
            ORDER BY total_billed DESC
        ");
        $custSales->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);

        // Salesperson-wise Sales
        $spSales = $pdo->prepare("
            SELECT COALESCE(u.full_name, 'Unassigned') AS salesperson_name, COUNT(s.id) AS invoice_count,
                   COALESCE(SUM(s.grand_total), 0.00) AS total_sales
            FROM sales s
            LEFT JOIN users u ON u.id = s.salesperson_id
            WHERE s.business_id = :bid AND s.status = 'posted' AND s.invoice_date BETWEEN :f AND :t
            GROUP BY s.salesperson_id
            ORDER BY total_sales DESC
        ");
        $spSales->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);

        // Supplier-wise Purchases
        $supPur = $pdo->prepare("
            SELECT sup.name AS supplier_name, COUNT(p.id) AS bill_count,
                   COALESCE(SUM(p.grand_total), 0.00) AS total_purchased,
                   COALESCE(SUM(p.balance_due), 0.00) AS payable_due
            FROM purchases p
            INNER JOIN suppliers sup ON sup.id = p.supplier_id
            WHERE p.business_id = :bid AND p.status = 'posted' AND p.purchase_date BETWEEN :f AND :t
            GROUP BY sup.id
            ORDER BY total_purchased DESC
        ");
        $supPur->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);

        // Dead Stock (positive stock, 0 sales in last 90 days)
        $deadStock = $pdo->prepare("
            SELECT pv.sku, p.name AS product_name, SUM(sb.quantity) AS on_hand, u.code AS unit_code,
                   SUM(sb.quantity * sb.avg_cost) AS stock_value
            FROM stock_balances sb
            INNER JOIN product_variants pv ON pv.id = sb.variant_id
            INNER JOIN products p ON p.id = pv.product_id
            INNER JOIN units u ON u.id = p.base_unit_id
            WHERE sb.business_id = :bid AND sb.quantity > 0
              AND NOT EXISTS (
                  SELECT 1 FROM sale_items si
                  INNER JOIN sales s ON s.id = si.sale_id
                  WHERE si.variant_id = pv.id AND s.status = 'posted' AND s.invoice_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
              )
            GROUP BY pv.id
            ORDER BY stock_value DESC
        ");
        $deadStock->execute(['bid' => $businessId]);

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'product_sales' => $prodSales->fetchAll(),
            'customer_sales' => $custSales->fetchAll(),
            'salesperson_sales' => $spSales->fetchAll(),
            'supplier_purchases' => $supPur->fetchAll(),
            'dead_stock' => $deadStock->fetchAll(),
        ];
    }

    public function buildCsv(array $headers, array $rows): string
    {
        $fp = fopen('php://temp', 'r+');
        fputcsv($fp, $headers);
        foreach ($rows as $row) {
            fputcsv($fp, $row);
        }
        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);
        return $csv;
    }
}
