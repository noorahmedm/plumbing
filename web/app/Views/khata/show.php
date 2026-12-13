<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$c = $statement['customer'];
$outstanding = $statement['outstanding_balance'];
$entries = $statement['entries'];
$openInvoices = $statement['open_invoices'];
$receipts = $statement['receipts'];
$waUrl = $statement['whatsapp_reminder_url'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= View::e($c['name']) ?> &mdash; Customer Khata</h2>
        <div class="small text-muted">
            Phone: <?= View::e($c['phone'] ?? '-') ?> &bull;
            Credit Limit: <?= (float) $c['credit_limit'] > 0 ? View::formatInr($c['credit_limit']) : 'No Limit' ?> &bull;
            Net Balance: <strong class="<?= (float) $outstanding > 0 ? 'text-danger' : 'text-success' ?>"><?= View::formatInr($outstanding) ?></strong>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= View::url('/documents/customer/' . (int) $c['id'] . '/pdf') ?>" target="_blank" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-file-pdf me-1"></i> Statement PDF
        </a>
        <?php if ($waUrl): ?>
            <a href="<?= View::e($waUrl) ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm">
                <i class="bi bi-whatsapp me-1"></i> WhatsApp Reminder
            </a>
        <?php endif; ?>
        <a href="<?= View::url('/khata') ?>" class="btn btn-outline-secondary btn-sm">Back to Khata</a>
    </div>
</div>

<div class="row g-4">
    <!-- Left: Chronological Statement & Open Invoices -->
    <div class="col-lg-8">
        <div class="erp-card mb-4">
            <div class="erp-card-header"><span>Chronological Khata Statement</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Date</th><th>Ref / Doc</th><th>Particulars</th><th>Debit (+)</th><th>Credit (-)</th><th>Balance</th></tr>
                    </thead>
                    <tbody>
                        <tr class="table-light">
                            <td colspan="5" class="fw-medium">Opening Balance</td>
                            <td class="fw-bold"><?= View::formatInr($c['opening_balance']) ?></td>
                        </tr>
                        <?php foreach ($entries as $e): ?>
                            <tr>
                                <td class="small text-nowrap"><?= View::formatDate($e['txn_date']) ?></td>
                                <td class="small font-monospace"><?= View::e($e['doc_number']) ?></td>
                                <td class="small"><?= View::e($e['ref_note']) ?></td>
                                <td class="small text-danger"><?= (float) $e['debit'] > 0 ? View::formatInr($e['debit']) : '-' ?></td>
                                <td class="small text-success"><?= (float) $e['credit'] > 0 ? View::formatInr($e['credit']) : '-' ?></td>
                                <td class="fw-bold"><?= View::formatInr($e['running_balance']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="erp-card mb-4">
            <div class="erp-card-header"><span>Unpaid / Partial Invoices</span></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Invoice</th><th>Date</th><th>Due Date</th><th>Total</th><th>Paid</th><th>Balance Due</th></tr></thead>
                    <tbody>
                    <?php if (empty($openInvoices)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">All invoices settled.</td></tr>
                    <?php else: ?>
                        <?php foreach ($openInvoices as $inv): ?>
                            <tr>
                                <td class="font-monospace small"><a href="<?= View::url('/sales/' . (int) $inv['id']) ?>"><?= View::e($inv['invoice_number']) ?></a></td>
                                <td class="small"><?= View::formatDate($inv['invoice_date']) ?></td>
                                <td class="small"><?= View::formatDate($inv['due_date']) ?></td>
                                <td class="small"><?= View::formatInr($inv['grand_total']) ?></td>
                                <td class="small text-success"><?= View::formatInr($inv['paid_amount']) ?></td>
                                <td class="fw-bold text-danger"><?= View::formatInr($inv['balance_due']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="erp-card">
            <div class="erp-card-header"><span>Payment Receipts History</span></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Receipt No.</th><th>Date</th><th>Mode</th><th>Amount</th><th>Allocated / Adv</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($receipts as $r): ?>
                        <tr>
                            <td class="font-monospace small"><?= View::e($r['receipt_number']) ?></td>
                            <td class="small"><?= View::formatDate($r['receipt_date']) ?></td>
                            <td class="small text-uppercase"><?= View::e($r['payment_mode']) ?></td>
                            <td class="fw-bold text-success"><?= View::formatInr($r['amount']) ?></td>
                            <td class="small"><?= View::formatInr($r['allocated_amount']) ?> / <?= View::formatInr($r['unallocated_advance']) ?></td>
                            <td><span class="badge text-bg-<?= $r['status'] === 'posted' ? 'success' : 'secondary' ?>"><?= View::e($r['status']) ?></span></td>
                            <td class="text-end">
                                <?php if ($r['status'] === 'posted' && Auth::can('sales.reverse')): ?>
                                    <form method="POST" action="<?= View::url('/khata/receipts/' . (int) $r['id'] . '/reverse') ?>" onsubmit="return confirm('Reverse this payment receipt?');">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="customer_id" value="<?= (int) $c['id'] ?>">
                                        <button type="submit" class="btn btn-xs btn-outline-danger btn-sm py-0">Reverse</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right: Collect Payment, Adjustments, Credit Policy -->
    <div class="col-lg-4">
        <?php if (Auth::can('sales.create')): ?>
        <div class="erp-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-cash-coin me-2 text-success"></i>Collect Payment Receipt</h3>
            <form method="POST" action="<?= View::url('/khata/customers/' . (int) $c['id'] . '/receipts') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2"><label class="form-label small">Receipt Date *</label><input type="date" name="receipt_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                <div class="mb-2">
                    <label class="form-label small">Allocate To Invoice</label>
                    <select name="sale_id" class="form-select form-select-sm">
                        <option value="">Auto FIFO (Oldest Open Invoices First)</option>
                        <?php foreach ($openInvoices as $inv): ?>
                            <option value="<?= (int) $inv['id'] ?>"><?= View::e($inv['invoice_number'] . ' (Due: ₹' . $inv['balance_due'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Mode *</label>
                        <select name="payment_mode" class="form-select form-select-sm">
                            <option value="cash">Cash</option>
                            <option value="upi">UPI</option>
                            <option value="bank">Bank</option>
                            <option value="neft">NEFT</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label small">Amount ₹ *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
                </div>
                <div class="mb-2"><label class="form-label small">Reference / UTR</label><input type="text" name="reference_no" class="form-control form-control-sm"></div>
                <div class="mb-3"><label class="form-label small">Notes</label><input type="text" name="notes" class="form-control form-control-sm"></div>
                <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">Post Payment Receipt</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if (Auth::can('sales.reverse')): ?>
        <div class="erp-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Debit / Credit Adjustment</h3>
            <form method="POST" action="<?= View::url('/khata/customers/' . (int) $c['id'] . '/adjustments') ?>">
                <?= Csrf::field() ?>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Date</label><input type="date" name="adjustment_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="col-6">
                        <label class="form-label small">Type</label>
                        <select name="adjustment_type" class="form-select form-select-sm">
                            <option value="credit">Credit (- Due)</option>
                            <option value="debit">Debit (+ Due)</option>
                        </select>
                    </div>
                </div>
                <div class="mb-2"><label class="form-label small">Amount ₹ *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
                <div class="mb-3"><label class="form-label small">Reason *</label><input type="text" name="reason" class="form-control form-control-sm" placeholder="Settlement / freight / rebate" required></div>
                <button type="submit" class="btn btn-outline-primary btn-sm w-100">Post Adjustment</button>
            </form>
        </div>

        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Credit Limit Policy</h3>
            <form method="POST" action="<?= View::url('/khata/customers/' . (int) $c['id'] . '/credit-limit') ?>">
                <?= Csrf::field() ?>
                <div class="row g-2 mb-3">
                    <div class="col-7"><label class="form-label small">Credit Limit ₹</label><input type="number" step="0.01" min="0" name="credit_limit" class="form-control form-control-sm" value="<?= View::e($c['credit_limit']) ?>"></div>
                    <div class="col-5"><label class="form-label small">Credit Days</label><input type="number" min="0" name="credit_days" class="form-control form-control-sm" value="<?= (int) $c['credit_days'] ?>"></div>
                </div>
                <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Update Credit Policy</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
