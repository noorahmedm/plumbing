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
        <p class="text-muted small mb-0">Manage plumbing categories, brands, measurement units, GST rates, and price lists.</p>
    </div>
    <a href="<?= View::url('/products') ?>" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-box-seam me-1"></i> Go to Products
    </a>
</div>

<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabCategories" type="button">Categories (<?= count($categories) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBrands" type="button">Brands (<?= count($brands) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabUnits" type="button">Units (<?= count($units) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabGst" type="button">GST Rates (<?= count($taxRates) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPriceLists" type="button">Price Lists (<?= count($priceLists) ?>)</button></li>
</ul>

<div class="tab-content">
    <!-- Categories -->
    <div class="tab-pane fade show active" id="tabCategories">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="erp-card">
                    <div class="erp-card-header"><span>Plumbing Categories</span></div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Name</th><th>Parent</th><th>Code</th><th>Products</th></tr></thead>
                            <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td class="fw-medium"><?= $cat['parent_id'] ? '<span class="text-muted me-1">&mdash;</span>' : '' ?><?= View::e($cat['name']) ?></td>
                                    <td class="small text-muted"><?= View::e($cat['parent_name'] ?? 'Top Level') ?></td>
                                    <td class="small font-monospace"><?= View::e($cat['code'] ?? '-') ?></td>
                                    <td><span class="badge text-bg-light border"><?= (int) $cat['product_count'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php if ($canManage): ?>
            <div class="col-lg-4">
                <div class="erp-card p-3">
                    <h3 class="h6 fw-bold mb-3">Add Category</h3>
                    <form method="POST" action="<?= View::url('/catalog/categories') ?>">
                        <?= Csrf::field() ?>
                        <div class="mb-2"><label class="form-label small">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2">
                            <label class="form-label small">Parent Category</label>
                            <select name="parent_id" class="form-select form-select-sm">
                                <option value="">None (Top Level)</option>
                                <?php foreach ($categories as $cat): ?>
                                    <?php if (!$cat['parent_id']): ?>
                                        <option value="<?= (int) $cat['id'] ?>"><?= View::e($cat['name']) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label small">Short Code</label><input type="text" name="code" class="form-control form-control-sm" placeholder="e.g. CPVC"></div>
                        <div class="mb-3"><label class="form-label small">Description</label><input type="text" name="description" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Add Category</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Brands -->
    <div class="tab-pane fade" id="tabBrands">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="erp-card">
                    <div class="erp-card-header"><span>Brands</span></div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Brand Name</th><th>Slug</th><th>Products</th></tr></thead>
                            <tbody>
                            <?php foreach ($brands as $b): ?>
                                <tr>
                                    <td class="fw-medium"><?= View::e($b['name']) ?></td>
                                    <td class="small text-muted font-monospace"><?= View::e($b['slug']) ?></td>
                                    <td><span class="badge text-bg-light border"><?= (int) $b['product_count'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php if ($canManage): ?>
            <div class="col-lg-4">
                <div class="erp-card p-3">
                    <h3 class="h6 fw-bold mb-3">Add Brand</h3>
                    <form method="POST" action="<?= View::url('/catalog/brands') ?>">
                        <?= Csrf::field() ?>
                        <div class="mb-2"><label class="form-label small">Brand Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-3"><label class="form-label small">Description</label><input type="text" name="description" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Add Brand</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Units -->
    <div class="tab-pane fade" id="tabUnits">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="erp-card">
                    <div class="erp-card-header"><span>Measurement Units</span></div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Code</th><th>Name</th><th>Fractional Qty Allowed</th><th>Type</th></tr></thead>
                            <tbody>
                            <?php foreach ($units as $u): ?>
                                <tr>
                                    <td class="fw-bold font-monospace"><?= View::e($u['code']) ?></td>
                                    <td><?= View::e($u['name']) ?></td>
                                    <td><?= (int) $u['allow_decimal'] === 1 ? '<span class="badge text-bg-success">Yes (Decimal)</span>' : '<span class="badge text-bg-secondary">Whole</span>' ?></td>
                                    <td class="small text-muted"><?= (int) $u['is_system'] === 1 ? 'System' : 'Custom' ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php if ($canManage): ?>
            <div class="col-lg-4">
                <div class="erp-card p-3">
                    <h3 class="h6 fw-bold mb-3">Add Custom Unit</h3>
                    <form method="POST" action="<?= View::url('/catalog/units') ?>">
                        <?= Csrf::field() ?>
                        <div class="mb-2"><label class="form-label small">Unit Code *</label><input type="text" name="code" class="form-control form-control-sm text-uppercase" placeholder="e.g. BDL" required></div>
                        <div class="mb-2"><label class="form-label small">Unit Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Bundle" required></div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="allow_decimal" value="1" id="chkDec" checked>
                            <label class="form-check-label small" for="chkDec">Allow fractional quantities</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Add Unit</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- GST Rates -->
    <div class="tab-pane fade" id="tabGst">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="erp-card">
                    <div class="erp-card-header"><span>GST Tax Rate Masters</span></div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Slab Name</th><th>GST %</th><th>CGST %</th><th>SGST %</th><th>IGST %</th><th>Effective From</th></tr></thead>
                            <tbody>
                            <?php foreach ($taxRates as $tr): ?>
                                <tr>
                                    <td class="fw-medium"><?= View::e($tr['name']) ?></td>
                                    <td class="fw-bold"><?= View::e($tr['rate_percent']) ?>%</td>
                                    <td><?= View::e($tr['cgst_percent']) ?>%</td>
                                    <td><?= View::e($tr['sgst_percent']) ?>%</td>
                                    <td><?= View::e($tr['igst_percent']) ?>%</td>
                                    <td class="small text-muted"><?= View::formatDate($tr['effective_from']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php if ($canManage): ?>
            <div class="col-lg-4">
                <div class="erp-card p-3">
                    <h3 class="h6 fw-bold mb-3">Add GST Rate Slab</h3>
                    <form method="POST" action="<?= View::url('/catalog/tax-rates') ?>">
                        <?= Csrf::field() ?>
                        <div class="mb-2"><label class="form-label small">Slab Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. GST 3%" required></div>
                        <div class="mb-2"><label class="form-label small">Total GST % *</label><input type="number" step="0.01" min="0" max="40" name="rate_percent" class="form-control form-control-sm" required></div>
                        <div class="mb-3"><label class="form-label small">Effective From *</label><input type="date" name="effective_from" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Add GST Slab</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Price Lists -->
    <div class="tab-pane fade" id="tabPriceLists">
        <div class="erp-card">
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
                            <td><?= (int) $pl['is_default'] === 1 ? '<span class="badge text-bg-primary">Default</span>' : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
