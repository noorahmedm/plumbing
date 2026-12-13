<?php
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 fw-bold mb-0">Record Purchase Bill</h2>
    <a href="<?= View::url('/purchases') ?>" class="btn btn-outline-secondary btn-sm">Back to Purchases</a>
</div>

<form method="POST" action="<?= View::url('/purchases') ?>" class="needs-validation" novalidate>
    <?= Csrf::field() ?>

    <div class="erp-card p-4 mb-4">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-medium">Supplier *</label>
                <select name="supplier_id" class="form-select form-select-sm" required>
                    <option value="">Select Supplier</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int) $s['id'] ?>"><?= View::e($s['name'] . ' (' . $s['state_code'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">Receiving Warehouse *</label>
                <select name="warehouse_id" class="form-select form-select-sm" required>
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">Supplier Invoice No.</label>
                <input type="text" name="supplier_invoice_no" class="form-control form-control-sm" placeholder="e.g. SUP-2026-091">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-medium">Purchase Date *</label>
                <input type="date" name="purchase_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required>
            </div>
        </div>
    </div>

    <div class="erp-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="h6 fw-bold mb-0">Purchase Line Items</h3>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addPurItemBtn">+ Add Line Item</button>
        </div>

        <div id="purchaseItemsBox">
            <div class="row g-2 mb-2 align-items-end purchase-item-row">
                <div class="col-md-4">
                    <label class="form-label small">Product Variant *</label>
                    <select name="items[0][variant_id]" class="form-select form-select-sm" required>
                        <?php foreach ($variants as $v): ?>
                            <option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku'] . ' (Base: ' . $v['base_unit_code'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Unit *</label>
                    <select name="items[0][unit_id]" class="form-select form-select-sm" required>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Qty *</label>
                    <input type="number" step="0.0001" min="0.0001" name="items[0][qty]" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Rate per Unit ₹ *</label>
                    <input type="number" step="0.01" min="0" name="items[0][unit_price]" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Line Discount ₹</label>
                    <input type="number" step="0.01" min="0" name="items[0][discount_amount]" class="form-control form-control-sm" value="0.00">
                </div>
            </div>
        </div>
    </div>

    <div class="erp-card p-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label small">Freight Charges ₹</label>
                <input type="number" step="0.01" min="0" name="freight_charges" class="form-control form-control-sm" value="0.00">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Other Charges ₹</label>
                <input type="number" step="0.01" min="0" name="other_charges" class="form-control form-control-sm" value="0.00">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Paid Now ₹</label>
                <input type="number" step="0.01" min="0" name="paid_amount" class="form-control form-control-sm" value="0.00">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Payment Mode</label>
                <select name="payment_mode" class="form-select form-select-sm">
                    <option value="cash">Cash</option>
                    <option value="bank">Bank</option>
                    <option value="upi">UPI</option>
                    <option value="neft">NEFT</option>
                </select>
            </div>
            <div class="col-md-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_gst" value="1" id="chkPurGst" checked>
                    <label class="form-check-label small" for="chkPurGst">GST Tax Bill</label>
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100 py-2 fw-semibold">Post Purchase</button>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    let idx = 1;
    const varOpts = `<?php foreach ($variants as $v): ?><option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku'] . ' (Base: ' . $v['base_unit_code'] . ')') ?></option><?php endforeach; ?>`;
    const unitOpts = `<?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option><?php endforeach; ?>`;
    document.getElementById('addPurItemBtn')?.addEventListener('click', () => {
        const i = idx++;
        const row = `
            <div class="row g-2 mb-2 align-items-end purchase-item-row">
                <div class="col-md-4"><select name="items[${i}][variant_id]" class="form-select form-select-sm" required>${varOpts}</select></div>
                <div class="col-md-2"><select name="items[${i}][unit_id]" class="form-select form-select-sm" required>${unitOpts}</select></div>
                <div class="col-md-2"><input type="number" step="0.0001" min="0.0001" name="items[${i}][qty]" class="form-control form-control-sm" required></div>
                <div class="col-md-2"><input type="number" step="0.01" min="0" name="items[${i}][unit_price]" class="form-control form-control-sm" required></div>
                <div class="col-md-2"><input type="number" step="0.01" min="0" name="items[${i}][discount_amount]" class="form-control form-control-sm" value="0.00"></div>
            </div>`;
        document.getElementById('purchaseItemsBox').insertAdjacentHTML('beforeend', row);
    });
});
</script>
