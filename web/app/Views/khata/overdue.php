<?php
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Overdue Invoices &amp; Aging Report</h2>
        <p class="text-muted small mb-0">Invoices past their due date requiring follow-up.</p>
    </div>
    <a href="<?= View::url('/khata') ?>" class="btn btn-outline-secondary btn-sm">Back to Khata</a>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Invoice</th><th>Customer</th><th>Phone</th><th>Due Date</th><th>Overdue</th><th>Balance Due</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php if (empty($overdue)): ?>
                <tr><td colspan="7" class="text-center text-muted py-5">No overdue invoices right now.</td></tr>
            <?php else: ?>
                <?php foreach ($overdue as $o): ?>
                    <tr>
                        <td class="font-monospace small"><a href="<?= View::url('/sales/' . (int) $o['id']) ?>"><?= View::e($o['invoice_number']) ?></a></td>
                        <td class="fw-medium"><?= View::e($o['customer_name']) ?></td>
                        <td class="small text-muted"><?= View::e($o['customer_phone'] ?? '-') ?></td>
                        <td class="small"><?= View::formatDate($o['due_date']) ?></td>
                        <td><span class="badge text-bg-danger"><?= (int) $o['overdue_days'] ?> days</span></td>
                        <td class="fw-bold text-danger"><?= View::formatInr($o['balance_due']) ?></td>
                        <td class="text-end"><a href="<?= View::url('/khata/customers/' . (int) $o['customer_id']) ?>" class="btn btn-sm btn-outline-primary">Collect</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
