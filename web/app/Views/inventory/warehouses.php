<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$canManage = Auth::can('inventory.manage');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 fw-bold mb-0">Warehouses &amp; Storage Racks</h2>
    <a href="<?= View::url('/inventory') ?>" class="btn btn-outline-secondary btn-sm">Back to Stock</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <?php foreach ($warehouses as $w): ?>
            <div class="erp-card p-4 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h3 class="h6 fw-bold mb-0"><?= View::e($w['name']) ?> <span class="badge text-bg-light border font-monospace ms-1"><?= View::e($w['code']) ?></span></h3>
                        <div class="small text-muted"><?= View::e($w['address'] ?? '') ?></div>
                    </div>
                    <?= (int) $w['is_default'] === 1 ? '<span class="badge text-bg-primary">Default</span>' : '' ?>
                </div>
                <div class="small fw-semibold mt-3 mb-1">Locations / Racks:</div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($w['locations'] as $loc): ?>
                        <span class="badge text-bg-light border"><?= View::e($loc['code'] . ': ' . $loc['name']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($canManage): ?>
    <div class="col-lg-4">
        <div class="erp-card p-3 mb-3">
            <h3 class="h6 fw-bold mb-3">Add Warehouse</h3>
            <form method="POST" action="<?= View::url('/inventory/warehouses') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2"><label class="form-label small">Code *</label><input type="text" name="code" class="form-control form-control-sm text-uppercase" required></div>
                <div class="mb-2"><label class="form-label small">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="mb-3"><label class="form-label small">Address</label><input type="text" name="address" class="form-control form-control-sm"></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Create Warehouse</button>
            </form>
        </div>
        <div class="erp-card p-3">
            <h3 class="h6 fw-bold mb-3">Add Rack / Location</h3>
            <form method="POST" action="<?= View::url('/inventory/locations') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small">Warehouse</label>
                    <select name="warehouse_id" class="form-select form-select-sm">
                        <?php foreach ($warehouses as $w): ?>
                            <option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small">Location Code *</label><input type="text" name="code" class="form-control form-control-sm text-uppercase" required></div>
                <div class="mb-3"><label class="form-label small">Location Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <button type="submit" class="btn btn-outline-primary btn-sm w-100">Add Location</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
