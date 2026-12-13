<?php
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Financial Statements</h2>
        <p class="text-muted small mb-0">Live Trial Balance, Profit &amp; Loss, Balance Sheet, and Cash Flow from posted journal entries.</p>
    </div>
    <form method="GET" action="<?= View::url('/accounting/statements') ?>" class="d-flex gap-2 align-items-center">
        <input type="date" name="from" value="<?= View::e($fromDate) ?>" class="form-control form-control-sm">
        <span class="small text-muted">to</span>
        <input type="date" name="to" value="<?= View::e($toDate) ?>" class="form-control form-control-sm">
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
    </form>
</div>

<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabTB" type="button">Trial Balance</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPnL" type="button">Profit &amp; Loss</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBS" type="button">Balance Sheet</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCF" type="button">Cash Flow</button></li>
</ul>

<div class="tab-content">
    <!-- Trial Balance -->
    <div class="tab-pane fade show active" id="tabTB">
        <div class="erp-card">
            <div class="erp-card-header">
                <span>Trial Balance (As of <?= View::formatDate($trialBalance['as_of']) ?>)</span>
                <span class="badge text-bg-<?= $trialBalance['is_balanced'] ? 'success' : 'danger' ?>">
                    <?= $trialBalance['is_balanced'] ? 'Balanced (Dr = Cr)' : 'Unbalanced' ?>
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Code</th><th>Account</th><th>Nature</th><th class="text-end">Debit</th><th class="text-end">Credit</th></tr></thead>
                    <tbody>
                    <?php foreach ($trialBalance['lines'] as $l): ?>
                        <tr>
                            <td class="font-monospace small"><?= View::e($l['code']) ?></td>
                            <td class="fw-medium"><?= View::e($l['name']) ?></td>
                            <td class="small text-uppercase text-muted"><?= View::e($l['nature']) ?></td>
                            <td class="text-end"><?= (float) $l['debit'] > 0 ? View::formatInr($l['debit']) : '-' ?></td>
                            <td class="text-end"><?= (float) $l['credit'] > 0 ? View::formatInr($l['credit']) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3">TOTAL</td>
                            <td class="text-end"><?= View::formatInr($trialBalance['total_debit']) ?></td>
                            <td class="text-end"><?= View::formatInr($trialBalance['total_credit']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Profit & Loss -->
    <div class="tab-pane fade" id="tabPnL">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="erp-card p-4 h-100">
                    <h3 class="h6 fw-bold mb-3">Trading &amp; Revenue</h3>
                    <?php foreach ($pnl['income_lines'] as $il): ?>
                        <div class="d-flex justify-content-between small mb-1"><span><?= View::e($il['name']) ?></span><span><?= View::formatInr($il['amount']) ?></span></div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between small border-top pt-2 mt-2"><span>Total Income</span><strong><?= View::formatInr($pnl['total_income']) ?></strong></div>
                    <div class="d-flex justify-content-between small text-danger mt-1"><span>Less: Cost of Goods Sold (COGS)</span><span><?= View::formatInr($pnl['cogs']) ?></span></div>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2 text-primary"><span>Gross Profit</span><span><?= View::formatInr($pnl['gross_profit']) ?></span></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="erp-card p-4 h-100">
                    <h3 class="h6 fw-bold mb-3">Operating Expenses &amp; Net Profit</h3>
                    <?php foreach ($pnl['expense_lines'] as $el): ?>
                        <div class="d-flex justify-content-between small mb-1"><span><?= View::e($el['name']) ?></span><span><?= View::formatInr($el['amount']) ?></span></div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between small border-top pt-2 mt-2"><span>Total Operating Expenses</span><strong><?= View::formatInr($pnl['total_operating_expenses']) ?></strong></div>
                    <div class="d-flex justify-content-between h5 fw-bold border-top pt-2 mt-3 <?= (float) $pnl['net_profit'] >= 0 ? 'text-success' : 'text-danger' ?>">
                        <span>Net Profit</span>
                        <span><?= View::formatInr($pnl['net_profit']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Balance Sheet -->
    <div class="tab-pane fade" id="tabBS">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="erp-card p-4 h-100">
                    <h3 class="h6 fw-bold mb-3">Assets</h3>
                    <?php foreach ($balanceSheet['assets'] as $a): ?>
                        <div class="d-flex justify-content-between small mb-1"><span><?= View::e($a['code'] . ' - ' . $a['name']) ?></span><span><?= View::formatInr($a['amount']) ?></span></div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-3"><span>Total Assets</span><span><?= View::formatInr($balanceSheet['total_assets']) ?></span></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="erp-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h6 fw-bold mb-0">Liabilities &amp; Owner Equity</h3>
                        <span class="badge text-bg-<?= $balanceSheet['is_balanced'] ? 'success' : 'danger' ?>"><?= $balanceSheet['is_balanced'] ? 'A = L + E' : 'Mismatch' ?></span>
                    </div>
                    <?php foreach ($balanceSheet['liabilities'] as $l): ?>
                        <div class="d-flex justify-content-between small mb-1"><span><?= View::e($l['code'] . ' - ' . $l['name']) ?></span><span><?= View::formatInr($l['amount']) ?></span></div>
                    <?php endforeach; ?>
                    <hr class="my-2">
                    <?php foreach ($balanceSheet['equity'] as $eq): ?>
                        <div class="d-flex justify-content-between small mb-1"><span><?= View::e($eq['code'] . ' - ' . $eq['name']) ?></span><span><?= View::formatInr($eq['amount']) ?></span></div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-3"><span>Total Liabilities + Equity</span><span><?= View::formatInr($balanceSheet['total_liabilities_and_equity']) ?></span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cash Flow -->
    <div class="tab-pane fade" id="tabCF">
        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Cash &amp; Bank Flow Summary (<?= View::formatDate($cashFlow['from_date']) ?> to <?= View::formatDate($cashFlow['to_date']) ?>)</h3>
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Account</th><th>Inflow (Receipts)</th><th>Outflow (Payments)</th><th>Net Cash Flow</th></tr></thead>
                <tbody>
                <?php foreach ($cashFlow['accounts'] as $ca): ?>
                    <tr>
                        <td class="fw-medium"><?= View::e($ca['code'] . ' - ' . $ca['name']) ?></td>
                        <td class="text-success"><?= View::formatInr($ca['inflow']) ?></td>
                        <td class="text-danger"><?= View::formatInr($ca['outflow']) ?></td>
                        <td class="fw-bold"><?= View::formatInr($ca['net_change']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
