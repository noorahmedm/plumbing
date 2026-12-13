<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$canManage = Auth::can('inventory.manage');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Warehouses &amp; Storage Racks</h2>
        <p class="text-muted small mb-0">Manage godowns, branches, and storage rack locations.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canManage): ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addWarehouseModal"><i class="bi bi-plus-lg me-1"></i> Add Warehouse</button>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addLocationModal"><i class="bi bi-pin-map me-1"></i> Add Rack / Bin</button>
        <?php endif; ?>
        <a href="<?= View::url('/inventory') ?>" class="btn btn-outline-secondary btn-sm">Back to Stock</a>
    </div>
</div>

<div class="erp-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Code</th><th>Warehouse</th><th>Address</th><th>Storage Racks / Bins</th><th>Default</th></tr></thead>
            <tbody>
            <?php foreach ($warehouses as $w): ?>
                <tr>
                    <td class="font-monospace small fw-bold"><?= View::e($w['code']) ?></td>
                    <td class="fw-semibold"><?= View::e($w['name']) ?></td>
                    <td class="small text-muted"><?= View::e($w['address'] ?? '-') ?></td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            <?php if (empty($w['locations'])): ?>
                                <span class="small text-muted">No bins added</span>
                            <?php else: ?>
                                <?php foreach ($w['locations'] as $loc): ?>
                                    <span class="badge text-bg-light border font-monospace"><?= View::e($loc['code'] . ': ' . $loc['name']) ?></span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?= (int) $w['is_default'] === 1 ? '<span class="stitch-pill stitch-pill-primary">Default</span>' : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="addWarehouseModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/inventory/warehouses') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Add Warehouse / Godown</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Code *</label><input type="text" name="code" class="form-control form-control-sm text-uppercase font-monospace" required></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
        <div class="mb-0"><label class="form-label small fw-semibold">Address</label><input type="text" name="address" class="form-control form-control-sm"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Create Warehouse</button></div>
</form></div></div>

<div class="modal fade" id="addLocationModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/inventory/locations') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Add Rack / Bin Location</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Warehouse</label><select name="warehouse_id" class="form-select form-select-sm"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Location Code *</label><input type="text" name="code" class="form-control form-control-sm text-uppercase font-monospace" required></div>
        <div class="mb-0"><label class="form-label small fw-semibold">Location Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Add Location</button></div>
</form></div></div>
<?php endif; ?>
