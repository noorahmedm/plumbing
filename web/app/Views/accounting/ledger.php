<?php
use App\Core\View;

$acc = $ledger['account'];
$running = (float) $ledger['opening_debit'] - (float) $ledger['opening_credit'];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 fw-bold mb-0">General Ledger: <?= View::e(($acc['code'] ?? '') . ' ' . ($acc['name'] ?? '')) ?></h2>
    <a href="<?= View::url('/accounting/accounts') ?>" class="btn btn-outline-secondary btn-sm">Chart of Accounts</a>
</div>

<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/accounting/ledger') ?>" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small text-muted mb-1">Account (Cash Book / Bank Book / Any GL)</label>
            <select name="account_id" class="form-select form-select-sm">
                <?php foreach ($accounts as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" <?= (int) $selectedAccountId === (int) $a['id'] ? 'selected' : '' ?>>
                        <?= View::e($a['code'] . ' - ' . $a['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label small text-muted mb-1">From</label><input type="date" name="from" value="<?= View::e($fromDate) ?>" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small text-muted mb-1">To</label><input type="date" name="to" value="<?= View::e($toDate) ?>" class="form-control form-control-sm"></div>
        <div class="col-md-3"><button type="submit" class="btn btn-primary btn-sm w-100">Load Ledger</button></div>
    </form>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Voucher</th><th>Description</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead>
            <tbody>
                <tr class="table-light">
                    <td colspan="5" class="fw-medium">Opening Balance before <?= View::formatDate($fromDate) ?></td>
                    <td class="fw-bold"><?= View::formatInr(abs($running)) ?> <?= $running >= 0 ? 'Dr' : 'Cr' ?></td>
                </tr>
                <?php foreach ($ledger['entries'] as $e): ?>
                    <?php $running += (float) $e['debit'] - (float) $e['credit']; ?>
                    <tr>
                        <td class="small text-nowrap"><?= View::formatDate($e['entry_date']) ?></td>
                        <td class="font-monospace small"><?= View::e($e['voucher_number']) ?></td>
                        <td class="small"><?= View::e($e['description'] ?? '-') ?></td>
                        <td class="small"><?= (float) $e['debit'] > 0 ? View::formatInr($e['debit']) : '-' ?></td>
                        <td class="small"><?= (float) $e['credit'] > 0 ? View::formatInr($e['credit']) : '-' ?></td>
                        <td class="fw-bold"><?= View::formatInr(abs($running)) ?> <?= $running >= 0 ? 'Dr' : 'Cr' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
