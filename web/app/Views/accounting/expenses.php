<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$expTotal = 0.0;
$taxTotal = 0.0;
foreach ($expenses as $ex) {
    $expTotal += (float) ($ex['total_amount'] ?? 0);
    $taxTotal += (float) ($ex['tax_amount'] ?? 0);
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Expense Management</h2>
        <p class="text-muted small mb-0">Business overheads posted directly to double-entry expense ledgers.</p>
    </div>
    <?php if (Auth::can('accounting.manage')): ?>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#recordExpenseModal">
            <i class="bi bi-plus-lg me-1"></i> Record Expense
        </button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Total Expenses</div><div class="h4 fw-bold text-danger mt-1 mb-0 tabular-nums"><?= View::formatInr($expTotal) ?></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Input GST on Expenses</div><div class="h4 fw-bold text-success mt-1 mb-0 tabular-nums"><?= View::formatInr($taxTotal) ?></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Posted Vouchers</div><div class="h4 fw-bold mt-1 mb-0 tabular-nums"><?= count($expenses) ?></div></div></div>
</div>

<div class="erp-card overflow-hidden">
    <div class="erp-card-header"><span>Expense Register</span></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-dt-filter-col="4" data-dt-filter-label="Mode">
            <thead class="table-light"><tr><th>Date</th><th>Expense No.</th><th>Category</th><th>Payee</th><th>Mode</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            <?php if (empty($expenses)): ?>
                <tr><td colspan="6" class="text-center text-muted py-5">No expenses recorded yet.</td></tr>
            <?php else: ?>
                <?php foreach ($expenses as $ex): ?>
                    <tr>
                        <td class="small tabular-nums"><?= View::formatDate($ex['expense_date']) ?></td>
                        <td class="font-monospace small fw-semibold"><?= View::e($ex['expense_number']) ?></td>
                        <td class="small"><?= View::e($ex['category_name']) ?></td>
                        <td class="small fw-medium"><?= View::e($ex['payee_name']) ?></td>
                        <td><span class="stitch-pill stitch-pill-primary text-uppercase"><?= View::e($ex['payment_mode']) ?></span></td>
                        <td class="fw-bold text-danger text-end tabular-nums"><?= View::formatInr($ex['total_amount']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (Auth::can('accounting.manage')): ?>
<div class="modal fade" id="recordExpenseModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/expenses') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Record Expense Voucher</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Category *</label><select name="expense_category_id" class="form-select form-select-sm" required><?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"><?= View::e($cat['name']) ?></option><?php endforeach; ?></select></div>
        <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">Date *</label><input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">Payment Mode</label><select name="payment_mode" class="form-select form-select-sm"><option value="cash">Cash</option><option value="bank">Bank</option><option value="upi">UPI</option><option value="cheque">Cheque</option></select></div>
        </div>
        <div class="mb-2"><label class="form-label small fw-semibold">Payee / Vendor *</label><input type="text" name="payee_name" class="form-control form-control-sm" required></div>
        <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">Amount ₹ *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">GST ₹</label><input type="number" step="0.01" min="0" name="tax_amount" class="form-control form-control-sm" value="0.00"></div>
        </div>
        <div class="mb-0"><label class="form-label small fw-semibold">Notes</label><input type="text" name="notes" class="form-control form-control-sm"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Post Expense Voucher</button></div>
</form></div></div>
<?php endif; ?>
