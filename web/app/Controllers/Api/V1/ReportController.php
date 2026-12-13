<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Models\Business;
use App\Models\Sale;
use App\Services\NotificationService;
use App\Services\PdfService;
use App\Services\ReportService;

final class ReportController extends Controller
{
    public function gst(Request $request): never
    {
        $from = (string) $request->query('from', date('Y-m-01'));
        $to = (string) $request->query('to', date('Y-m-d'));
        $data = (new ReportService())->getGstReport(Auth::businessId(), $from, $to);
        $this->json($data, 'GST preparation report generated.');
    }

    public function operational(Request $request): never
    {
        $from = (string) $request->query('from', date('Y-m-01'));
        $to = (string) $request->query('to', date('Y-m-d'));
        $data = (new ReportService())->getOperationalReports(Auth::businessId(), $from, $to);
        $this->json($data, 'Operational reports generated.');
    }

    public function notifications(Request $request): never
    {
        $bizId = Auth::businessId();
        $svc = new NotificationService();
        $svc->syncAlerts($bizId);
        $this->json($svc->listRecent($bizId, 40), 'Notifications fetched.');
    }

    public function invoicePdf(Request $request, array $params): never
    {
        $bizId = Auth::businessId();
        $id = (int) ($params['id'] ?? 0);
        $sale = (new Sale())->findFull($bizId, $id);
        if ($sale === null) {
            throw new NotFoundException('Invoice not found.');
        }

        $pdf = (new PdfService())->renderInvoicePdf((new Business())->find($bizId), $sale);
        http_response_code(200);
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="invoice_' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }
}
