<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$running = (float) $supplier['opening_balance'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= View::e($supplier['name']) ?> &mdash; Supplier Ledger</h2>
        <div class="small text-muted">
            GSTIN: <?= View::e($supplier['gstin'] ?? 'Unregistered') ?> &bull;
            State: <?= View::e($supplier['state_name']) ?> (<?= View::e($supplier['state_code']) ?>) &bull;
            Current Payable: <strong class="text-danger"><?= View::formatInr($outstanding) ?></strong>
        </div>
    </div>
    <a href="<?= View::url('/suppliers') ?>" class="btn btn-outline-secondary btn-sm">Back to Suppliers</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="erp-card">
            <div class="erp-card-header"><span>Statement of Account</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Date</th><th>Document</th><th>Type</th><th>Ref</th><th>Debit (Paid/DN)</th><th>Credit (Bill)</th><th>Balance</th></tr>
                    </thead>
                    <tbody>
                        <tr class="table-light">
                            <td colspan="6" class="fw-medium">Opening Balance</td>
                            <td class="fw-bold"><?= View::formatInr($running) ?></td>
                        </tr>
                        <?php foreach ($entries as $e): ?>
                            <?php $running = $running + (float) $e['credit'] - (float) $e['debit']; ?>
                            <tr>
                                <td class="small text-nowrap"><?= View::formatDate($e['txn_date']) ?></td>
                                <td class="small font-monospace"><?= View::e($e['doc_number']) ?></td>
                                <td><span class="badge text-bg-light border text-uppercase"><?= View::e($e['entry_type']) ?></span></td>
                                <td class="small text-muted"><?= View::e($e['ref_no']) ?></td>
                                <td class="small text-success"><?= (float) $e['debit'] > 0 ? View::formatInr($e['debit']) : '-' ?></td>
                                <td class="small text-danger"><?= (float) $e['credit'] > 0 ? View::formatInr($e['credit']) : '-' ?></td>
                                <td class="fw-bold"><?= View::formatInr($running) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (Auth::can('purchases.manage')): ?>
    <div class="col-lg-4">
        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Record Supplier Payment</h3>
            <form method="POST" action="<?= View::url('/suppliers/' . (int) $supplier['id'] . '/payments') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2"><label class="form-label small">Payment Date *</label><input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                <div class="mb-2">
                    <label class="form-label small">Payment Mode *</label>
                    <select name="payment_mode" class="form-select form-select-sm">
                        <option value="cash">Cash</option>
                        <option value="bank">Bank Transfer</option>
                        <option value="upi">UPI</option>
                        <option value="neft">NEFT / RTGS</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small">Amount ₹ *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small">Reference / UTR / Cheque No.</label><input type="text" name="reference_no" class="form-control form-control-sm"></div>
                <div class="mb-3"><label class="form-label small">Notes</label><input type="text" name="notes" class="form-control form-control-sm"></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Post Payment Voucher</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
