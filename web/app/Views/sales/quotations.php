<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Quotations &amp; Estimates</h2>
        <p class="text-muted small mb-0">Proforma estimates for plumbers, contractors, and walk-in buyers.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (Auth::can('sales.create')): ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickQuotationModal">
                <i class="bi bi-plus-lg me-1"></i> New Quotation
            </button>
        <?php endif; ?>
        <a href="<?= View::url('/sales') ?>" class="btn btn-outline-secondary btn-sm">Sales Invoices</a>
    </div>
</div>

<div class="erp-card overflow-hidden">
    <div class="erp-card-header"><span>Quotation Register</span></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Quotation No.</th><th>Date</th><th>Valid Until</th><th>Customer</th><th class="text-end">Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($quotations)): ?>
                <tr><td colspan="6" class="text-center text-muted py-5">No quotations created yet.</td></tr>
            <?php else: ?>
                <?php foreach ($quotations as $q): ?>
                    <tr>
                        <td class="font-monospace small fw-semibold"><?= View::e($q['quotation_number']) ?></td>
                        <td class="small tabular-nums"><?= View::formatDate($q['quotation_date']) ?></td>
                        <td class="small tabular-nums"><?= View::formatDate($q['valid_until']) ?></td>
                        <td class="small fw-medium"><?= View::e($q['customer_name']) ?></td>
                        <td class="fw-bold text-end tabular-nums"><?= View::formatInr($q['grand_total']) ?></td>
                        <td><span class="stitch-pill stitch-pill-primary text-uppercase"><?= View::e($q['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (Auth::can('sales.create')): ?>
<div class="modal fade" id="quickQuotationModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/sales/quotations') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Create Quotation / Estimate</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Customer *</label><select name="customer_id" class="form-select form-select-sm" required><?php foreach ($customers as $c): ?><option value="<?= (int) $c['id'] ?>"><?= View::e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">Date *</label><input type="date" name="quotation_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">Price Tier</label><select name="price_tier" class="form-select form-select-sm"><option value="retail">Retail</option><option value="wholesale">Wholesale</option></select></div>
        </div>
        <div class="mb-2"><label class="form-label small fw-semibold">Item *</label><select name="items[0][variant_id]" class="form-select form-select-sm"><?php foreach ($variants as $v): ?><option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku']) ?></option><?php endforeach; ?></select></div>
        <div class="row g-2">
            <div class="col-4"><label class="form-label small fw-semibold">Unit</label><select name="items[0][unit_id]" class="form-select form-select-sm"><?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option><?php endforeach; ?></select></div>
            <div class="col-4"><label class="form-label small fw-semibold">Qty *</label><input type="number" step="0.0001" min="0.0001" name="items[0][qty]" class="form-control form-control-sm" required></div>
            <div class="col-4"><label class="form-label small fw-semibold">Rate ₹ *</label><input type="number" step="0.01" min="0" name="items[0][unit_price]" class="form-control form-control-sm" required></div>
        </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Create Quotation</button></div>
</form></div></div>
<?php endif; ?>
