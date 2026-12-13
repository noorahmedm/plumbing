<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$items = $pagination['items'] ?? [];
$curPage = (int) ($pagination['page'] ?? 1);
$totalPages = max(1, (int) ($pagination['total_pages'] ?? 1));
$canManage = Auth::can('products.manage');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Product Catalog</h2>
        <p class="text-muted small mb-0">Manage plumbing pipes, fittings, valves, sanitaryware, HSN codes, and multi-unit pricing (<span class="tabular-nums"><?= (int) ($pagination['total'] ?? 0) ?></span> total).</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= View::url('/catalog/masters') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-tags me-1"></i> Masters &amp; Units
        </a>
        <?php if ($canManage): ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickAddProductModal">
                <i class="bi bi-plus-lg me-1"></i> Quick Add Product
            </button>
            <a href="<?= View::url('/products/create') ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-sliders me-1"></i> Full Multi-Variant Form
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Server Filter Bar -->
<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/products') ?>" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Search Catalog</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control" value="<?= View::e($filters['q'] ?? '') ?>" placeholder="Name, SKU, Barcode, or HSN...">
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Category</label>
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
            <label class="form-label small fw-semibold mb-1">Brand</label>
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
            <label class="form-label small fw-semibold mb-1">Type</label>
            <select name="is_cuttable_pipe" class="form-select form-select-sm">
                <option value="">All Items</option>
                <option value="1" <?= ($filters['is_cuttable_pipe'] ?? '') === '1' ? 'selected' : '' ?>>Cuttable Pipes</option>
                <option value="0" <?= ($filters['is_cuttable_pipe'] ?? '') === '0' ? 'selected' : '' ?>>Piece / Fittings</option>
            </select>
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100" title="Apply Filters"><i class="bi bi-funnel"></i></button>
            <a href="<?= View::url('/products') ?>" class="btn btn-light border btn-sm" title="Reset Filters"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="erp-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-dt-page-Size="25" data-dt-filter-col="2" data-dt-filter-label="Category">
            <thead class="table-light">
                <tr>
                    <th>SKU / HSN</th>
                    <th>Product &amp; Specs</th>
                    <th>Category</th>
                    <th>GST / Unit</th>
                    <th class="text-end">Retail</th>
                    <th class="text-end">Wholesale</th>
                    <th class="text-center">Variants</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="8" class="text-center text-muted py-5">No products match your search criteria.</td></tr>
            <?php else: ?>
                <?php foreach ($items as $p): ?>
                    <tr>
                        <td>
                            <div class="font-monospace small fw-semibold"><?= View::e($p['primary_sku'] ?? '-') ?></div>
                            <div class="font-monospace small text-muted"><?= View::e($p['hsn_code'] ?? '-') ?></div>
                        </td>
                        <td>
                            <a href="<?= View::url('/products/' . (int) $p['id']) ?>" class="fw-semibold text-decoration-none">
                                <?= View::e($p['name']) ?>
                            </a>
                            <div class="mt-1">
                                <?php if ((int) $p['is_cuttable_pipe'] === 1): ?>
                                    <span class="stitch-pill stitch-pill-accent">Cuttable Pipe &bull; <?= View::e($p['standard_length'] ?? '-') ?> <?= View::e($p['base_unit_code']) ?></span>
                                <?php else: ?>
                                    <span class="stitch-pill stitch-pill-primary">Standard Unit</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="small">
                            <span class="badge text-bg-light border"><?= View::e($p['category_name']) ?></span>
                            <div class="text-muted mt-1"><?= View::e($p['brand_name'] ?? 'Generic') ?></div>
                        </td>
                        <td class="small">
                            <span class="badge text-bg-light border font-monospace"><?= View::e($p['base_unit_code']) ?></span>
                            <div class="text-muted mt-1 tabular-nums">GST <?= View::e($p['gst_rate']) ?>%</div>
                        </td>
                        <td class="text-end fw-semibold tabular-nums"><?= View::formatInr($p['primary_retail_price'] ?? 0) ?></td>
                        <td class="text-end text-muted tabular-nums"><?= View::formatInr($p['primary_wholesale_price'] ?? 0) ?></td>
                        <td class="text-center"><span class="stitch-pill stitch-pill-primary tabular-nums"><?= (int) $p['variant_count'] ?></span></td>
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
    <?php if ($totalPages > 1): ?>
        <div class="px-3 py-2 border-top bg-light d-flex justify-content-between align-items-center">
            <span class="small text-muted tabular-nums">Catalog Page <?= $curPage ?> of <?= $totalPages ?></span>
            <ul class="pagination pagination-sm mb-0">
                <?php for ($pg = 1; $pg <= $totalPages; $pg++): ?>
                    <?php $qs = http_build_query(array_merge($filters ?? [], ['page' => $pg])); ?>
                    <li class="page-item <?= $pg === $curPage ? 'active' : '' ?>">
                        <a class="page-link" href="<?= View::url('/products?' . $qs) ?>"><?= $pg ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?php if ($canManage): ?>
