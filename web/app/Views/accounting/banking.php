<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Cash &amp; Bank Management</h2>
        <p class="text-muted small mb-0">Live cash drawer, bank accounts, contra transfers, charges, and reconciliation.</p>
    </div>
    <?php if (Auth::can('accounting.manage')): ?>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#contraModal"><i class="bi bi-arrow-left-right me-1"></i> Contra Transfer</button>
            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#bankChargeModal"><i class="bi bi-receipt me-1"></i> Bank Charge</button>
        </div>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($cashAccounts as $ca): ?>
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium"><?= View::e($ca['name']) ?></span>
                    <span class="kpi-icon stitch-icon-success"><i class="bi bi-cash"></i></span>
                </div>
                <div class="h4 fw-bold text-success mb-1 tabular-nums"><?= View::formatInr($ca['current_balance']) ?></div>
                <div class="small text-muted tabular-nums">Today In: <?= View::formatInr($dailyCash['today_in']) ?> | Out: <?= View::formatInr($dailyCash['today_out']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php foreach ($bankAccounts as $ba): ?>
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium"><?= View::e($ba['bank_name']) ?> (<?= View::e(substr($ba['account_number'], -4)) ?>)</span>
                    <span class="kpi-icon stitch-icon-primary"><i class="bi bi-bank"></i></span>
                </div>
                <div class="h4 fw-bold text-primary mb-1 tabular-nums"><?= View::formatInr($ba['current_balance']) ?></div>
                <div class="small text-muted"><?= View::e($ba['account_name']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="erp-card overflow-hidden">
    <div class="erp-card-header"><span>Bank Transactions &amp; Reconciliation</span></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-dt-filter-col="4" data-dt-filter-label="Status">
            <thead class="table-light"><tr><th>Date</th><th>Type</th><th>Description</th><th class="text-end">Amount</th><th>Reconciled</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php if (empty($bankTransactions)): ?>
                <tr><td colspan="6" class="text-center text-muted py-5">No bank transactions recorded yet.</td></tr>
            <?php else: ?>
                <?php foreach ($bankTransactions as $bt): ?>
                    <tr>
                        <td class="small tabular-nums"><?= View::formatDate($bt['txn_date']) ?></td>
                        <td><span class="stitch-pill stitch-pill-primary text-uppercase"><?= View::e($bt['txn_type']) ?></span></td>
                        <td class="small"><?= View::e($bt['description'] ?? '-') ?></td>
                        <td class="fw-bold text-end tabular-nums"><?= View::formatInr($bt['amount']) ?></td>
                        <td><?= (int) $bt['is_reconciled'] === 1 ? '<span class="stitch-pill stitch-pill-success">Reconciled</span>' : '<span class="stitch-pill stitch-pill-warning">Pending</span>' ?></td>
                        <td class="text-end">
                            <?php if (Auth::can('accounting.manage')): ?>
                                <form method="POST" action="<?= View::url('/banking/transactions/' . (int) $bt['id'] . '/reconcile') ?>">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0">Toggle</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (Auth::can('accounting.manage')): ?>
<div class="modal fade" id="contraModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/banking/contra') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Contra Transfer (Cash &harr; Bank)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Transfer Type</label><select name="contra_type" class="form-select form-select-sm"><option value="deposit">Cash Deposit to Bank</option><option value="withdrawal">Cash Withdrawal from Bank</option></select></div>
        <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">Date</label><input type="date" name="txn_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">Amount ₹ *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
        </div>
        <div class="mb-0"><label class="form-label small fw-semibold">Description</label><input type="text" name="description" class="form-control form-control-sm" placeholder="Daily cash bank deposit"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Post Contra Voucher</button></div>
</form></div></div>

<div class="modal fade" id="bankChargeModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/banking/charges') ?>" class="modal-content"><?= Csrf::field() ?>
    <input type="hidden" name="bank_account_id" value="<?= (int) ($bankAccounts[0]['id'] ?? 1) ?>">
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Record Bank Charges</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">Date</label><input type="date" name="txn_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">Charges ₹ *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
        </div>
        <div class="mb-0"><label class="form-label small fw-semibold">Description *</label><input type="text" name="description" class="form-control form-control-sm" placeholder="NEFT / SMS / AMC fee" required></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger btn-sm">Post Bank Charge</button></div>
</form></div></div>
<?php endif; ?>
