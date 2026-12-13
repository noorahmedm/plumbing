<?php
use App\Core\Csrf;
use App\Core\View;

$isEdit = $product !== null;
$categories = $masters['categories'] ?? [];
$brands = $masters['brands'] ?? [];
$units = $masters['units'] ?? [];
$taxRates = $masters['tax_rates'] ?? [];

$variants = $isEdit ? ($product['variants'] ?? []) : [[
    'id' => '',
    'sku' => '',
    'variant_name' => 'Standard',
    'size' => '',
    'diameter' => '',
    'color' => '',
    'barcode' => '',
    'purchase_price' => '0.00',
    'landed_cost' => '0.00',
    'mrp' => '0.00',
    'retail_price' => '0.00',
    'wholesale_price' => '0.00',
    'min_selling_price' => '0.00',
    'reorder_level' => '10.0000',
]];

$unitConversions = [];
if ($isEdit && !empty($product['units'])) {
    foreach ($product['units'] as $pu) {
        if ((int) $pu['unit_id'] !== (int) $product['base_unit_id']) {
            $unitConversions[] = $pu;
        }
    }
}
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 fw-bold mb-0"><?= View::e($title) ?></h2>
    <a href="<?= View::url('/products') ?>" class="btn btn-outline-secondary btn-sm">Back to Catalog</a>
</div>

