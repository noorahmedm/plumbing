<?php
use App\Core\Auth;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= View::e($product['name']) ?></h2>
        <div class="small text-muted">
            <span class="me-3"><strong>Category:</strong> <?= View::e($product['category_name']) ?></span>
            <span class="me-3"><strong>Brand:</strong> <?= View::e($product['brand_name'] ?? 'Generic') ?></span>
            <span class="me-3"><strong>HSN:</strong> <?= View::e($product['hsn_code'] ?? '-') ?></span>
            <span><strong>GST:</strong> <?= View::e($product['tax_name']) ?></span>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= View::url('/products') ?>" class="btn btn-outline-secondary btn-sm">Back to Catalog</a>
        <?php if (Auth::can('products.manage')): ?>
            <a href="<?= View::url('/products/' . (int) $product['id'] . '/edit') ?>" class="btn btn-primary btn-sm">Edit Product</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="erp-card mb-4">
            <div class="erp-card-header"><span>Variants, Barcodes &amp; Price Tiers (Per <?= View::e($product['base_unit_code']) ?>)</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>SKU &amp; Variant</th>
                            <th>Barcode</th>
                            <th>Purchase / Cost</th>
                            <th>MRP</th>
                            <th>Retail</th>
                            <th>Wholesale</th>
                            <th>Min Sell</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($product['variants'] as $v): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= View::e($v['variant_name']) ?></div>
                                <div class="small text-muted font-monospace"><?= View::e($v['sku']) ?></div>
                            </td>
                            <td class="small font-monospace"><?= View::e($v['barcodes'][0]['barcode'] ?? '-') ?></td>
                            <td class="small"><?= View::formatInr($v['purchase_price']) ?> / <?= View::formatInr($v['landed_cost']) ?></td>
                            <td class="small"><?= View::formatInr($v['mrp']) ?></td>
                            <td class="fw-bold text-primary"><?= View::formatInr($v['retail_price']) ?></td>
                            <td class="small fw-medium"><?= View::formatInr($v['wholesale_price']) ?></td>
                            <td class="small text-muted"><?= View::formatInr($v['min_selling_price']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Product-Specific Unit Conversions (Base: <?= View::e($product['base_unit_code']) ?>)</h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Unit</th><th>1 Unit Equals</th><th>1 <?= View::e($product['base_unit_code']) ?> Equals</th></tr></thead>
                    <tbody>
                    <?php foreach ($conversionMatrix as $cm): ?>
                        <tr>
                            <td class="fw-bold font-monospace"><?= View::e($cm['unit_code']) ?> (<?= View::e($cm['unit_name']) ?>)</td>
                            <td><?= View::e($cm['factor_to_base']) ?> <?= View::e($product['base_unit_code']) ?></td>
                            <td><?= View::e($cm['one_base_equals']) ?> <?= View::e($cm['unit_code']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="erp-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Technical Specs</h3>
            <dl class="row small mb-0">
                <dt class="col-5 text-muted">Material</dt><dd class="col-7"><?= View::e($product['material'] ?? '-') ?></dd>
                <dt class="col-5 text-muted">Grade</dt><dd class="col-7"><?= View::e($product['grade'] ?? '-') ?></dd>
                <dt class="col-5 text-muted">Pressure Rating</dt><dd class="col-7"><?= View::e($product['pressure_rating'] ?? '-') ?></dd>
                <dt class="col-5 text-muted">Std Length</dt><dd class="col-7"><?= View::e($product['standard_length'] ?? '-') ?> <?= View::e($product['base_unit_code']) ?></dd>
                <dt class="col-5 text-muted">Cuttable Pipe</dt><dd class="col-7"><?= (int) $product['is_cuttable_pipe'] === 1 ? 'Yes' : 'No' ?></dd>
                <dt class="col-5 text-muted">Pricing Mode</dt><dd class="col-7"><?= (int) $product['tax_inclusive'] === 1 ? 'Tax Inclusive' : 'Tax Exclusive' ?></dd>
            </dl>
        </div>

        <?php if ($gstPreview): ?>
        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">GST Tax Breakdown (1 <?= View::e($product['base_unit_code']) ?> Retail)</h3>
            <div class="d-flex justify-content-between small mb-1"><span>Taxable Value</span><span><?= View::formatInr($gstPreview['taxable_value']) ?></span></div>
            <div class="d-flex justify-content-between small mb-1"><span>CGST (<?= View::e($gstPreview['cgst_rate']) ?>%)</span><span><?= View::formatInr($gstPreview['cgst_amount']) ?></span></div>
            <div class="d-flex justify-content-between small mb-2"><span>SGST (<?= View::e($gstPreview['sgst_rate']) ?>%)</span><span><?= View::formatInr($gstPreview['sgst_amount']) ?></span></div>
            <div class="d-flex justify-content-between fw-bold border-top pt-2"><span>Invoice Total</span><span><?= View::formatInr($gstPreview['line_total']) ?></span></div>
        </div>
        <?php endif; ?>
    </div>
</div>