<!-- Single-Screen Quick Add Product Modal -->
<div class="modal fade" id="quickAddProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= View::url('/products') ?>" class="modal-content needs-validation" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="track_inventory" value="1">
            <input type="hidden" name="is_active" value="1">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold"><i class="bi bi-box-seam me-2 text-primary"></i>Quick Add Plumbing Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Product Name *</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Astral CPVC Pipe 25mm" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Category *</label>
                        <select name="category_id" class="form-select form-select-sm" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"><?= View::e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Brand</label>
                        <select name="brand_id" class="form-select form-select-sm">
                            <option value="">Generic / Unbranded</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"><?= View::e($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Base Unit *</label>
                        <select name="base_unit_id" class="form-select form-select-sm" required>
                            <?php foreach ($units ?? [] as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= View::e($u['code'] . ' - ' . $u['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">GST Slab *</label>
                        <select name="tax_rate_id" class="form-select form-select-sm" required>
                            <?php foreach ($taxRates ?? [] as $tr): ?>
                                <option value="<?= (int) $tr['id'] ?>"><?= View::e($tr['name']) ?> (<?= View::e($tr['rate_percent']) ?>%)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">HSN Code</label>
                        <input type="text" name="hsn_code" class="form-control form-control-sm font-monospace" placeholder="39172390">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_cuttable_pipe" value="1" id="quickPipeChk">
                            <label class="form-check-label small" for="quickPipeChk">Cuttable Pipe</label>
                        </div>
                    </div>
                    <div class="col-12"><hr class="my-1"><div class="small fw-semibold text-muted">Primary Variant &amp; Pricing</div></div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">SKU *</label>
                        <input type="text" name="variants[0][sku]" class="form-control form-control-sm text-uppercase font-monospace" placeholder="AST-CPVC-25" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Variant Name *</label>
                        <input type="text" name="variants[0][variant_name]" class="form-control form-control-sm" placeholder="25mm Standard (3m)" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Barcode</label>
                        <input type="text" name="variants[0][barcode]" class="form-control form-control-sm font-monospace">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Purchase Price ₹ *</label>
                        <input type="number" step="0.01" min="0" name="variants[0][purchase_price]" class="form-control form-control-sm" value="0.00" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">MRP ₹ *</label>
                        <input type="number" step="0.01" min="0" name="variants[0][mrp]" class="form-control form-control-sm" value="0.00" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Retail Price ₹ *</label>
                        <input type="number" step="0.01" min="0" name="variants[0][retail_price]" class="form-control form-control-sm" value="0.00" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Wholesale Price ₹ *</label>
                        <input type="number" step="0.01" min="0" name="variants[0][wholesale_price]" class="form-control form-control-sm" value="0.00" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Create Product</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
