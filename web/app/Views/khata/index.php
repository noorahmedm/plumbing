<?php
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Customer Khata &amp; Credit Management</h2>
        <p class="text-muted small mb-0">Live balances computed strictly from posted sales, receipts, returns, and adjustments.</p>
    </div>
    <a href="<?= View::url('/khata/overdue') ?>" class="btn btn-outline-danger btn-sm">
        <i class="bi bi-alarm me-1"></i> Overdue Aging (<span class="tabular-nums"><?= (int) $overdueCount ?></span>)
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Total Receivables (Udhaar)</span>
                <span class="kpi-icon stitch-icon-danger"><i class="bi bi-person-exclamation"></i></span>
            </div>
            <div class="h4 fw-bold text-danger mb-0 tabular-nums"><?= View::formatInr($totalReceivable) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Customer Advances</span>
                <span class="kpi-icon stitch-icon-success"><i class="bi bi-wallet2"></i></span>
            </div>
            <div class="h4 fw-bold text-success mb-0 tabular-nums"><?= View::formatInr($totalAdvance) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Overdue Invoices</span>
                <span class="kpi-icon stitch-icon-warning"><i class="bi bi-alarm"></i></span>
            </div>
            <div class="h4 fw-bold mb-0 tabular-nums" style="color:#855300;"><?= (int) $overdueCount ?></div>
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

<div class="erp-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th class="text-end">Credit Limit</th>
                    <th class="text-end">Total Billed</th>
                    <th class="text-end">Total Collected</th>
                    <th class="text-end">Net Balance</th>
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
                    <td class="small font-monospace text-muted"><?= View::e($c['phone'] ?? '-') ?></td>
                    <td class="small text-end tabular-nums"><?= (float) $c['credit_limit'] > 0 ? View::formatInr($c['credit_limit']) : 'None' ?></td>
                    <td class="small text-end tabular-nums"><?= View::formatInr($c['total_sales']) ?></td>
                    <td class="small text-success text-end tabular-nums"><?= View::formatInr($collected) ?></td>
                    <td class="text-end tabular-nums">
                        <?php if ($bal > 0): ?>
                            <span class="stitch-pill stitch-pill-danger"><?= View::formatInr($bal) ?> Dr</span>
                        <?php elseif ($bal < 0): ?>
                            <span class="stitch-pill stitch-pill-success"><?= View::formatInr(abs($bal)) ?> Cr (Adv)</span>
                        <?php else: ?>
                            <span class="text-muted small">Settled</span>
                        <?php endif; ?>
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
