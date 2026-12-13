<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Pure-PHP PDF 1.4 Generator (zero external binary or Composer dependencies).
 * Produces valid application/pdf documents for GST Invoices and Khata Statements
 * across both Windows XAMPP and Hostinger shared hosting.
 */
final class PdfService
{
    public function renderInvoicePdf(array $business, array $sale): string
    {
        $lines = [];
        $lines[] = strtoupper((string) ($business['name'] ?? 'PLUMBING ERP'));
        if (!empty($business['address_line1'])) {
            $lines[] = $business['address_line1'] . ', ' . ($business['city'] ?? '') . ' ' . ($business['pincode'] ?? '');
        }
        $lines[] = 'GSTIN: ' . ($business['gstin'] ?? 'N/A') . '  |  State: ' . ($business['state_name'] ?? '') . ' (' . ($business['state_code'] ?? '') . ')';
        $lines[] = str_repeat('-', 84);
        $lines[] = (($sale['is_gst'] ?? 1) ? 'TAX INVOICE: ' : 'ESTIMATE: ') . $sale['invoice_number'] . '    Date: ' . date('d-m-Y', strtotime($sale['invoice_date']));
        $lines[] = 'Customer: ' . $sale['customer_name'] . (!empty($sale['customer_gstin']) ? '  (GSTIN: ' . $sale['customer_gstin'] . ')' : '');
        if (!empty($sale['customer_phone'])) {
            $lines[] = 'Phone: ' . $sale['customer_phone'] . '  |  State: ' . ($sale['customer_state'] ?? '');
        }
        $lines[] = str_repeat('-', 84);
        $lines[] = sprintf('%-32s %-10s %10s %10s %14s', 'Item', 'HSN', 'Qty', 'Rate', 'Total (INR)');
        $lines[] = str_repeat('-', 84);

        foreach ($sale['items'] ?? [] as $it) {
            $name = substr($it['product_name'] . ' ' . $it['variant_name'], 0, 31);
            $hsn = substr((string) ($it['hsn_code'] ?? '-'), 0, 9);
            $qtyStr = number_format((float) $it['qty'], 2) . ' ' . $it['unit_code'];
            $rateStr = number_format((float) $it['unit_price'], 2);
            $totStr = number_format((float) $it['line_total'], 2);
            $lines[] = sprintf('%-32s %-10s %10s %10s %14s', $name, $hsn, $qtyStr, $rateStr, $totStr);
        }

        $lines[] = str_repeat('-', 84);
        $lines[] = sprintf('%66s %16s', 'Taxable Value:', 'INR ' . number_format((float) $sale['taxable_total'], 2));
        if ((int) ($sale['is_inter_state'] ?? 0) === 1) {
            $lines[] = sprintf('%66s %16s', 'IGST:', 'INR ' . number_format((float) $sale['igst_total'], 2));
        } else {
            $lines[] = sprintf('%66s %16s', 'CGST:', 'INR ' . number_format((float) $sale['cgst_total'], 2));
            $lines[] = sprintf('%66s %16s', 'SGST:', 'INR ' . number_format((float) $sale['sgst_total'], 2));
        }
        if ((float) ($sale['bill_discount'] ?? 0) > 0) {
            $lines[] = sprintf('%66s %16s', 'Bill Discount:', '- INR ' . number_format((float) $sale['bill_discount'], 2));
        }
        $lines[] = sprintf('%66s %16s', 'GRAND TOTAL:', 'INR ' . number_format((float) $sale['grand_total'], 2));
        $lines[] = sprintf('%66s %16s', 'Paid Amount:', 'INR ' . number_format((float) $sale['paid_amount'], 2));
        $lines[] = sprintf('%66s %16s', 'Balance Due:', 'INR ' . number_format((float) $sale['balance_due'], 2));
        $lines[] = str_repeat('-', 84);

        if (!empty($business['bank_name'])) {
            $lines[] = 'Bank: ' . $business['bank_name'] . ' | A/C: ' . ($business['bank_account_number'] ?? '') . ' | IFSC: ' . ($business['bank_ifsc'] ?? '');
        }
        if (!empty($business['invoice_footer'])) {
            $lines[] = substr((string) $business['invoice_footer'], 0, 84);
        }

        return $this->buildPdfFromLines($lines);
    }

    public function renderCustomerStatementPdf(array $business, array $statement): string
    {
        $c = $statement['customer'];
        $lines = [];
        $lines[] = strtoupper((string) ($business['name'] ?? 'PLUMBING ERP')) . ' - CUSTOMER KHATA STATEMENT';
        $lines[] = 'Customer: ' . $c['name'] . '  |  Phone: ' . ($c['phone'] ?? '-');
        $lines[] = 'Current Outstanding: INR ' . number_format((float) $statement['outstanding_balance'], 2);
        $lines[] = str_repeat('-', 84);
        $lines[] = sprintf('%-12s %-18s %-22s %10s %10s %10s', 'Date', 'Document', 'Particulars', 'Debit', 'Credit', 'Balance');
        $lines[] = str_repeat('-', 84);

        foreach ($statement['entries'] ?? [] as $e) {
            $lines[] = sprintf(
                '%-12s %-18s %-22s %10s %10s %10s',
                date('d-m-Y', strtotime($e['txn_date'])),
                substr((string) $e['doc_number'], 0, 17),
                substr((string) $e['ref_note'], 0, 21),
                number_format((float) $e['debit'], 2),
                number_format((float) $e['credit'], 2),
                number_format((float) $e['running_balance'], 2)
            );
        }

        return $this->buildPdfFromLines($lines);
    }

    /**
     * Generates a multi-page A4 Courier-monospaced PDF 1.4 binary string.
     */
    private function buildPdfFromLines(array $lines): string
    {
        $pages = array_chunk($lines, 52);
        if (empty($pages)) {
            $pages = [['Empty Document']];
        }

        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $pageObjectIds = [];
        $nextId = 4;

        foreach ($pages as $pageLines) {
            $contentStream = "BT\n/F1 9.5 Tf\n36 800 Td\n13.5 TL\n";
            foreach ($pageLines as $idx => $line) {
                $escaped = $this->escapePdfText($this->asciiSanitize($line));
                if ($idx === 0) {
                    $contentStream .= "({$escaped}) Tj\n";
                } else {
                    $contentStream .= "T* ({$escaped}) Tj\n";
                }
            }
            $contentStream .= "ET";

            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = "<< /Length " . strlen($contentStream) . " >>\nstream\n{$contentStream}\nendstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentId} 0 R >>";
            $pageObjectIds[] = "{$pageId} 0 R";
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageObjectIds) . "] /Count " . count($pageObjectIds) . " >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function asciiSanitize(string $text): string
    {
        $text = str_replace('₹', 'INR ', $text);
        return preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';
    }
}
