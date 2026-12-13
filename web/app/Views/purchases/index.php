<?php
use App\Core\Auth;
use App\Core\View;

$canManage = Auth::can('purchases.manage');
$totalPurchases = 0.0;
$totalPayable = 0.0;
foreach ($purchases as $pr) {
    $totalPurchases += (float) ($pr['grand_total'] ?? 0);
    $totalPayable += (float) ($pr['balance_due'] ?? 0);
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Purchase Bills &amp; Input GST</h2>
        <p class="text-muted small mb-0">Atomic purchase posting updates inventory, pipe lots, landed cost, and supplier ledger.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= View::url('/purchases/orders') ?>" class="btn btn-outline-secondary btn-sm">Purchase Orders</a>
        <a href="<?= View::url('/purchases/returns') ?>" class="btn btn-outline-secondary btn-sm">Debit Notes / Returns</a>
        <?php if ($canManage): ?>
            <a href="<?= View::url('/purchases/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> New Purchase Bill</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Purchase Bills</div><div class="h4 fw-bold mt-1 mb-0 tabular-nums"><?= count($purchases) ?></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Total Billed Value</div><div class="h4 fw-bold text-primary mt-1 mb-0 tabular-nums"><?= View::formatInr($totalPurchases) ?></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Payable Due</div><div class="h4 fw-bold text-danger mt-1 mb-0 tabular-nums"><?= View::formatInr($totalPayable) ?></div></div></div>
</div>

<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/purchases') ?>" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Search Bill / Supplier Invoice</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= View::e($filters['q'] ?? '') ?>" placeholder="Bill no, supplier invoice...">
        </div>
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Supplier</label>
            <select name="supplier_id" class="form-select form-select-sm">
                <option value="">All Suppliers</option>
                <?php foreach ($suppliers ?? [] as $s): ?>
                    <option value="<?= (int) $s['id'] ?>" <?= (string) ($filters['supplier_id'] ?? '') === (string) $s['id'] ? 'selected' : '' ?>><?= View::e($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            <a href="<?= View::url('/purchases') ?>" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-dt-filter-col="6" data-dt-filter-label="Status">
            <thead class="table-light">
                <tr>
                    <th>Bill No.</th>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th class="text-end">Taxable / GST</th>
                    <th class="text-end">Grand Total</th>
                    <th class="text-end">Balance Due</th>
                    <th>Status</th>
                    <th class="text-end">View</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($purchases)): ?>
                <tr><td colspan="8" class="text-center text-muted py-5">No purchase bills recorded yet.</td></tr>
            <?php else: ?>
                <?php foreach ($purchases as $p): ?>
                    <tr>
                        <td>
                            <a href="<?= View::url('/purchases/' . (int) $p['id']) ?>" class="fw-semibold font-monospace text-decoration-none"><?= View::e($p['purchase_number']) ?></a>
                            <div class="small text-muted font-monospace">Inv: <?= View::e($p['supplier_invoice_no'] ?? '-') ?></div>
                        </td>
                        <td class="small text-nowrap tabular-nums"><?= View::formatDate($p['purchase_date']) ?></td>
                        <td>
                            <div class="fw-medium"><?= View::e($p['supplier_name']) ?></div>
                            <div class="small text-muted"><?= (int) $p['is_inter_state'] === 1 ? 'Inter-State (IGST)' : 'Intra-State (CGST+SGST)' ?></div>
                        </td>
                        <td class="small text-end tabular-nums">
                            <div><?= View::formatInr($p['taxable_total']) ?></div>
                            <div class="text-muted">Tax: <?= View::formatInr($p['tax_total']) ?></div>
                        </td>
                        <td class="fw-bold text-end tabular-nums"><?= View::formatInr($p['grand_total']) ?></td>
                        <td class="fw-semibold text-end tabular-nums <?= (float) $p['balance_due'] > 0 ? 'text-danger' : 'text-success' ?>"><?= View::formatInr($p['balance_due']) ?></td>
                        <td><span class="stitch-pill stitch-pill-<?= $p['payment_status'] === 'paid' ? 'success' : ($p['payment_status'] === 'partial' ? 'warning' : 'danger') ?> text-uppercase"><?= View::e($p['payment_status']) ?></span></td>
                        <td class="text-end"><a href="<?= View::url('/purchases/' . (int) $p['id']) ?>" class="btn btn-sm btn-outline-primary">Details</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
