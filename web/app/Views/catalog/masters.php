<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$canManage = Auth::can('products.manage');
$categories = $masters['categories'] ?? [];
$brands = $masters['brands'] ?? [];
$units = $masters['units'] ?? [];
$taxRates = $masters['tax_rates'] ?? [];
$priceLists = $masters['price_lists'] ?? [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Catalog Masters &amp; Tax Slabs</h2>
        <p class="text-muted small mb-0">Single-screen management for plumbing categories, brands, units, GST rates, and price levels.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($canManage): ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal"><i class="bi bi-plus-lg me-1"></i>Category</button>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addBrandModal"><i class="bi bi-plus-lg me-1"></i>Brand</button>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUnitModal"><i class="bi bi-plus-lg me-1"></i>Unit</button>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addGstModal"><i class="bi bi-plus-lg me-1"></i>GST Slab</button>
        <?php endif; ?>
        <a href="<?= View::url('/products') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-box-seam me-1"></i> Products
        </a>
    </div>
</div>

<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabCategories" type="button">Categories (<?= count($categories) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBrands" type="button">Brands (<?= count($brands) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabUnits" type="button">Units (<?= count($units) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabGst" type="button">GST Rates (<?= count($taxRates) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPriceLists" type="button">Price Lists (<?= count($priceLists) ?>)</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabCategories">
        <div class="erp-card overflow-hidden">
            <div class="erp-card-header"><span>Plumbing Categories</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Name</th><th>Parent</th><th>Code</th><th class="text-end">Products</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td class="fw-medium"><?= $cat['parent_id'] ? '<span class="text-muted me-1">&mdash;</span>' : '' ?><?= View::e($cat['name']) ?></td>
                            <td class="small text-muted"><?= View::e($cat['parent_name'] ?? 'Top Level') ?></td>
                            <td class="small font-monospace"><?= View::e($cat['code'] ?? '-') ?></td>
                            <td class="text-end"><span class="stitch-pill stitch-pill-primary tabular-nums"><?= (int) $cat['product_count'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabBrands">
        <div class="erp-card overflow-hidden">
            <div class="erp-card-header"><span>Brands</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Brand Name</th><th>Slug</th><th class="text-end">Products</th></tr></thead>
                    <tbody>
                    <?php foreach ($brands as $b): ?>
                        <tr>
                            <td class="fw-medium"><?= View::e($b['name']) ?></td>
                            <td class="small text-muted font-monospace"><?= View::e($b['slug']) ?></td>
                            <td class="text-end"><span class="stitch-pill stitch-pill-primary tabular-nums"><?= (int) $b['product_count'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabUnits">
        <div class="erp-card overflow-hidden">
            <div class="erp-card-header"><span>Measurement Units</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Code</th><th>Name</th><th>Fractional Qty</th><th>Type</th></tr></thead>
                    <tbody>
                    <?php foreach ($units as $u): ?>
                        <tr>
                            <td class="fw-bold font-monospace"><?= View::e($u['code']) ?></td>
                            <td><?= View::e($u['name']) ?></td>
                            <td><?= (int) $u['allow_decimal'] === 1 ? '<span class="stitch-pill stitch-pill-success">Decimal Allowed</span>' : '<span class="badge text-bg-secondary">Whole Only</span>' ?></td>
                            <td class="small text-muted"><?= (int) $u['is_system'] === 1 ? 'System' : 'Custom' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabGst">
        <div class="erp-card overflow-hidden">
            <div class="erp-card-header"><span>GST Tax Rate Masters</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Slab Name</th><th class="text-end">GST %</th><th class="text-end">CGST %</th><th class="text-end">SGST %</th><th class="text-end">IGST %</th><th>Effective From</th></tr></thead>
                    <tbody>
                    <?php foreach ($taxRates as $tr): ?>
                        <tr>
                            <td class="fw-medium"><?= View::e($tr['name']) ?></td>
                            <td class="fw-bold text-end tabular-nums"><?= View::e($tr['rate_percent']) ?>%</td>
                            <td class="text-end tabular-nums"><?= View::e($tr['cgst_percent']) ?>%</td>
                            <td class="text-end tabular-nums"><?= View::e($tr['sgst_percent']) ?>%</td>
                            <td class="text-end tabular-nums"><?= View::e($tr['igst_percent']) ?>%</td>
                            <td class="small text-muted tabular-nums"><?= View::formatDate($tr['effective_from']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabPriceLists">
        <div class="erp-card overflow-hidden">
            <div class="erp-card-header"><span>Customer Price Levels</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Name</th><th>Slug</th><th>Description</th><th>Default</th></tr></thead>
                    <tbody>
                    <?php foreach ($priceLists as $pl): ?>
                        <tr>
                            <td class="fw-medium"><?= View::e($pl['name']) ?></td>
                            <td class="small font-monospace"><?= View::e($pl['slug']) ?></td>
                            <td class="small text-muted"><?= View::e($pl['description'] ?? '') ?></td>
                            <td><?= (int) $pl['is_default'] === 1 ? '<span class="stitch-pill stitch-pill-primary">Default</span>' : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($canManage): ?>
<!-- Modals -->
<div class="modal fade" id="addCategoryModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/catalog/categories') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Add Plumbing Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Parent Category</label><select name="parent_id" class="form-select form-select-sm"><option value="">None (Top Level)</option><?php foreach ($categories as $cat): if (!$cat['parent_id']): ?><option value="<?= (int) $cat['id'] ?>"><?= View::e($cat['name']) ?></option><?php endif; endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Short Code</label><input type="text" name="code" class="form-control form-control-sm font-monospace" placeholder="e.g. CPVC"></div>
        <div class="mb-0"><label class="form-label small fw-semibold">Description</label><input type="text" name="description" class="form-control form-control-sm"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Add Category</button></div>
</form></div></div>

<div class="modal fade" id="addBrandModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/catalog/brands') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Add Plumbing Brand</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Brand Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
        <div class="mb-0"><label class="form-label small fw-semibold">Description</label><input type="text" name="description" class="form-control form-control-sm"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Add Brand</button></div>
</form></div></div>

<div class="modal fade" id="addUnitModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/catalog/units') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Add Custom Unit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Unit Code *</label><input type="text" name="code" class="form-control form-control-sm text-uppercase font-monospace" placeholder="e.g. BDL" required></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Unit Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Bundle" required></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="allow_decimal" value="1" id="chkDecModal" checked><label class="form-check-label small" for="chkDecModal">Allow fractional quantities</label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Add Unit</button></div>
</form></div></div>

<div class="modal fade" id="addGstModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="<?= View::url('/catalog/tax-rates') ?>" class="modal-content"><?= Csrf::field() ?>
    <div class="modal-header"><h5 class="modal-title h6 fw-bold">Add GST Rate Slab</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small fw-semibold">Slab Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. GST 3%" required></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Total GST % *</label><input type="number" step="0.01" min="0" max="40" name="rate_percent" class="form-control form-control-sm" required></div>
        <div class="mb-0"><label class="form-label small fw-semibold">Effective From *</label><input type="date" name="effective_from" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Add GST Slab</button></div>
</form></div></div>
<?php endif; ?>
