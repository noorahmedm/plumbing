<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\Business;
use App\Models\Sale;
use App\Services\KhataService;
use App\Services\PdfService;

final class DocumentController extends Controller
{
    public function printInvoice(Request $request, array $params): never
    {
        $bizId = Auth::businessId();
        $id = (int) ($params['id'] ?? 0);
        $format = (string) $request->query('format', 'A4');
        if (!in_array($format, ['A4', 'A5', '80mm', '58mm'], true)) {
            $format = 'A4';
        }

        $sale = (new Sale())->findFull($bizId, $id);
        if ($sale === null) {
            throw new NotFoundException('Invoice not found.');
        }

        $this->view('documents/invoice_print', [
            'title' => 'Print ' . $sale['invoice_number'],
            'sale' => $sale,
            'business' => (new Business())->find($bizId),
            'format' => $format,
        ], null);
    }

    public function downloadInvoicePdf(Request $request, array $params): never
    {
        $bizId = Auth::businessId();
        $id = (int) ($params['id'] ?? 0);
        $sale = (new Sale())->findFull($bizId, $id);
        if ($sale === null) {
            throw new NotFoundException('Invoice not found.');
        }

        $pdfBinary = (new PdfService())->renderInvoicePdf((new Business())->find($bizId), $sale);
        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $sale['invoice_number']) . '.pdf';

        http_response_code(200);
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $safeName . '"');
        header('Content-Length: ' . strlen($pdfBinary));
        echo $pdfBinary;
        exit;
    }

    public function downloadCustomerStatementPdf(Request $request, array $params): never
    {
        $bizId = Auth::businessId();
        $customerId = (int) ($params['id'] ?? 0);
        $statement = (new KhataService())->getKhataStatement($bizId, $customerId);
        $pdfBinary = (new PdfService())->renderCustomerStatementPdf((new Business())->find($bizId), $statement);

        http_response_code(200);
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="customer_statement_' . $customerId . '.pdf"');
        header('Content-Length: ' . strlen($pdfBinary));
        echo $pdfBinary;
        exit;
    }

    public function barcodes(Request $request): never
    {
        $bizId = Auth::businessId();
        $stmt = Database::connection()->prepare("
            SELECT pv.id, pv.sku, pv.variant_name, pv.retail_price, pv.mrp, p.name AS product_name,
                   u.code AS base_unit_code,
                   COALESCE((SELECT pb.barcode FROM product_barcodes pb WHERE pb.variant_id = pv.id ORDER BY pb.is_primary DESC LIMIT 1), pv.sku) AS barcode
            FROM product_variants pv
            INNER JOIN products p ON p.id = pv.product_id
            INNER JOIN units u ON u.id = p.base_unit_id
            WHERE pv.business_id = :bid AND pv.is_active = 1
            ORDER BY p.name ASC
        ");
        $stmt->execute(['bid' => $bizId]);

        $this->view('documents/barcodes', [
            'title' => 'Barcode Label Printing',
            'currentPath' => '/documents/barcodes',
            'items' => $stmt->fetchAll(),
            'business' => (new Business())->find($bizId),
        ]);
    }

    public function createShareLink(Request $request): never
    {
        $bizId = Auth::businessId();
        $docType = (string) $request->input('document_type', 'sale');
        $docId = (int) $request->input('document_id', 0);

        $token = bin2hex(random_bytes(24));
        $expiresAt = date('Y-m-d H:i:s', time() + 7 * 86400);

        Database::connection()->prepare("
            INSERT INTO document_share_links (business_id, document_type, document_id, share_token, expires_at, created_by)
            VALUES (:bid, :dtype, :did, :tok, :exp, :uid)
        ")->execute([
            'bid' => $bizId,
            'dtype' => $docType,
            'did' => $docId,
            'tok' => $token,
            'exp' => $expiresAt,
            'uid' => Auth::id(),
        ]);

        $appCfg = require dirname(__DIR__, 3) . '/config/app.php';
        $shareUrl = rtrim($appCfg['url'], '/') . '/share/' . $token;
        $waText = rawurlencode("Please view/download your invoice document here: {$shareUrl}");

        Session::flash('success', "Secure WhatsApp share link created: {$shareUrl}");
        Session::set('_last_whatsapp_url', "https://wa.me/?text={$waText}");
        $this->redirect('/sales/' . $docId);
    }

    public function viewSharedDocument(Request $request, array $params): never
    {
        $token = trim((string) ($params['token'] ?? ''));
        $stmt = Database::connection()->prepare("
            SELECT * FROM document_share_links
            WHERE share_token = :tok AND expires_at > NOW()
            LIMIT 1
        ");
        $stmt->execute(['tok' => $token]);
        $link = $stmt->fetch();
        if (!$link) {
            throw new NotFoundException('Shared document link is invalid or has expired.');
        }

        $bizId = (int) $link['business_id'];
        $sale = (new Sale())->findFull($bizId, (int) $link['document_id']);
        if ($sale === null) {
            throw new NotFoundException('Document not found.');
        }

        if ($request->query('download') === 'pdf') {
            $pdf = (new PdfService())->renderInvoicePdf((new Business())->find($bizId), $sale);
            http_response_code(200);
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="invoice.pdf"');
            echo $pdf;
            exit;
        }

        $this->view('documents/invoice_print', [
            'title' => 'Shared Invoice ' . $sale['invoice_number'],
            'sale' => $sale,
            'business' => (new Business())->find($bizId),
            'format' => 'A4',
            'shareToken' => $token,
        ], null);
    }
}
