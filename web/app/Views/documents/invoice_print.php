<?php
use App\Core\View;

$isThermal = in_array($format, ['80mm', '58mm'], true);
$widthCss = match ($format) {
    '58mm' => '54mm',
    '80mm' => '76mm',
    'A5' => '148mm',
    default => '210mm',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= View::e($title) ?></title>
    <style>
        @page { size: <?= $format === '80mm' ? '80mm auto' : ($format === '58mm' ? '58mm auto' : $format) ?>; margin: <?= $isThermal ? '2mm' : '10mm' ?>; }
        body { font-family: <?= $isThermal ? 'monospace' : 'Arial, sans-serif' ?>; font-size: <?= $isThermal ? '11px' : ($format === 'A5' ? '11px' : '13px') ?>; color: #111; margin: 0; padding: 12px; background: #f8fafc; }
        .sheet { width: <?= $widthCss ?>; max-width: 100%; margin: 0 auto; background: #fff; padding: <?= $isThermal ? '6px' : '20px' ?>; box-sizing: border-box; border: 1px solid #cbd5e1; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { padding: <?= $isThermal ? '3px 2px' : '6px 8px' ?>; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background: #f1f5f9; }
        .num { text-align: right; }
        .no-print { text-align: center; margin-bottom: 12px; }
        @media print { body { background: #fff; padding: 0; } .sheet { border: none; width: 100%; } .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()" style="padding:8px 18px;font-weight:bold;cursor:pointer;">Print (<?= View::e($format) ?>)</button>
    <?php if (!empty($shareToken)): ?>
        <a href="<?= View::url('/share/' . $shareToken . '?download=pdf') ?>" style="margin-left:10px;">Download PDF</a>
    <?php else: ?>
        <a href="<?= View::url('/documents/invoice/' . (int) $sale['id'] . '/pdf') ?>" style="margin-left:10px;">Download PDF</a>
    <?php endif; ?>
</div>

<div class="sheet">
    <div style="text-align:center; border-bottom:1px dashed #94a3b8; padding-bottom:8px;">
        <?php if (!empty($business['logo_path']) && !$isThermal): ?>
            <img src="<?= View::url('/' . ltrim($business['logo_path'], '/')) ?>" alt="Logo" style="max-height:52px;margin-bottom:4px;"><br>
        <?php endif; ?>
        <strong style="font-size:<?= $isThermal ? '13px' : '18px' ?>;"><?= View::e($business['name'] ?? '') ?></strong><br>
        <span><?= View::e(($business['address_line1'] ?? '') . ', ' . ($business['city'] ?? '') . ' ' . ($business['pincode'] ?? '')) ?></span><br>
        <span>Phone: <?= View::e($business['phone'] ?? '') ?> | GSTIN: <?= View::e($business['gstin'] ?? 'N/A') ?></span>
    </div>

    <div style="margin-top:8px; display:flex; justify-content:space-between; flex-wrap:wrap;">
        <div>
            <strong><?= (int) $sale['is_gst'] === 1 ? 'TAX INVOICE' : 'ESTIMATE' ?>: <?= View::e($sale['invoice_number']) ?></strong><br>
            <span>Date: <?= View::formatDate($sale['invoice_date']) ?></span>
        </div>
        <div>
            <strong>To: <?= View::e($sale['customer_name']) ?></strong><br>
            <?php if (!empty($sale['customer_gstin'])): ?><span>GSTIN: <?= View::e($sale['customer_gstin']) ?></span><br><?php endif; ?>
            <span><?= View::e($sale['customer_phone'] ?? '') ?></span>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <?php if (!$isThermal): ?><th>HSN</th><?php endif; ?>
                <th class="num">Qty</th>
                <th class="num">Rate</th>
                <th class="num">Amt</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($sale['items'] as $it): ?>
            <tr>
                <td><?= View::e($it['product_name']) ?> <small>(<?= View::e($it['sku']) ?>)</small></td>
                <?php if (!$isThermal): ?><td><?= View::e($it['hsn_code'] ?? '-') ?></td><?php endif; ?>
                <td class="num"><?= number_format((float) $it['qty'], 2) ?> <?= View::e($it['unit_code']) ?></td>
                <td class="num"><?= number_format((float) $it['unit_price'], 2) ?></td>
                <td class="num"><?= number_format((float) $it['line_total'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top:10px; border-top:1px dashed #94a3b8; padding-top:6px;">
        <div style="display:flex;justify-content:space-between;"><span>Taxable:</span><span><?= View::formatInr($sale['taxable_total']) ?></span></div>
        <?php if ((int) $sale['is_inter_state'] === 1): ?>
            <div style="display:flex;justify-content:space-between;"><span>IGST:</span><span><?= View::formatInr($sale['igst_total']) ?></span></div>
        <?php else: ?>
            <div style="display:flex;justify-content:space-between;"><span>CGST + SGST:</span><span><?= View::formatInr((float) $sale['cgst_total'] + (float) $sale['sgst_total']) ?></span></div>
        <?php endif; ?>
        <div style="display:flex;justify-content:space-between;font-weight:bold;font-size:1.1em;margin-top:4px;"><span>GRAND TOTAL:</span><span><?= View::formatInr($sale['grand_total']) ?></span></div>
        <div style="display:flex;justify-content:space-between;"><span>Paid / Balance:</span><span><?= View::formatInr($sale['paid_amount']) ?> / <?= View::formatInr($sale['balance_due']) ?></span></div>
    </div>

    <?php if (!empty($business['bank_name']) && !$isThermal): ?>
        <div style="margin-top:10px;font-size:0.9em;border-top:1px solid #e2e8f0;padding-top:6px;">
            <strong>Bank:</strong> <?= View::e($business['bank_name']) ?> | A/C: <?= View::e($business['bank_account_number'] ?? '') ?> | IFSC: <?= View::e($business['bank_ifsc'] ?? '') ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($business['invoice_footer'])): ?>
        <div style="margin-top:8px;font-size:0.85em;color:#475569;text-align:center;"><?= View::e($business['invoice_footer']) ?></div>
    <?php endif; ?>
</div>
</body>
</html>
