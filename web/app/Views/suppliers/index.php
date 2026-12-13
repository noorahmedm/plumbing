<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$canManage = Auth::can('purchases.manage');
$totalPur = 0.0;
$totalPayable = 0.0;
foreach ($suppliers as $sp) {
    $totalPur += (float) ($sp['total_purchases'] ?? 0);
    $totalPayable += (float) ($sp['outstanding_balance'] ?? 0);
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Suppliers &amp; Payables</h2>
        <p class="text-muted small mb-0">Manage vendors, GSTIN/state codes, and supplier outstanding balances.</p>
    </div>
    <?php if ($canManage): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
            <i class="bi bi-plus-lg me-1"></i> Add Supplier
        </button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Active Suppliers</div><div class="h4 fw-bold mt-1 mb-0 tabular-nums"><?= count($suppliers) ?></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Total Purchases</div><div class="h4 fw-bold text-primary mt-1 mb-0 tabular-nums"><?= View::formatInr($totalPur) ?></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="text-muted small fw-medium">Outstanding Payables</div><div class="h4 fw-bold text-danger mt-1 mb-0 tabular-nums"><?= View::formatInr($totalPayable) ?></div></div></div>
</div>

<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/suppliers') ?>" class="row g-2">
        <div class="col-md-10">
            <input type="text" name="q" class="form-control form-control-sm" value="<?= View::e($search) ?>" placeholder="Search by supplier name, company, GSTIN, or phone">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">Search</button>
            <a href="<?= View::url('/suppliers') ?>" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Supplier</th>
                    <th>GSTIN / State</th>
                    <th>Contact</th>
                    <th class="text-end">Total Purchases</th>
                    <th class="text-end">Outstanding Payable</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($suppliers as $s): ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= View::e($s['name']) ?></div>
                        <div class="small text-muted"><?= View::e($s['company_name'] ?? '') ?></div>
                    </td>
                    <td class="small">
                        <div class="font-monospace"><?= View::e($s['gstin'] ?? 'Unregistered') ?></div>
                        <div class="text-muted"><?= View::e($s['state_name'] . ' (' . $s['state_code'] . ')') ?></div>
                    </td>
                    <td class="small">
                        <div class="font-monospace"><?= View::e($s['phone'] ?? '-') ?></div>
                        <div class="text-muted"><?= View::e($s['city'] ?? '') ?></div>
                    </td>
                    <td class="small text-end tabular-nums"><?= View::formatInr($s['total_purchases']) ?></td>
                    <td class="text-end tabular-nums">
                        <?php if ((float) $s['outstanding_balance'] > 0): ?>
                            <span class="stitch-pill stitch-pill-warning"><?= View::formatInr($s['outstanding_balance']) ?></span>
                        <?php else: ?>
                            <span class="stitch-pill stitch-pill-success"><?= View::formatInr($s['outstanding_balance']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if ($canManage && (float) $s['outstanding_balance'] > 0): ?>
                            <button type="button" class="btn btn-sm btn-outline-success js-open-supplier-pay"
                                    data-id="<?= (int) $s['id'] ?>"
                                    data-name="<?= View::e($s['name']) ?>"
                                    data-due="<?= number_format((float) $s['outstanding_balance'], 2, '.', '') ?>">
                                Pay
                            </button>
                        <?php endif; ?>
                        <a href="<?= View::url('/suppliers/' . (int) $s['id'] . '/ledger') ?>" class="btn btn-sm btn-outline-primary">Statement</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="addSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= View::url('/suppliers') ?>" class="modal-content needs-validation" novalidate>
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Add Plumbing Supplier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small fw-semibold">Supplier Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Company Name</label><input type="text" name="company_name" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">GSTIN</label><input type="text" name="gstin" maxlength="15" class="form-control form-control-sm text-uppercase font-monospace"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">PAN</label><input type="text" name="pan" maxlength="10" class="form-control form-control-sm text-uppercase font-monospace"></div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">State *</label>
                        <select name="state_code" class="form-select form-select-sm" required>
                            <?php foreach ($states as $code => $st): ?>
                                <option value="<?= View::e($code) ?>" <?= (string) $code === '27' ? 'selected' : '' ?>><?= View::e($code . ' - ' . $st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Opening Balance ₹</label><input type="number" step="0.01" name="opening_balance" class="form-control form-control-sm" value="0.00"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Address</label><input type="text" name="billing_address" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">City</label><input type="text" name="city" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Credit Days</label><input type="number" name="credit_days" class="form-control form-control-sm" value="30"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Save Supplier</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="paySupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="" id="paySupplierForm" class="modal-content">
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold"><i class="bi bi-cash-stack me-2 text-primary"></i>Pay Supplier — <span id="psSupName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Payment Date *</label><input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Mode *</label><select name="payment_mode" class="form-select form-select-sm"><option value="cash">Cash</option><option value="bank">Bank</option><option value="upi">UPI</option><option value="neft">NEFT / RTGS</option><option value="cheque">Cheque</option></select></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Amount ₹ *</label><input type="number" step="0.01" min="0.01" name="amount" id="psAmountInp" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Reference / UTR</label><input type="text" name="reference_no" class="form-control form-control-sm"></div>
                </div>
                <div class="mb-0"><label class="form-label small fw-semibold">Notes</label><input type="text" name="notes" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Post Payment Voucher</button>
            </div>
        </form>
    </div>
</div>
<script>
document.querySelectorAll('.js-open-supplier-pay').forEach(btn => {
    btn.addEventListener('click', () => {
        const base = <?= json_encode(rtrim(View::url('/'), '/')) ?>;
        document.getElementById('paySupplierForm').action = base + '/suppliers/' + btn.dataset.id + '/payments';
        document.getElementById('psSupName').textContent = btn.dataset.name;
        document.getElementById('psAmountInp').value = btn.dataset.due;
        new bootstrap.Modal(document.getElementById('paySupplierModal')).show();
    });
});
</script>
<?php endif; ?>
