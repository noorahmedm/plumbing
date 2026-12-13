<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Purchase Returns &amp; Debit Notes</h2>
        <p class="text-muted small mb-0">Stock reversals and supplier payable adjustments with Input GST credit reversal.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (Auth::can('purchases.manage')): ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickPurchaseReturnModal">
                <i class="bi bi-plus-lg me-1"></i> Post Debit Note
            </button>
        <?php endif; ?>
        <a href="<?= View::url('/purchases') ?>" class="btn btn-outline-secondary btn-sm">Purchase Bills</a>
    </div>
</div>

<div class="erp-card overflow-hidden">
    <div class="erp-card-header"><span>Issued Debit Notes</span></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Debit Note</th><th>Date</th><th>Supplier</th><th class="text-end">Total</th><th>Reason</th></tr></thead>
            <tbody>
            <?php if (empty($returns)): ?>
                <tr><td colspan="5" class="text-center text-muted py-5">No purchase returns recorded yet.</td></tr>
            <?php else: ?>
                <?php foreach ($returns as $r): ?>
                    <tr>
                        <td class="font-monospace small fw-semibold"><?= View::e($r['debit_note_number']) ?></td>
                        <td class="small tabular-nums"><?= View::formatDate($r['return_date']) ?></td>
                        <td class="small fw-medium"><?= View::e($r['supplier_name']) ?></td>
                        <td class="fw-bold text-success text-end tabular-nums"><?= View::formatInr($r['grand_total']) ?></td>
                        <td class="small text-muted"><?= View::e($r['reason'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (Auth::can('purchases.manage')): ?>
<div class="modal fade" id="quickPurchaseReturnModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/purchases/returns') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Post Purchase Return / Debit Note</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Supplier *</label><select name="supplier_id" class="form-select form-select-sm" required><?php foreach ($suppliers as $s): ?><option value="<?= (int) $s['id'] ?>"><?= View::e($s['name']) ?></option><?php endforeach; ?></select></div>
        <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">Warehouse *</label><select name="warehouse_id" class="form-select form-select-sm" required><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-6"><label class="form-label small fw-semibold">Return Date *</label><input type="date" name="return_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
        </div>
        <div class="mb-2"><label class="form-label small fw-semibold">Item *</label><select name="items[0][variant_id]" class="form-select form-select-sm"><?php foreach ($variants as $v): ?><option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku']) ?></option><?php endforeach; ?></select></div>
        <div class="row g-2 mb-2">
            <div class="col-4"><label class="form-label small fw-semibold">Unit</label><select name="items[0][unit_id]" class="form-select form-select-sm"><?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option><?php endforeach; ?></select></div>
            <div class="col-4"><label class="form-label small fw-semibold">Qty *</label><input type="number" step="0.0001" min="0.0001" name="items[0][qty]" class="form-control form-control-sm" required></div>
            <div class="col-4"><label class="form-label small fw-semibold">Rate ₹ *</label><input type="number" step="0.01" min="0" name="items[0][unit_price]" class="form-control form-control-sm" required></div>
        </div>
        <div class="mb-0"><label class="form-label small fw-semibold">Reason</label><input type="text" name="reason" class="form-control form-control-sm" placeholder="Defective / damaged"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-warning btn-sm fw-semibold">Post Debit Note</button></div>
</form></div></div>
<?php endif; ?>
