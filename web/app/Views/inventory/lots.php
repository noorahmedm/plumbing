<?php
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Cut-Length Pipe Lots &amp; Remnants</h2>
        <p class="text-muted small mb-0">Visualizes whole-length pipes and partial cut remnants separately to prevent double allocation.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= View::url('/inventory/lots' . ($showAll ? '' : '?show=all')) ?>" class="btn btn-outline-secondary btn-sm">
            <?= $showAll ? 'Show Available Only' : 'Show Depleted Lots' ?>
        </a>
        <a href="<?= View::url('/inventory') ?>" class="btn btn-primary btn-sm">Back to Stock</a>
    </div>
</div>

<?php if (!empty($lots)): ?>
<!-- Stitch Pipe Cutting & Remaining Length Visual Tracker -->
<div class="erp-card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="h6 fw-bold mb-0">Pipe Cutting &amp; Remaining Length Visualizer</h3>
            <div class="small text-muted">Navy bars represent full pipes; Teal bars represent cut remnants available for sale.</div>
        </div>
        <span class="stitch-pill stitch-pill-accent tabular-nums"><?= count($lots) ?> Lot(s)</span>
    </div>
    <div class="row g-2">
        <?php foreach (array_slice($lots, 0, 20) as $lot): ?>
            <?php
                $isCut = ($lot['lot_type'] ?? '') === 'cut_remnant';
                $pieceLen = (float) ($lot['piece_length'] ?? 0);
                $remTotal = (float) ($lot['total_length_remaining'] ?? 0);
                $pct = $isCut ? max(8, min(100, (int) round(($pieceLen / 3.0) * 100))) : 100;
            ?>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="pipe-slot-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="font-monospace small text-muted" style="font-size:0.68rem;"><?= $isCut ? 'CUT' : 'FULL' ?></span>
                        <span class="badge text-bg-light border font-monospace" style="font-size:0.62rem;"><?= View::e($lot['warehouse_code']) ?></span>
                    </div>
                    <div class="small fw-semibold text-truncate mb-1" title="<?= View::e($lot['product_name']) ?>"><?= View::e($lot['product_name']) ?></div>
                    <div class="progress mb-1" style="height: 8px; background: #E2E8F0;">
                        <div class="progress-bar" style="width: <?= $pct ?>%; background-color: <?= $isCut ? '#0D9488' : '#17365D' ?>;"></div>
                    </div>
                    <div class="d-flex justify-content-between small tabular-nums" style="font-size:0.7rem;">
                        <span class="fw-bold <?= $isCut ? '' : 'text-dark' ?>" style="<?= $isCut ? 'color:#005049;' : '' ?>"><?= View::e($lot['piece_length']) ?>m/pc</span>
                        <span class="text-muted">&times;<?= (int) $lot['pieces_remaining'] ?> (<?= number_format($remTotal, 1) ?>m)</span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="erp-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Lot Code</th>
                    <th>Warehouse</th>
                    <th>Pipe &amp; SKU</th>
                    <th>Type</th>
                    <th class="text-end">Piece Length</th>
                    <th class="text-end">Pieces Left</th>
                    <th class="text-end">Total Remaining</th>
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
                                ? '<span class="stitch-pill stitch-pill-accent">Cut Remnant</span>'
                                : '<span class="stitch-pill stitch-pill-primary">Full Pipe</span>' ?>
                        </td>
                        <td class="small text-end tabular-nums"><?= View::e($lot['piece_length']) ?> <?= View::e($lot['base_unit_code']) ?></td>
                        <td class="fw-bold text-end tabular-nums"><?= (int) $lot['pieces_remaining'] ?></td>
                        <td class="fw-bold text-primary text-end tabular-nums"><?= View::e($lot['total_length_remaining']) ?> <?= View::e($lot['base_unit_code']) ?></td>
                        <td>
                            <?= $lot['status'] === 'available'
                                ? '<span class="stitch-pill stitch-pill-success">Available</span>'
                                : '<span class="badge text-bg-secondary">Depleted</span>' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
