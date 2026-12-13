<?php
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Customer Khata &amp; Credit Management</h2>
        <p class="text-muted small mb-0">Live balances computed strictly from posted sales, receipts, returns, and adjustments.</p>
    </div>
    <a href="<?= View::url('/khata/overdue') ?>" class="btn btn-outline-danger btn-sm">
        <i class="bi bi-alarm me-1"></i> Overdue Aging (<?= (int) $overdueCount ?>)
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="text-muted small">Total Receivables (Udhaar)</div>
            <div class="h4 fw-bold text-danger mt-1 mb-0"><?= View::formatInr($totalReceivable) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="text-muted small">Customer Advances</div>
            <div class="h4 fw-bold text-success mt-1 mb-0"><?= View::formatInr($totalAdvance) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="text-muted small">Overdue Invoices</div>
            <div class="h4 fw-bold text-warning mt-1 mb-0"><?= (int) $overdueCount ?></div>
        </div>
    </div>
</div>

<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/khata') ?>" class="row g-2">
        <div class="col-md-10"><input type="text" name="q" class="form-control form-control-sm" value="<?= View::e($search) ?>" placeholder="Search customer name or phone..."></div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">Search</button>
            <a href="<?= View::url('/khata') ?>" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Credit Limit</th>
                    <th>Total Billed</th>
                    <th>Total Collected</th>
                    <th>Net Balance</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <?php
                    $bal = (float) $c['outstanding_balance'];
                    $collected = (float) $c['total_invoice_payments'] + (float) $c['total_khata_receipts'];
                ?>
                <tr>
                    <td class="fw-semibold"><?= View::e($c['name']) ?></td>
                    <td class="small text-muted"><?= View::e($c['phone'] ?? '-') ?></td>
                    <td class="small"><?= (float) $c['credit_limit'] > 0 ? View::formatInr($c['credit_limit']) : 'None' ?></td>
                    <td class="small"><?= View::formatInr($c['total_sales']) ?></td>
                    <td class="small text-success"><?= View::formatInr($collected) ?></td>
                    <td class="fw-bold <?= $bal > 0 ? 'text-danger' : ($bal < 0 ? 'text-success' : 'text-muted') ?>">
                        <?= View::formatInr(abs($bal)) ?> <?= $bal > 0 ? 'Dr' : ($bal < 0 ? 'Cr (Adv)' : '') ?>
                    </td>
                    <td class="text-end">
                        <a href="<?= View::url('/khata/customers/' . (int) $c['id']) ?>" class="btn btn-sm btn-primary">Open Khata</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
