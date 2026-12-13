<?php
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 fw-bold mb-0">Opening Stock, Adjustments, Transfers &amp; Verification</h2>
    <a href="<?= View::url('/inventory') ?>" class="btn btn-outline-secondary btn-sm">Back to Stock</a>
</div>

<div class="row g-4">
    <!-- Adjustment / Opening Stock / Damaged -->
    <div class="col-lg-4">
        <div class="erp-card p-4 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-sliders2 me-2 text-primary"></i>Opening / Stock Adjustment</h3>
            <form method="POST" action="<?= View::url('/inventory/adjustments') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small">Warehouse *</label>
                    <select name="warehouse_id" class="form-select form-select-sm" required>
                        <?php foreach ($warehouses as $w): ?>
                            <option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Product Variant *</label>
                    <select name="variant_id" class="form-select form-select-sm" required>
                        <?php foreach ($variants as $v): ?>
                            <option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku'] . ' (Base: ' . $v['base_unit_code'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Reason *</label>
                        <select name="reason_type" class="form-select form-select-sm">
                            <option value="opening">Opening Stock</option>
                            <option value="increase">Stock Increase (+)</option>
                            <option value="decrease">Stock Decrease (-)</option>
                            <option value="damaged">Damaged / Scrap (-)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Entry Unit *</label>
                        <select name="unit_id" class="form-select form-select-sm">
                            <?php foreach ($units as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Quantity *</label>
                        <input type="number" step="0.0001" min="0.0001" name="qty" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Cost per Entry Unit ₹</label>
                        <input type="number" step="0.01" min="0" name="unit_cost" class="form-control form-control-sm" value="0.00">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Notes</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="e.g. Initial stock take">
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Post Stock Adjustment</button>
            </form>
        </div>
    </div>

    <!-- Warehouse Transfer -->
    <div class="col-lg-4">
        <div class="erp-card p-4 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-arrow-left-right me-2 text-info"></i>Warehouse Stock Transfer</h3>
            <form method="POST" action="<?= View::url('/inventory/transfers') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small">From Warehouse *</label>
                    <select name="from_warehouse_id" class="form-select form-select-sm" required>
                        <?php foreach ($warehouses as $w): ?>
                            <option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">To Warehouse *</label>
                    <select name="to_warehouse_id" class="form-select form-select-sm" required>
                        <?php foreach ($warehouses as $idx => $w): ?>
                            <option value="<?= (int) $w['id'] ?>" <?= $idx === 1 ? 'selected' : '' ?>><?= View::e($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Product Variant *</label>
                    <select name="variant_id" class="form-select form-select-sm" required>
                        <?php foreach ($variants as $v): ?>
                            <option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Unit *</label>
                        <select name="unit_id" class="form-select form-select-sm">
                            <?php foreach ($units as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Quantity *</label>
                        <input type="number" step="0.0001" min="0.0001" name="qty" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Notes</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Transfer remark">
                </div>
                <button type="submit" class="btn btn-info text-white btn-sm w-100">Execute Transfer</button>
            </form>
        </div>
    </div>

    <!-- Physical Stock Verification -->
    <div class="col-lg-4">
        <div class="erp-card p-4 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-clipboard-check me-2 text-success"></i>Physical Stock Verification</h3>
            <form method="POST" action="<?= View::url('/inventory/counts') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small">Warehouse *</label>
                    <select name="warehouse_id" class="form-select form-select-sm" required>
                        <?php foreach ($warehouses as $w): ?>
                            <option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Product Variant *</label>
                    <select name="variant_id" class="form-select form-select-sm" required>
                        <?php foreach ($variants as $v): ?>
                            <option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku'] . ' (Base: ' . $v['base_unit_code'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Counted Physical Qty (in Base Unit) *</label>
                    <input type="number" step="0.0001" min="0" name="counted_qty" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Audit Notes</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Cycle count notes">
                </div>
                <button type="submit" class="btn btn-success btn-sm w-100">Verify &amp; Post Variance</button>
            </form>
        </div>
    </div>
</div>
