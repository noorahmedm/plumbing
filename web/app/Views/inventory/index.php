<?php
use App\Core\Auth;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Inventory &amp; Stock Balances</h2>
        <p class="text-muted small mb-0">Real-time base-unit stock, cut-length pipe breakdown, and low-stock monitoring.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= View::url('/inventory/lots') ?>" class="btn btn-outline-info btn-sm"><i class="bi bi-rulers me-1"></i> Pipe Lots</a>
        <a href="<?= View::url('/inventory/movements') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i> Movements</a>
        <?php if (Auth::can('inventory.manage')): ?>
            <a href="<?= View::url('/inventory/adjustments') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Stock Entry / Transfer</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="text-muted small">Total Stock Valuation</div>
            <div class="h4 fw-bold text-primary mt-1 mb-0"><?= View::formatInr($totalValuation) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="text-muted small">Tracked SKUs</div>
            <div class="h4 fw-bold mt-1 mb-0"><?= count($items) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="text-muted small">Low-Stock Alerts</div>
            <div class="h4 fw-bold <?= $lowStockCount > 0 ? 'text-danger' : 'text-success' ?> mt-1 mb-0"><?= (int) $lowStockCount ?></div>
        </div>
    </div>
</div>

<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/inventory') ?>" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small text-muted mb-1">Search Product or SKU</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= View::e($search) ?>" placeholder="Search by product name or SKU">
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Warehouse</label>
            <select name="warehouse_id" class="form-select form-select-sm">
                <option value="">All Warehouses Combined</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= (int) $w['id'] ?>" <?= $selectedWarehouseId === (int) $w['id'] ? 'selected' : '' ?>>
                        <?= View::e($w['code'] . ' - ' . $w['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="<?= View::url('/inventory') ?>" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Product &amp; SKU</th>
                    <th>Category</th>
                    <th>On Hand</th>
                    <th>Pipe Whole / Cut Remnants</th>
                    <th>Reorder Level</th>
                    <th>Valuation</th>
                    <th class="text-end">History</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $row): ?>
                <?php $isLow = (float) $row['reorder_level'] > 0 && (float) $row['total_qty'] <= (float) $row['reorder_level']; ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= View::e($row['product_name']) ?></div>
                        <div class="small text-muted">
                            <span class="font-monospace"><?= View::e($row['sku']) ?></span> &bull; <?= View::e($row['variant_name']) ?>
                        </div>
                    </td>
                    <td class="small"><?= View::e($row['category_name']) ?></td>
                    <td>
                        <span class="fw-bold <?= $isLow ? 'text-danger' : '' ?>">
                            <?= number_format((float) $row['total_qty'], 2) ?> <?= View::e($row['base_unit_code']) ?>
                        </span>
                        <?php if ($isLow): ?>
                            <span class="badge text-bg-danger ms-1">Low</span>
                        <?php endif; ?>
                    </td>
                    <td class="small">
                        <?php if ((int) $row['is_cuttable_pipe'] === 1): ?>
                            <span class="badge text-bg-primary-subtle text-primary"><?= (int) $row['whole_pipes'] ?> Full (<?= View::e($row['standard_length']) ?>m)</span>
                            <?php if ((int) $row['cut_remnants_count'] > 0): ?>
                                <span class="badge text-bg-warning-subtle text-warning-emphasis"><?= (int) $row['cut_remnants_count'] ?> Cut Remnant(s)</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">Standard Unit</span>
                        <?php endif; ?>
                    </td>
                    <td class="small text-muted"><?= number_format((float) $row['reorder_level'], 2) ?> <?= View::e($row['base_unit_code']) ?></td>
                    <td class="small fw-medium"><?= View::formatInr($row['stock_value']) ?></td>
                    <td class="text-end">
                        <a href="<?= View::url('/inventory/movements?variant_id=' . (int) $row['variant_id']) ?>" class="btn btn-sm btn-outline-secondary">Ledger</a>
                        <?php if ((int) $row['is_cuttable_pipe'] === 1): ?>
                            <a href="<?= View::url('/inventory/lots?variant_id=' . (int) $row['variant_id']) ?>" class="btn btn-sm btn-outline-info">Lots</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
