<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$pipeSkuCount = 0;
$totalRemnants = 0;
foreach ($items as $it) {
    if ((int) ($it['is_cuttable_pipe'] ?? 0) === 1) {
        $pipeSkuCount++;
        $totalRemnants += (int) ($it['cut_remnants_count'] ?? 0);
    }
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Inventory &amp; Pipe Cutting Management</h2>
        <p class="text-muted small mb-0">Track multi-unit stock (PCS, MTR, FT, KG, BOX, ROLL, LTR), full pipe lengths, and cut-pipe remnants.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= View::url('/inventory/lots') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-rulers me-1"></i> Pipe Cut Lots</a>
        <a href="<?= View::url('/inventory/movements') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i> Movements</a>
        <?php if (Auth::can('inventory.manage')): ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickAdjustModal"><i class="bi bi-sliders me-1"></i> Stock Adjustment</button>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickTransferModal"><i class="bi bi-arrow-left-right me-1"></i> Transfer</button>
        <?php endif; ?>
    </div>
</div>

<!-- 4 Stitch Inventory KPIs -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Total Stock Valuation</span>
                <span class="kpi-icon stitch-icon-primary"><i class="bi bi-boxes"></i></span>
            </div>
            <div class="h4 fw-bold mb-1 tabular-nums"><?= View::formatInr($totalValuation) ?></div>
            <div class="small text-muted">Weighted average cost</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Pipe SKUs &amp; Remnants</span>
                <span class="kpi-icon stitch-icon-accent"><i class="bi bi-rulers"></i></span>
            </div>
            <div class="h4 fw-bold mb-1 tabular-nums" style="color:#0D9488;"><?= $pipeSkuCount ?> Pipes</div>
            <div class="small text-muted tabular-nums"><?= $totalRemnants ?> cut remnant lot(s)</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Tracked SKUs</span>
                <span class="kpi-icon stitch-icon-secondary"><i class="bi bi-upc-scan"></i></span>
            </div>
            <div class="h4 fw-bold mb-1 tabular-nums"><?= count($items) ?></div>
            <div class="small text-muted">Active catalog variants</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Low-Stock Alerts</span>
                <span class="kpi-icon <?= $lowStockCount > 0 ? 'stitch-icon-danger' : 'stitch-icon-success' ?>"><i class="bi bi-exclamation-triangle"></i></span>
            </div>
            <div class="h4 fw-bold <?= $lowStockCount > 0 ? 'text-danger' : 'text-success' ?> mb-1 tabular-nums"><?= (int) $lowStockCount ?> SKUs</div>
            <div class="small text-muted">Below reorder level</div>
        </div>
    </div>
</div>

<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/inventory') ?>" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Search Product or SKU</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= View::e($search) ?>" placeholder="Search by product name or SKU">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Warehouse</label>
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
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Apply Filter</button>
            <a href="<?= View::url('/inventory') ?>" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Product &amp; SKU</th>
                    <th>Category</th>
                    <th class="text-end">On Hand</th>
                    <th>Pipe Whole / Cut Remnants</th>
                    <th class="text-end">Reorder Level</th>
                    <th class="text-end">Valuation</th>
                    <th class="text-end">Actions</th>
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
                    <td class="text-end">
                        <span class="fw-bold tabular-nums <?= $isLow ? 'text-danger' : '' ?>">
                            <?= number_format((float) $row['total_qty'], 2) ?> <?= View::e($row['base_unit_code']) ?>
                        </span>
                        <?php if ($isLow): ?>
                            <div class="mt-1"><span class="stitch-pill stitch-pill-danger">Low Stock</span></div>
                        <?php endif; ?>
                    </td>
                    <td class="small">
                        <?php if ((int) $row['is_cuttable_pipe'] === 1): ?>
                            <span class="stitch-pill stitch-pill-primary"><?= (int) $row['whole_pipes'] ?> Full (<?= View::e($row['standard_length']) ?>m)</span>
                            <?php if ((int) $row['cut_remnants_count'] > 0): ?>
                                <span class="stitch-pill stitch-pill-accent ms-1"><?= (int) $row['cut_remnants_count'] ?> Cut Remnant(s)</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">Standard Unit</span>
                        <?php endif; ?>
                    </td>
                    <td class="small text-muted text-end tabular-nums"><?= number_format((float) $row['reorder_level'], 2) ?> <?= View::e($row['base_unit_code']) ?></td>
                    <td class="small fw-semibold text-end tabular-nums"><?= View::formatInr($row['stock_value']) ?></td>
                    <td class="text-end">
                        <a href="<?= View::url('/inventory/movements?variant_id=' . (int) $row['variant_id']) ?>" class="btn btn-sm btn-outline-secondary">Ledger</a>
                        <?php if ((int) $row['is_cuttable_pipe'] === 1): ?>
                            <a href="<?= View::url('/inventory/lots?variant_id=' . (int) $row['variant_id']) ?>" class="btn btn-sm btn-outline-primary">Lots</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (Auth::can('inventory.manage')): ?>
<!-- Quick Stock Adjustment Modal -->
<div class="modal fade" id="quickAdjustModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/inventory/adjustments') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Opening Stock / Adjustment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Warehouse *</label><select name="warehouse_id" class="form-select form-select-sm" required><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Product Variant *</label><select name="variant_id" class="form-select form-select-sm" required><?php foreach ($items as $v): ?><option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku'] . ' (' . $v['base_unit_code'] . ')') ?></option><?php endforeach; ?></select></div>
        <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">Reason *</label><select name="reason_type" class="form-select form-select-sm"><option value="opening">Opening Stock</option><option value="increase">Stock Increase (+)</option><option value="decrease">Stock Decrease (-)</option><option value="damaged">Damaged / Scrap (-)</option></select></div>
            <div class="col-6"><label class="form-label small fw-semibold">Entry Unit *</label><select name="unit_id" class="form-select form-select-sm"><?php foreach ($units ?? [] as $u): ?><option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">Quantity *</label><input type="number" step="0.0001" min="0.0001" name="qty" class="form-control form-control-sm" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">Cost / Entry Unit ₹</label><input type="number" step="0.01" min="0" name="unit_cost" class="form-control form-control-sm" value="0.00"></div>
        </div>
        <div class="mb-0"><label class="form-label small fw-semibold">Notes</label><input type="text" name="notes" class="form-control form-control-sm" placeholder="Audit / adjustment remark"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Post Adjustment</button></div>
</form></div></div>

<!-- Quick Warehouse Transfer Modal -->
<div class="modal fade" id="quickTransferModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/inventory/transfers') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Warehouse Stock Transfer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">From *</label><select name="from_warehouse_id" class="form-select form-select-sm" required><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-6"><label class="form-label small fw-semibold">To *</label><select name="to_warehouse_id" class="form-select form-select-sm" required><?php foreach ($warehouses as $idx => $w): ?><option value="<?= (int) $w['id'] ?>" <?= $idx === 1 ? 'selected' : '' ?>><?= View::e($w['name']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="mb-2"><label class="form-label small fw-semibold">Product Variant *</label><select name="variant_id" class="form-select form-select-sm" required><?php foreach ($items as $v): ?><option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku']) ?></option><?php endforeach; ?></select></div>
        <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">Unit *</label><select name="unit_id" class="form-select form-select-sm"><?php foreach ($units ?? [] as $u): ?><option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option><?php endforeach; ?></select></div>
            <div class="col-6"><label class="form-label small fw-semibold">Quantity *</label><input type="number" step="0.0001" min="0.0001" name="qty" class="form-control form-control-sm" required></div>
        </div>
        <div class="mb-0"><label class="form-label small fw-semibold">Notes</label><input type="text" name="notes" class="form-control form-control-sm" placeholder="Transfer remark"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Execute Transfer</button></div>
</form></div></div>
<?php endif; ?>
