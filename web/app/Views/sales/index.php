<?php
use App\Core\Auth;
use App\Core\View;

$totalSales = 0.0;
$totalDue = 0.0;
foreach ($sales as $sr) {
    if (($sr['status'] ?? '') !== 'cancelled') {
        $totalSales += (float) ($sr['grand_total'] ?? 0);
        $totalDue += (float) ($sr['balance_due'] ?? 0);
    }
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Sales Invoices</h2>
        <p class="text-muted small mb-0">Retail POS &amp; Wholesale GST invoices with atomic stock and tax tracking.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= View::url('/sales/quotations') ?>" class="btn btn-outline-secondary btn-sm">Quotations</a>
        <a href="<?= View::url('/sales/challans') ?>" class="btn btn-outline-secondary btn-sm">Challans</a>
        <a href="<?= View::url('/sales/returns') ?>" class="btn btn-outline-secondary btn-sm">Returns</a>
        <?php if (Auth::can('sales.create')): ?>
            <a href="<?= View::url('/pos') ?>" class="btn btn-primary btn-sm"><i class="bi bi-cart-plus me-1"></i> Open POS Billing</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Invoices Listed</div><div class="h4 fw-bold mt-1 mb-0 tabular-nums"><?= count($sales) ?></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Total Billed Value</div><div class="h4 fw-bold text-primary mt-1 mb-0 tabular-nums"><?= View::formatInr($totalSales) ?></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Receivable Balance Due</div><div class="h4 fw-bold text-danger mt-1 mb-0 tabular-nums"><?= View::formatInr($totalDue) ?></div></div></div>
</div>

<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/sales') ?>" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label small fw-semibold mb-1">Search Invoice or Customer</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= View::e($filters['q'] ?? '') ?>" placeholder="Invoice no. or customer name...">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Payment Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                <?php foreach (['paid' => 'Paid', 'partial' => 'Partial', 'unpaid' => 'Unpaid'] as $k => $lbl): ?>
                    <option value="<?= $k ?>" <?= ($filters['status'] ?? '') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            <a href="<?= View::url('/sales') ?>" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-dt-filter-col="6" data-dt-filter-label="Status">
            <thead class="table-light">
                <tr>
                    <th>Invoice No.</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th class="text-end">Taxable / GST</th>
                    <th class="text-end">Grand Total</th>
                    <th class="text-end">Balance Due</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($sales)): ?>
                <tr><td colspan="8" class="text-center text-muted py-5">No sales invoices generated yet.</td></tr>
            <?php else: ?>
                <?php foreach ($sales as $s): ?>
                    <tr>
                        <td>
                            <a href="<?= View::url('/sales/' . (int) $s['id']) ?>" class="fw-semibold font-monospace text-decoration-none"><?= View::e($s['invoice_number']) ?></a>
                            <div class="small text-muted"><?= (int) $s['is_gst'] === 1 ? 'GST' : 'Non-GST' ?> &bull; <?= ucfirst($s['price_tier']) ?></div>
                        </td>
                        <td class="small text-nowrap tabular-nums"><?= View::formatDate($s['invoice_date']) ?></td>
                        <td class="small fw-medium"><?= View::e($s['customer_name']) ?></td>
                        <td class="small text-end tabular-nums">
                            <div><?= View::formatInr($s['taxable_total']) ?></div>
                            <div class="text-muted">Tax: <?= View::formatInr($s['tax_total']) ?></div>
                        </td>
                        <td class="fw-bold text-end tabular-nums"><?= View::formatInr($s['grand_total']) ?></td>
                        <td class="fw-semibold text-end tabular-nums <?= (float) $s['balance_due'] > 0 ? 'text-danger' : 'text-success' ?>"><?= View::formatInr($s['balance_due']) ?></td>
                        <td>
                            <?php if ($s['status'] === 'cancelled'): ?>
                                <span class="badge text-bg-secondary">CANCELLED</span>
                            <?php else: ?>
                                <span class="stitch-pill stitch-pill-<?= $s['payment_status'] === 'paid' ? 'success' : ($s['payment_status'] === 'partial' ? 'warning' : 'danger') ?> text-uppercase"><?= View::e($s['payment_status']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= View::url('/sales/' . (int) $s['id']) ?>" class="btn btn-sm btn-outline-primary">Invoice</a>
                            <a href="<?= View::url('/documents/invoice/' . (int) $s['id'] . '/print?format=A4') ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print A4"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
