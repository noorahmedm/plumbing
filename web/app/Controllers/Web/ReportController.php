<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\ReportService;

final class ReportController extends Controller
{
    private ReportService $reports;

    public function __construct()
    {
        $this->reports = new ReportService();
    }

    public function index(Request $request): never
    {
        $from = (string) $request->query('from', date('Y-m-01'));
        $to = (string) $request->query('to', date('Y-m-d'));
        $data = $this->reports->getOperationalReports(Auth::businessId(), $from, $to);

        $this->view('reports/index', [
            'title' => 'Business Reports & Analytics',
            'currentPath' => '/reports',
            'data' => $data,
        ]);
    }

    public function gst(Request $request): never
    {
        $from = (string) $request->query('from', date('Y-m-01'));
        $to = (string) $request->query('to', date('Y-m-d'));
        $gstData = $this->reports->getGstReport(Auth::businessId(), $from, $to);

        $this->view('reports/gst', [
            'title' => 'GST Returns Preparation (GSTR-1 & GSTR-3B)',
            'currentPath' => '/reports/gst',
            'gst' => $gstData,
        ]);
    }

    public function exportCsv(Request $request): never
    {
        $type = (string) $request->query('type', 'sales_gst');
        $from = (string) $request->query('from', date('Y-m-01'));
        $to = (string) $request->query('to', date('Y-m-d'));
        $bizId = Auth::businessId();

        $gst = $this->reports->getGstReport($bizId, $from, $to);

        if ($type === 'purchase_gst') {
            $headers = ['Bill No', 'Supplier Invoice', 'Date', 'Supplier', 'GSTIN', 'Taxable', 'CGST', 'SGST', 'IGST', 'Grand Total'];
            $rows = array_map(static fn(array $r) => [
                $r['purchase_number'], $r['supplier_invoice_no'] ?? '', $r['purchase_date'],
                $r['supplier_name'], $r['supplier_gstin'] ?? '', $r['taxable_total'],
                $r['cgst_total'], $r['sgst_total'], $r['igst_total'], $r['grand_total'],
            ], $gst['purchase_register']);
            $filename = "purchase_gst_register_{$from}_to_{$to}.csv";
        } elseif ($type === 'gstr1_hsn') {
            $headers = ['HSN Code', 'UQC', 'Total Qty', 'Taxable Value', 'CGST', 'SGST', 'IGST', 'Total Value'];
            $rows = array_map(static fn(array $r) => [
                $r['hsn_code'], $r['uqc'], $r['total_qty'], $r['taxable_value'],
                $r['cgst_amount'], $r['sgst_amount'], $r['igst_amount'], $r['total_value'],
            ], $gst['gstr1']['hsn_summary']);
            $filename = "gstr1_hsn_summary_{$from}_to_{$to}.csv";
        } else {
            $headers = ['Invoice No', 'Date', 'Customer', 'GSTIN', 'Taxable', 'CGST', 'SGST', 'IGST', 'Grand Total'];
            $rows = array_map(static fn(array $r) => [
                $r['invoice_number'], $r['invoice_date'], $r['customer_name'],
                $r['customer_gstin'] ?? 'B2C', $r['taxable_total'], $r['cgst_total'],
                $r['sgst_total'], $r['igst_total'], $r['grand_total'],
            ], $gst['sales_register']);
            $filename = "sales_gst_register_{$from}_to_{$to}.csv";
        }

        $csv = $this->reports->buildCsv($headers, $rows);
        http_response_code(200);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $csv;
        exit;
    }
}
