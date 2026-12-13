<?php
use App\Core\View;

$g3b = $gst['gstr3b'];
$g1 = $gst['gstr1'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Indian GST Preparation Reports (GSTR-1 &amp; GSTR-3B)</h2>
        <p class="text-muted small mb-0">Preparation summary &amp; exportable registers for tax filing review.</p>
    </div>
    <form method="GET" action="<?= View::url('/reports/gst') ?>" class="d-flex gap-2 align-items-center">
        <input type="date" name="from" value="<?= View::e($gst['from_date']) ?>" class="form-control form-control-sm">
        <input type="date" name="to" value="<?= View::e($gst['to_date']) ?>" class="form-control form-control-sm">
        <button type="submit" class="btn btn-primary btn-sm">Run</button>
        <a href="<?= View::url('/reports/export?type=sales_gst&from=' . urlencode($gst['from_date']) . '&to=' . urlencode($gst['to_date'])) ?>" class="btn btn-outline-success btn-sm">CSV Sales</a>
        <a href="<?= View::url('/reports/export?type=purchase_gst&from=' . urlencode($gst['from_date']) . '&to=' . urlencode($gst['to_date'])) ?>" class="btn btn-outline-info btn-sm">CSV Purchase</a>
        <a href="<?= View::url('/reports/export?type=gstr1_hsn&from=' . urlencode($gst['from_date']) . '&to=' . urlencode($gst['to_date'])) ?>" class="btn btn-outline-secondary btn-sm">CSV HSN</a>
    </form>
</div>

<!-- GSTR-3B Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">GSTR-3B (3.1) Output GST Liability</span>
                <span class="kpi-icon stitch-icon-danger"><i class="bi bi-arrow-up-right-circle"></i></span>
            </div>
            <div class="h4 fw-bold text-danger mb-1 tabular-nums"><?= View::formatInr($g3b['total_output_tax']) ?></div>
            <div class="small text-muted tabular-nums">C: <?= View::formatInr($g3b['outward_cgst']) ?> | S: <?= View::formatInr($g3b['outward_sgst']) ?> | I: <?= View::formatInr($g3b['outward_igst']) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">GSTR-3B (4) Eligible Input Tax Credit (ITC)</span>
                <span class="kpi-icon stitch-icon-success"><i class="bi bi-arrow-down-left-circle"></i></span>
            </div>
            <div class="h4 fw-bold text-success mb-1 tabular-nums"><?= View::formatInr($g3b['total_itc']) ?></div>
            <div class="small text-muted tabular-nums">C: <?= View::formatInr($g3b['itc_cgst']) ?> | S: <?= View::formatInr($g3b['itc_sgst']) ?> | I: <?= View::formatInr($g3b['itc_igst']) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Net GST Payable / (ITC Credit)</span>
                <span class="kpi-icon stitch-icon-primary"><i class="bi bi-bank2"></i></span>
            </div>
            <div class="h4 fw-bold mb-1 tabular-nums" style="color:#17365D;"><?= View::formatInr($g3b['net_gst_payable']) ?></div>
            <div class="small text-muted tabular-nums">Outward Taxable: <?= View::formatInr($g3b['outward_taxable']) ?></div>
        </div>
    </div>
</div>

<!-- GSTR-1 HSN Summary -->
<div class="erp-card mb-4">
    <div class="erp-card-header">
        <span>GSTR-1 Table 12: HSN-wise Summary (B2B: <?= (int) $g1['b2b_count'] ?> | B2C: <?= (int) $g1['b2c_count'] ?>)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>HSN</th><th>UQC</th><th>Total Qty</th><th>Taxable</th><th>CGST</th><th>SGST</th><th>IGST</th><th>Total Value</th></tr></thead>
            <tbody>
            <?php if (empty($g1['hsn_summary'])): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No GST outward supplies in selected period.</td></tr>
            <?php else: ?>
                <?php foreach ($g1['hsn_summary'] as $h): ?>
                    <tr>
                        <td class="font-monospace fw-bold small"><?= View::e($h['hsn_code']) ?></td>
                        <td class="small"><?= View::e($h['uqc']) ?></td>
                        <td class="small"><?= number_format((float) $h['total_qty'], 2) ?></td>
                        <td class="small"><?= View::formatInr($h['taxable_value']) ?></td>
                        <td class="small"><?= View::formatInr($h['cgst_amount']) ?></td>
                        <td class="small"><?= View::formatInr($h['sgst_amount']) ?></td>
                        <td class="small"><?= View::formatInr($h['igst_amount']) ?></td>
                        <td class="fw-bold"><?= View::formatInr($h['total_value']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Registers -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="erp-card">
            <div class="erp-card-header"><span>Sales GST Register</span></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Invoice</th><th>Date</th><th>Customer / GSTIN</th><th>Taxable</th><th>Tax</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($gst['sales_register'] as $sr): ?>
                        <tr>
                            <td class="font-monospace small"><?= View::e($sr['invoice_number']) ?></td>
                            <td class="small"><?= View::formatDate($sr['invoice_date']) ?></td>
                            <td class="small"><?= View::e($sr['customer_name']) ?><div class="text-muted font-monospace"><?= View::e($sr['customer_gstin'] ?? 'B2C') ?></div></td>
                            <td class="small"><?= View::formatInr($sr['taxable_total']) ?></td>
                            <td class="small"><?= View::formatInr($sr['tax_total']) ?></td>
                            <td class="fw-bold small"><?= View::formatInr($sr['grand_total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="erp-card">
            <div class="erp-card-header"><span>Purchase Input GST Register</span></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Bill</th><th>Date</th><th>Supplier / GSTIN</th><th>Taxable</th><th>ITC</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($gst['purchase_register'] as $pr): ?>
                        <tr>
                            <td class="font-monospace small"><?= View::e($pr['purchase_number']) ?></td>
                            <td class="small"><?= View::formatDate($pr['purchase_date']) ?></td>
                            <td class="small"><?= View::e($pr['supplier_name']) ?><div class="text-muted font-monospace"><?= View::e($pr['supplier_gstin'] ?? 'Unreg') ?></div></td>
                            <td class="small"><?= View::formatInr($pr['taxable_total']) ?></td>
                            <td class="small text-success"><?= View::formatInr($pr['tax_total']) ?></td>
                            <td class="fw-bold small"><?= View::formatInr($pr['grand_total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
