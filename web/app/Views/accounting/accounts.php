<?php
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Chart of Accounts</h2>
        <p class="text-muted small mb-0">Double-entry General Ledger accounts across Assets, Liabilities, Equity, Income &amp; Expenses.</p>
    </div>
    <a href="<?= View::url('/accounting/statements') ?>" class="btn btn-primary btn-sm">Financial Statements</a>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Code</th><th>Account Name</th><th>Group</th><th>Nature</th><th>Debit</th><th>Credit</th><th>Net Balance</th><th class="text-end">Ledger</th></tr>
            </thead>
            <tbody>
            <?php foreach ($accounts as $a): ?>
                <?php
                    $net = (float) $a['total_debit'] - (float) $a['total_credit'];
                    $balSide = $net >= 0 ? 'Dr' : 'Cr';
                ?>
                <tr>
                    <td class="font-monospace small fw-bold"><?= View::e($a['code']) ?></td>
                    <td class="fw-medium"><?= View::e($a['name']) ?></td>
                    <td class="small text-muted"><?= View::e($a['group_name']) ?></td>
                    <td><span class="badge text-bg-light border text-uppercase"><?= View::e($a['nature']) ?></span></td>
                    <td class="small"><?= View::formatInr($a['total_debit']) ?></td>
                    <td class="small"><?= View::formatInr($a['total_credit']) ?></td>
                    <td class="fw-bold"><?= View::formatInr(abs($net)) ?> <?= $balSide ?></td>
                    <td class="text-end"><a href="<?= View::url('/accounting/ledger?account_id=' . (int) $a['id']) ?>" class="btn btn-sm btn-outline-primary">Ledger</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
