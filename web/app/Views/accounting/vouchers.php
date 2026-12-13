<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Daybook &amp; Accounting Vouchers</h2>
        <p class="text-muted small mb-0">Immutable double-entry vouchers (Total Debit = Total Credit enforced).</p>
    </div>
    <?php if (Auth::can('accounting.manage')): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#manualVoucherModal">
            <i class="bi bi-plus-lg me-1"></i> Post Journal / Contra Voucher
        </button>
    <?php endif; ?>
</div>

<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/accounting/vouchers') ?>" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small text-muted mb-1">From Date</label><input type="date" name="from" value="<?= View::e($fromDate) ?>" class="form-control form-control-sm"></div>
        <div class="col-md-4"><label class="form-label small text-muted mb-1">To Date</label><input type="date" name="to" value="<?= View::e($toDate) ?>" class="form-control form-control-sm"></div>
        <div class="col-md-4"><button type="submit" class="btn btn-primary btn-sm">Filter Daybook</button></div>
    </form>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Voucher No.</th><th>Type</th><th>Narration</th><th>Total Debit</th><th>Total Credit</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($vouchers)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No vouchers posted in this range.</td></tr>
            <?php else: ?>
                <?php foreach ($vouchers as $v): ?>
                    <tr>
                        <td class="small text-nowrap"><?= View::formatDate($v['voucher_date']) ?></td>
                        <td class="font-monospace small fw-semibold"><?= View::e($v['voucher_number']) ?></td>
                        <td><span class="badge text-bg-light border text-uppercase"><?= View::e($v['voucher_type']) ?></span></td>
                        <td class="small"><?= View::e($v['narration']) ?></td>
                        <td class="small fw-semibold"><?= View::formatInr($v['total_debit']) ?></td>
                        <td class="small fw-semibold"><?= View::formatInr($v['total_credit']) ?></td>
                        <td><span class="badge text-bg-<?= $v['status'] === 'posted' ? 'success' : 'secondary' ?>"><?= View::e($v['status']) ?></span></td>
                        <td class="text-end">
                            <?php if ($v['status'] === 'posted' && Auth::can('accounting.manage')): ?>
                                <form method="POST" action="<?= View::url('/accounting/vouchers/' . (int) $v['id'] . '/reverse') ?>" onsubmit="return confirm('Post mirror reversal voucher?');">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0">Reverse</button>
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
<div class="modal fade" id="manualVoucherModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= View::url('/accounting/vouchers') ?>" class="modal-content">
            <?= Csrf::field() ?>
            <div class="modal-header"><h5 class="modal-title">Post Manual Journal / Contra Voucher</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small">Voucher Type</label>
                        <select name="voucher_type" class="form-select form-select-sm">
                            <option value="journal">Journal Voucher</option>
                            <option value="contra">Contra Voucher</option>
                            <option value="receipt">Receipt Voucher</option>
                            <option value="payment">Payment Voucher</option>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small">Date</label><input type="date" name="voucher_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small">Narration *</label><input type="text" name="narration" class="form-control form-control-sm" required></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Debit Account</label>
                        <select name="lines[0][account_id]" class="form-select form-select-sm" required>
                            <?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>"><?= View::e($a['code'] . ' - ' . $a['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-3"><label class="form-label small">Debit ₹</label><input type="number" step="0.01" min="0.01" name="lines[0][debit]" class="form-control form-control-sm" required><input type="hidden" name="lines[0][credit]" value="0.00"></div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small">Credit Account</label>
                        <select name="lines[1][account_id]" class="form-select form-select-sm" required>
                            <?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>"><?= View::e($a['code'] . ' - ' . $a['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-3"><label class="form-label small">Credit ₹</label><input type="number" step="0.01" min="0.01" name="lines[1][credit]" class="form-control form-control-sm" required><input type="hidden" name="lines[1][debit]" value="0.00"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Post Voucher</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
