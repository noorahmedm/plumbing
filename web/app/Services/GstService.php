<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Centralized Indian GST Calculation Service using bcmath.
 * Handles tax-exclusive, tax-inclusive, intra-state (CGST+SGST), and inter-state (IGST).
 */
final class GstService
{
    public function calculateLine(
        string|int|float $qty,
        string|int|float $unitPrice,
        string|int|float $discountAmount,
        string|int|float $gstRatePercent,
        bool $isInterState = false,
        bool $taxInclusive = false,
        bool $isGstEnabled = true
    ): array {
        $q = $this->dec($qty, 4);
        $price = $this->dec($unitPrice, 2);
        $discount = $this->dec($discountAmount, 2);
        $rate = $isGstEnabled ? $this->dec($gstRatePercent, 2) : '0.00';

        $grossLine = $this->round2(bcmul($q, $price, 6));
        if (bccomp($discount, $grossLine, 2) > 0) {
            $discount = $grossLine;
        }
        $netLine = bcsub($grossLine, $discount, 2);

        if (!$isGstEnabled || bccomp($rate, '0.00', 2) === 0) {
            return [
                'gross_amount' => $grossLine,
                'discount_amount' => $discount,
                'taxable_value' => $netLine,
                'gst_rate' => '0.00',
                'cgst_rate' => '0.00',
                'sgst_rate' => '0.00',
                'igst_rate' => '0.00',
                'cgst_amount' => '0.00',
                'sgst_amount' => '0.00',
                'igst_amount' => '0.00',
                'total_tax' => '0.00',
                'line_total' => $netLine,
            ];
        }

        if ($taxInclusive) {
            // taxable = net / (1 + rate/100)
            $divisor = bcadd('1', bcdiv($rate, '100', 6), 6);
            $taxable = $this->round2(bcdiv($netLine, $divisor, 6));
            $totalTax = bcsub($netLine, $taxable, 2);
            $lineTotal = $netLine;
        } else {
            $taxable = $netLine;
            $totalTax = $this->round2(bcdiv(bcmul($taxable, $rate, 6), '100', 6));
            $lineTotal = bcadd($taxable, $totalTax, 2);
        }

        if ($isInterState) {
            $cgstRate = '0.00';
            $sgstRate = '0.00';
            $igstRate = $rate;
            $cgstAmt = '0.00';
            $sgstAmt = '0.00';
            $igstAmt = $totalTax;
        } else {
            $halfRate = bcdiv($rate, '2', 2);
            $cgstRate = $halfRate;
            $sgstRate = $halfRate;
            $igstRate = '0.00';
            $cgstAmt = $this->round2(bcdiv($totalTax, '2', 4));
            $sgstAmt = bcsub($totalTax, $cgstAmt, 2);
            $igstAmt = '0.00';
        }

        return [
            'gross_amount' => $grossLine,
            'discount_amount' => $discount,
            'taxable_value' => $taxable,
            'gst_rate' => $rate,
            'cgst_rate' => $cgstRate,
            'sgst_rate' => $sgstRate,
            'igst_rate' => $igstRate,
            'cgst_amount' => $cgstAmt,
            'sgst_amount' => $sgstAmt,
            'igst_amount' => $igstAmt,
            'total_tax' => $totalTax,
            'line_total' => $lineTotal,
        ];
    }

    private function dec(string|int|float $val, int $scale): string
    {
        return number_format((float) $val, $scale, '.', '');
    }

    private function round2(string $val): string
    {
        $neg = str_starts_with($val, '-');
        $abs = ltrim($val, '+-');
        $rounded = bcadd(bcadd($abs, '0.005', 4), '0', 2);
        return ($neg && bccomp($rounded, '0.00', 2) !== 0 ? '-' : '') . $rounded;
    }
}
