<?php
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Cut-Length Pipe Lots &amp; Remnants</h2>
        <p class="text-muted small mb-0">Tracks full-length pipes separately from partial cut remnants to prevent double allocation.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= View::url('/inventory/lots' . ($showAll ? '' : '?show=all')) ?>" class="btn btn-outline-secondary btn-sm">
            <?= $showAll ? 'Show Available Only' : 'Show Depleted Lots' ?>
        </a>
        <a href="<?= View::url('/inventory') ?>" class="btn btn-primary btn-sm">Back to Stock</a>
    </div>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Lot Code</th>
                    <th>Warehouse</th>
                    <th>Pipe &amp; SKU</th>
                    <th>Type</th>
                    <th>Piece Length</th>
                    <th>Pieces Left</th>
                    <th>Total Remaining</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($lots)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No pipe lots found.</td></tr>
            <?php else: ?>
                <?php foreach ($lots as $lot): ?>
                    <tr>
                        <td class="small font-monospace"><?= View::e($lot['lot_code']) ?></td>
                        <td class="small"><?= View::e($lot['warehouse_code']) ?></td>
                        <td>
                            <div class="fw-medium"><?= View::e($lot['product_name']) ?></div>
                            <div class="small text-muted font-monospace"><?= View::e($lot['sku']) ?></div>
                        </td>
                        <td>
                            <?= $lot['lot_type'] === 'cut_remnant'
                                ? '<span class="badge text-bg-warning">Cut Remnant</span>'
                                : '<span class="badge text-bg-primary">Full Pipe</span>' ?>
                        </td>
                        <td class="small"><?= View::e($lot['piece_length']) ?> <?= View::e($lot['base_unit_code']) ?></td>
                        <td class="fw-bold"><?= (int) $lot['pieces_remaining'] ?></td>
                        <td class="fw-bold text-primary"><?= View::e($lot['total_length_remaining']) ?> <?= View::e($lot['base_unit_code']) ?></td>
                        <td>
                            <?= $lot['status'] === 'available'
                                ? '<span class="badge text-bg-success">Available</span>'
                                : '<span class="badge text-bg-secondary">Depleted</span>' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
