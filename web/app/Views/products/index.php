<?php
use App\Core\Auth;
use App\Core\View;

$items = $pagination['items'] ?? [];
$canManage = Auth::can('products.manage');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Product Catalog</h2>
        <p class="text-muted small mb-0">Showing <?= count($items) ?> of <?= (int) ($pagination['total'] ?? 0) ?> plumbing products &amp; pipe SKUs.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= View::url('/catalog/masters') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-tags me-1"></i> Masters &amp; Units
        </a>
        <?php if ($canManage): ?>
            <a href="<?= View::url('/products/create') ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Add Product
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/products') ?>" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Search Name / SKU / Barcode / HSN</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= View::e($filters['q'] ?? '') ?>" placeholder="e.g. Astral, CPVC, 8901234...">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Category</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>>
                        <?= View::e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Brand</label>
            <select name="brand_id" class="form-select form-select-sm">
                <option value="">All Brands</option>
                <?php foreach ($brands as $b): ?>
                    <option value="<?= (int) $b['id'] ?>" <?= (string) ($filters['brand_id'] ?? '') === (string) $b['id'] ? 'selected' : '' ?>>
                        <?= View::e($b['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Type</label>
            <select name="is_cuttable_pipe" class="form-select form-select-sm">
                <option value="">All Items</option>
                <option value="1" <?= ($filters['is_cuttable_pipe'] ?? '') === '1' ? 'selected' : '' ?>>Cuttable Pipes</option>
                <option value="0" <?= ($filters['is_cuttable_pipe'] ?? '') === '0' ? 'selected' : '' ?>>Piece / Fittings</option>
            </select>
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-search"></i></button>
            <a href="<?= View::url('/products') ?>" class="btn btn-light border btn-sm" title="Reset"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Product &amp; SKU</th>
                    <th>Category / Brand</th>
                    <th>Base Unit</th>
                    <th>GST / HSN</th>
                    <th>Retail / Wholesale</th>
                    <th>Variants</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="7" class="text-center text-muted py-5">No products match your search criteria.</td></tr>
            <?php else: ?>
                <?php foreach ($items as $p): ?>
                    <tr>
                        <td>
                            <a href="<?= View::url('/products/' . (int) $p['id']) ?>" class="fw-semibold text-decoration-none">
                                <?= View::e($p['name']) ?>
                            </a>
                            <div class="small text-muted">
                                <span class="font-monospace"><?= View::e($p['primary_sku'] ?? '-') ?></span>
                                <?php if ((int) $p['is_cuttable_pipe'] === 1): ?>
                                    <span class="badge text-bg-info-subtle text-info ms-1">Cuttable Pipe (<?= View::e($p['standard_length'] ?? '-') ?> <?= View::e($p['base_unit_code']) ?>)</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="small">
                            <div><?= View::e($p['category_name']) ?></div>
                            <div class="text-muted"><?= View::e($p['brand_name'] ?? 'Generic') ?></div>
                        </td>
                        <td><span class="badge text-bg-light border font-monospace"><?= View::e($p['base_unit_code']) ?></span></td>
                        <td class="small">
                            <div><?= View::e($p['gst_rate']) ?>% GST</div>
                            <div class="text-muted font-monospace"><?= View::e($p['hsn_code'] ?? '-') ?></div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold"><?= View::formatInr($p['primary_retail_price'] ?? 0) ?></div>
                            <div class="text-muted">WS: <?= View::formatInr($p['primary_wholesale_price'] ?? 0) ?></div>
                        </td>
                        <td><span class="badge text-bg-secondary rounded-pill"><?= (int) $p['variant_count'] ?></span></td>
                        <td class="text-end">
                            <a href="<?= View::url('/products/' . (int) $p['id']) ?>" class="btn btn-sm btn-outline-primary">View</a>
                            <?php if ($canManage): ?>
                                <a href="<?= View::url('/products/' . (int) $p['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
