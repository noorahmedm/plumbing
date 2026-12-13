<?php
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Traceable Stock Movement Ledger</h2>
        <p class="text-muted small mb-0">Immutable record of every stock receipt, sale deduction, transfer, damage, and count.</p>
    </div>
    <a href="<?= View::url('/inventory') ?>" class="btn btn-outline-secondary btn-sm">Back to Stock</a>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date (IST)</th>
                    <th>Warehouse</th>
                    <th>Product / SKU</th>
                    <th>Type</th>
                    <th>Input Qty</th>
                    <th>Base Delta</th>
                    <th>Balance After</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($movements)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No stock movements recorded yet.</td></tr>
            <?php else: ?>
                <?php foreach ($movements as $m): ?>
                    <?php $isIn = (float) $m['base_qty'] >= 0; ?>
                    <tr>
                        <td class="small text-nowrap"><?= View::formatDate($m['created_at'], true) ?></td>
                        <td class="small"><?= View::e($m['warehouse_code']) ?></td>
                        <td>
                            <div class="small fw-medium"><?= View::e($m['product_name']) ?></div>
                            <div class="small text-muted font-monospace"><?= View::e($m['sku']) ?></div>
                        </td>
                        <td><span class="badge text-bg-light border text-uppercase"><?= View::e($m['movement_type']) ?></span></td>
                        <td class="small"><?= View::e($m['input_qty']) ?> <?= View::e($m['input_unit_code']) ?></td>
                        <td class="fw-bold <?= $isIn ? 'text-success' : 'text-danger' ?>">
                            <?= $isIn ? '+' : '' ?><?= View::e($m['base_qty']) ?> <?= View::e($m['base_unit_code']) ?>
                        </td>
                        <td class="fw-medium"><?= View::e($m['balance_after']) ?> <?= View::e($m['base_unit_code']) ?></td>
                        <td class="small text-muted"><?= View::e($m['notes'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
