<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Expense Management</h2>
        <p class="text-muted small mb-0">Business overheads posted directly to double-entry expense ledgers.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="erp-card">
            <div class="erp-card-header"><span>Expense Register</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Expense No.</th><th>Category</th><th>Payee</th><th>Mode</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php if (empty($expenses)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No expenses recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($expenses as $ex): ?>
                            <tr>
                                <td class="small"><?= View::formatDate($ex['expense_date']) ?></td>
                                <td class="font-monospace small fw-semibold"><?= View::e($ex['expense_number']) ?></td>
                                <td class="small"><?= View::e($ex['category_name']) ?></td>
                                <td class="small"><?= View::e($ex['payee_name']) ?></td>
                                <td class="small text-uppercase"><?= View::e($ex['payment_mode']) ?></td>
                                <td class="fw-bold text-danger"><?= View::formatInr($ex['total_amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (Auth::can('accounting.manage')): ?>
    <div class="col-lg-4">
        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Record Expense</h3>
            <form method="POST" action="<?= View::url('/expenses') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small">Category *</label>
                    <select name="expense_category_id" class="form-select form-select-sm" required>
                        <?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"><?= View::e($cat['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Date *</label><input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="col-6">
                        <label class="form-label small">Payment Mode</label>
                        <select name="payment_mode" class="form-select form-select-sm">
                            <option value="cash">Cash</option><option value="bank">Bank</option><option value="upi">UPI</option><option value="cheque">Cheque</option>
                        </select>
                    </div>
                </div>
                <div class="mb-2"><label class="form-label small">Payee / Vendor *</label><input type="text" name="payee_name" class="form-control form-control-sm" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Amount ₹ *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small">GST ₹</label><input type="number" step="0.01" min="0" name="tax_amount" class="form-control form-control-sm" value="0.00"></div>
                </div>
                <div class="mb-3"><label class="form-label small">Notes</label><input type="text" name="notes" class="form-control form-control-sm"></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Post Expense Voucher</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