<form method="POST" action="<?= View::url($actionUrl) ?>" enctype="multipart/form-data" class="needs-validation" novalidate>
    <?= Csrf::field() ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="erp-card p-4 mb-4">
                <h3 class="h6 fw-bold mb-3">General Specifications</h3>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Product Name *</label>
                        <input type="text" name="name" class="form-control" value="<?= View::e($product['name'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">HSN Code</label>
                        <input type="text" name="hsn_code" class="form-control font-monospace" value="<?= View::e($product['hsn_code'] ?? '') ?>" placeholder="e.g. 39172390">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Category *</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= (int) ($product['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= View::e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Brand</label>
                        <select name="brand_id" class="form-select">
                            <option value="">Generic / Unbranded</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" <?= (int) ($product['brand_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>>
                                    <?= View::e($b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">GST Slab *</label>
                        <select name="tax_rate_id" class="form-select" required>
                            <?php foreach ($taxRates as $tr): ?>
                                <option value="<?= (int) $tr['id'] ?>" <?= (int) ($product['tax_rate_id'] ?? 4) === (int) $tr['id'] ? 'selected' : '' ?>>
                                    <?= View::e($tr['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Model</label>
                        <input type="text" name="model" class="form-control" value="<?= View::e($product['model'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Material</label>
                        <input type="text" name="material" class="form-control" value="<?= View::e($product['material'] ?? '') ?>" placeholder="CPVC / Brass">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Grade</label>
                        <input type="text" name="grade" class="form-control" value="<?= View::e($product['grade'] ?? '') ?>" placeholder="SDR-11">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Pressure Rating</label>
                        <input type="text" name="pressure_rating" class="form-control" value="<?= View::e($product['pressure_rating'] ?? '') ?>" placeholder="PN 25">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?= View::e($product['description'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Variants & Multi-tier Pricing -->
            <div class="erp-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="h6 fw-bold mb-0">Product Variants, Barcodes &amp; Price Levels</h3>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addVariantRowBtn">
                        <i class="bi bi-plus-lg me-1"></i> Add Variant
                    </button>
                </div>

                <div id="variantsContainer">
                    <?php foreach ($variants as $idx => $v): ?>
                        <?php $primaryBarcode = $v['barcodes'][0]['barcode'] ?? ($v['barcode'] ?? ''); ?>
                        <div class="border rounded p-3 mb-3 variant-row bg-light-subtle">
                            <input type="hidden" name="variants[<?= $idx ?>][id]" value="<?= View::e($v['id'] ?? '') ?>">
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <label class="form-label small">SKU *</label>
                                    <input type="text" name="variants[<?= $idx ?>][sku]" class="form-control form-control-sm text-uppercase" value="<?= View::e($v['sku']) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">Variant Name *</label>
                                    <input type="text" name="variants[<?= $idx ?>][variant_name]" class="form-control form-control-sm" value="<?= View::e($v['variant_name']) ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small">Barcode</label>
                                    <input type="text" name="variants[<?= $idx ?>][barcode]" class="form-control form-control-sm font-monospace" value="<?= View::e($primaryBarcode) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Size / Dia</label>
                                    <input type="text" name="variants[<?= $idx ?>][size]" class="form-control form-control-sm" value="<?= View::e($v['size'] ?? '') ?>" placeholder="20mm">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Purchase ₹</label>
                                    <input type="number" step="0.01" min="0" name="variants[<?= $idx ?>][purchase_price]" class="form-control form-control-sm" value="<?= View::e($v['purchase_price']) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">MRP ₹</label>
                                    <input type="number" step="0.01" min="0" name="variants[<?= $idx ?>][mrp]" class="form-control form-control-sm" value="<?= View::e($v['mrp']) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Retail ₹ *</label>
                                    <input type="number" step="0.01" min="0" name="variants[<?= $idx ?>][retail_price]" class="form-control form-control-sm" value="<?= View::e($v['retail_price']) ?>" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Wholesale ₹</label>
                                    <input type="number" step="0.01" min="0" name="variants[<?= $idx ?>][wholesale_price]" class="form-control form-control-sm" value="<?= View::e($v['wholesale_price']) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Min Sell ₹</label>
                                    <input type="number" step="0.01" min="0" name="variants[<?= $idx ?>][min_selling_price]" class="form-control form-control-sm" value="<?= View::e($v['min_selling_price']) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Reorder Lvl</label>
                                    <input type="number" step="0.0001" min="0" name="variants[<?= $idx ?>][reorder_level]" class="form-control form-control-sm" value="<?= View::e($v['reorder_level']) ?>">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right Sidebar: Units, Pipe Length, Image -->
        <div class="col-lg-4">
            <div class="erp-card p-4 mb-4">
                <h3 class="h6 fw-bold mb-3">Inventory Unit &amp; Pipe Conversion</h3>
                <div class="mb-3">
                    <label class="form-label">Base Inventory Unit *</label>
                    <select name="base_unit_id" class="form-select" required>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= (int) $u['id'] ?>" <?= (int) ($product['base_unit_id'] ?? 1) === (int) $u['id'] ? 'selected' : '' ?>>
                                <?= View::e($u['code'] . ' - ' . $u['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">All stock balances are stored in this base unit (e.g. MTR for pipes, PCS for fittings).</div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Standard Pipe Length (in Base Unit)</label>
                    <input type="number" step="0.0001" min="0" name="standard_length" class="form-control" value="<?= View::e($product['standard_length'] ?? '') ?>" placeholder="e.g. 3.0000 or 6.0000">
                </div>

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_cuttable_pipe" value="1" id="swCut" <?= !empty($product['is_cuttable_pipe']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="swCut">Cut-length Pipe Tracking</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="tax_inclusive" value="1" id="swTaxInc" <?= !empty($product['tax_inclusive']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="swTaxInc">Prices are GST Inclusive</label>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="track_inventory" value="1" id="swTrack" <?= !isset($product['track_inventory']) || !empty($product['track_inventory']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="swTrack">Track Stock Movements</label>
                </div>

                <hr>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold">Alternate Unit Conversions</span>
                    <button type="button" class="btn btn-xs btn-outline-primary btn-sm py-0 px-2" id="addConversionBtn">+ Add</button>
                </div>
                <div class="small text-muted mb-2">Example: <code>1 PCS = 3.000000 MTR</code></div>

                <div id="conversionsContainer">
                    <?php foreach ($unitConversions as $cIdx => $conv): ?>
                        <div class="row g-2 mb-2 conversion-row">
                            <div class="col-5">
                                <select name="unit_conversions[<?= $cIdx ?>][unit_id]" class="form-select form-select-sm">
                                    <?php foreach ($units as $u): ?>
                                        <option value="<?= (int) $u['id'] ?>" <?= (int) $conv['unit_id'] === (int) $u['id'] ? 'selected' : '' ?>>
                                            <?= View::e($u['code']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-7">
                                <input type="number" step="0.000001" min="0.000001" name="unit_conversions[<?= $cIdx ?>][conversion_factor]"
                                       class="form-control form-control-sm" value="<?= View::e($conv['conversion_factor']) ?>" placeholder="Factor to Base">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="erp-card p-4 mb-4">
                <h3 class="h6 fw-bold mb-2">Product Image</h3>
                <input type="file" name="image" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="bi bi-check2-circle me-1"></i> <?= $isEdit ? 'Update Product' : 'Save Product' ?>
            </button>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    let variantIndex = <?= count($variants) ?>;
    document.getElementById('addVariantRowBtn')?.addEventListener('click', () => {
        const idx = variantIndex++;
        const html = `
            <div class="border rounded p-3 mb-3 variant-row bg-light-subtle">
                <div class="row g-2">
                    <div class="col-md-3"><label class="form-label small">SKU *</label><input type="text" name="variants[${idx}][sku]" class="form-control form-control-sm text-uppercase" required></div>
                    <div class="col-md-4"><label class="form-label small">Variant Name *</label><input type="text" name="variants[${idx}][variant_name]" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small">Barcode</label><input type="text" name="variants[${idx}][barcode]" class="form-control form-control-sm font-monospace"></div>
                    <div class="col-md-2"><label class="form-label small">Size / Dia</label><input type="text" name="variants[${idx}][size]" class="form-control form-control-sm"></div>
                    <div class="col-md-2"><label class="form-label small">Purchase ₹</label><input type="number" step="0.01" min="0" name="variants[${idx}][purchase_price]" class="form-control form-control-sm" value="0.00"></div>
                    <div class="col-md-2"><label class="form-label small">MRP ₹</label><input type="number" step="0.01" min="0" name="variants[${idx}][mrp]" class="form-control form-control-sm" value="0.00"></div>
                    <div class="col-md-2"><label class="form-label small">Retail ₹ *</label><input type="number" step="0.01" min="0" name="variants[${idx}][retail_price]" class="form-control form-control-sm" value="0.00" required></div>
                    <div class="col-md-2"><label class="form-label small">Wholesale ₹</label><input type="number" step="0.01" min="0" name="variants[${idx}][wholesale_price]" class="form-control form-control-sm" value="0.00"></div>
                    <div class="col-md-2"><label class="form-label small">Min Sell ₹</label><input type="number" step="0.01" min="0" name="variants[${idx}][min_selling_price]" class="form-control form-control-sm" value="0.00"></div>
                    <div class="col-md-2"><label class="form-label small">Reorder Lvl</label><input type="number" step="0.0001" min="0" name="variants[${idx}][reorder_level]" class="form-control form-control-sm" value="10.0000"></div>
                </div>
            </div>`;
        document.getElementById('variantsContainer').insertAdjacentHTML('beforeend', html);
    });

    let convIndex = <?= count($unitConversions) ?>;
    const unitOptions = `<?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option><?php endforeach; ?>`;
    document.getElementById('addConversionBtn')?.addEventListener('click', () => {
        const idx = convIndex++;
        const html = `
            <div class="row g-2 mb-2 conversion-row">
                <div class="col-5"><select name="unit_conversions[${idx}][unit_id]" class="form-select form-select-sm">${unitOptions}</select></div>
                <div class="col-7"><input type="number" step="0.000001" min="0.000001" name="unit_conversions[${idx}][conversion_factor]" class="form-control form-control-sm" placeholder="Factor to Base"></div>
            </div>`;
        document.getElementById('conversionsContainer').insertAdjacentHTML('beforeend', html);
    });
});
</script>
