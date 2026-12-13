<?php
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 fw-bold mb-0">Sales Returns &amp; Credit Notes</h2>
    <a href="<?= View::url('/sales') ?>" class="btn btn-outline-secondary btn-sm">Sales Invoices</a>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Return No.</th><th>Credit Note</th><th>Invoice</th><th>Customer</th><th>Date</th><th>Restocked</th><th>Amount</th><th>Reason</th></tr></thead>
            <tbody>
            <?php if (empty($returns)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No sales returns recorded yet.</td></tr>
            <?php else: ?>
                <?php foreach ($returns as $r): ?>
                    <tr>
                        <td class="font-monospace small fw-semibold"><?= View::e($r['return_number']) ?></td>
                        <td class="font-monospace small text-primary"><?= View::e($r['credit_note_number'] ?? '-') ?></td>
                        <td class="font-monospace small"><?= View::e($r['invoice_number']) ?></td>
                        <td class="small"><?= View::e($r['customer_name']) ?></td>
                        <td class="small"><?= View::formatDate($r['return_date']) ?></td>
                        <td><?= (int) $r['restock_inventory'] === 1 ? '<span class="badge text-bg-success">Yes</span>' : '<span class="badge text-bg-secondary">No</span>' ?></td>
                        <td class="fw-bold text-danger"><?= View::formatInr($r['grand_total']) ?></td>
                        <td class="small text-muted"><?= View::e($r['reason'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
