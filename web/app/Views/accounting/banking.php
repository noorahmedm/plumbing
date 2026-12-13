<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Cash &amp; Bank Management</h2>
        <p class="text-muted small mb-0">Live cash drawer, bank accounts, contra transfers, charges, and reconciliation.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($cashAccounts as $ca): ?>
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="text-muted small"><i class="bi bi-cash me-1"></i><?= View::e($ca['name']) ?></div>
                <div class="h4 fw-bold text-success mt-1 mb-0"><?= View::formatInr($ca['current_balance']) ?></div>
                <div class="small text-muted mt-1">Today In: <?= View::formatInr($dailyCash['today_in']) ?> | Out: <?= View::formatInr($dailyCash['today_out']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php foreach ($bankAccounts as $ba): ?>
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="text-muted small"><i class="bi bi-bank me-1"></i><?= View::e($ba['bank_name']) ?> (<?= View::e(substr($ba['account_number'], -4)) ?>)</div>
                <div class="h4 fw-bold text-primary mt-1 mb-0"><?= View::formatInr($ba['current_balance']) ?></div>
                <div class="small text-muted mt-1"><?= View::e($ba['account_name']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="erp-card">
            <div class="erp-card-header"><span>Bank Transactions &amp; Reconciliation</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Type</th><th>Description</th><th>Amount</th><th>Reconciled</th><th></th></tr></thead>
                    <tbody>
                    <?php if (empty($bankTransactions)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No bank transactions recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($bankTransactions as $bt): ?>
                            <tr>
                                <td class="small"><?= View::formatDate($bt['txn_date']) ?></td>
                                <td><span class="badge text-bg-light border text-uppercase"><?= View::e($bt['txn_type']) ?></span></td>
                                <td class="small"><?= View::e($bt['description'] ?? '-') ?></td>
                                <td class="fw-bold"><?= View::formatInr($bt['amount']) ?></td>
                                <td><?= (int) $bt['is_reconciled'] === 1 ? '<span class="badge text-bg-success">Reconciled</span>' : '<span class="badge text-bg-warning">Pending</span>' ?></td>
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
    </div>

    <?php if (Auth::can('accounting.manage')): ?>
    <div class="col-lg-4">
        <div class="erp-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Contra Transfer (Cash &harr; Bank)</h3>
            <form method="POST" action="<?= View::url('/banking/contra') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small">Transfer Type</label>
                    <select name="contra_type" class="form-select form-select-sm">
                        <option value="deposit">Cash Deposit to Bank</option>
                        <option value="withdrawal">Cash Withdrawal from Bank</option>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Date</label><input type="date" name="txn_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small">Amount ₹ *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
                </div>
                <div class="mb-3"><label class="form-label small">Description</label><input type="text" name="description" class="form-control form-control-sm" placeholder="Daily cash bank deposit"></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Post Contra Voucher</button>
            </form>
        </div>

        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Record Bank Charges</h3>
            <form method="POST" action="<?= View::url('/banking/charges') ?>">
                <?= Csrf::field() ?>
                <input type="hidden" name="bank_account_id" value="<?= (int) ($bankAccounts[0]['id'] ?? 1) ?>">
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Date</label><input type="date" name="txn_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small">Charges ₹ *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
                </div>
                <div class="mb-3"><label class="form-label small">Description *</label><input type="text" name="description" class="form-control form-control-sm" placeholder="NEFT / SMS / AMC fee" required></div>
                <button type="submit" class="btn btn-outline-danger btn-sm w-100">Post Bank Charge</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
