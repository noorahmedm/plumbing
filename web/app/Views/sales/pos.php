<?php
use App\Core\Csrf;
use App\Core\View;

$catalogJson = json_encode($posCatalog, JSON_UNESCAPED_UNICODE);
?>
<form method="POST" action="<?= View::url('/sales') ?>" id="posForm">
    <?= Csrf::field() ?>
    <div class="row g-3">
        <!-- Left: Product Search & Barcode Scan -->
        <div class="col-lg-5">
            <div class="erp-card p-3 h-100">
                <div class="input-group mb-3">
                    <span class="input-group-text bg-primary text-white"><i class="bi bi-upc-scan"></i></span>
                    <input type="text" id="posSearchInput" class="form-control" placeholder="Scan barcode or search name / SKU..." autofocus>
                </div>

                <div class="list-group overflow-auto" id="posProductList" style="max-height: 520px;">
                    <?php foreach ($posCatalog as $item): ?>
                        <button type="button" class="list-group-item list-group-item-action pos-product-btn"
                                data-variant-id="<?= (int) $item['variant_id'] ?>"
                                data-search="<?= View::e(strtolower($item['product_name'] . ' ' . $item['variant_name'] . ' ' . $item['sku'] . ' ' . ($item['barcode'] ?? ''))) ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold small"><?= View::e($item['product_name']) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;">
                                        <?= View::e($item['variant_name']) ?> &bull; <span class="font-monospace"><?= View::e($item['sku']) ?></span>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-primary small"><?= View::formatInr($item['retail_price']) ?>/<?= View::e($item['base_unit_code']) ?></div>
                                    <div class="text-muted" style="font-size:0.72rem;">Stock: <?= number_format((float) $item['stock_qty'], 2) ?> <?= View::e($item['base_unit_code']) ?></div>
                                </div>
                            </div>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right: Cart & Billing Controls -->
        <div class="col-lg-7">
            <div class="erp-card p-3 mb-3">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small fw-medium mb-1">Customer *</label>
                        <select name="customer_id" id="posCustomerSelect" class="form-select form-select-sm" required>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" data-state="<?= View::e($c['state_code']) ?>" data-type="<?= View::e($c['customer_type']) ?>">
                                    <?= View::e($c['name']) ?> <?= (float) $c['outstanding_balance'] > 0 ? '(Due: ₹' . number_format((float) $c['outstanding_balance'], 0) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium mb-1">Warehouse *</label>
                        <select name="warehouse_id" class="form-select form-select-sm" required>
                            <?php foreach ($warehouses as $w): ?>
                                <option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium mb-1">Price Tier</label>
                        <select name="price_tier" id="posPriceTier" class="form-select form-select-sm">
                            <option value="retail">Retail</option>
                            <option value="wholesale">Wholesale</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium mb-1">Invoice Date</label>
                        <input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required>
                    </div>
                </div>
            </div>

            <div class="erp-card mb-3">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0" id="posCartTable">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th style="width:95px;">Unit</th>
                                <th style="width:95px;">Qty</th>
                                <th style="width:105px;">Rate ₹</th>
                                <th style="width:85px;">GST%</th>
                                <th class="text-end">Total ₹</th>
                                <th style="width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="posCartBody">
                            <tr id="posEmptyRow"><td colspan="7" class="text-center text-muted py-4">Click a product or scan barcode to add to bill.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="erp-card p-3">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Cash Paid ₹</label>
                        <input type="hidden" name="payments[0][payment_mode]" value="cash">
                        <input type="number" step="0.01" min="0" name="payments[0][amount]" id="posPayCash" class="form-control form-control-sm pos-pay-input" value="0.00">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">UPI / Bank Paid ₹</label>
                        <input type="hidden" name="payments[1][payment_mode]" value="upi">
                        <input type="number" step="0.01" min="0" name="payments[1][amount]" id="posPayUpi" class="form-control form-control-sm pos-pay-input" value="0.00">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Bill Disc ₹</label>
                        <input type="number" step="0.01" min="0" name="bill_discount" id="posBillDiscount" class="form-control form-control-sm" value="0.00">
                    </div>
                    <div class="col-md-2">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="is_gst" value="1" id="posIsGst" checked>
                            <label class="form-check-label small" for="posIsGst">GST Bill</label>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm w-100" id="posExactCashBtn">Full Cash</button>
                    </div>
                    <div class="col-md-2 text-end">
                        <div class="small text-muted">Grand Total</div>
                        <div class="h5 fw-bold text-primary mb-0" id="posGrandTotalDisplay">₹ 0.00</div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                    <div class="small text-muted">Balance / Credit Due: <strong id="posCreditDueDisplay" class="text-danger">₹ 0.00</strong></div>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Generate Invoice
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const catalog = <?= $catalogJson ?>;
    const byId = {};
    const byBarcode = {};
    catalog.forEach(item => {
        byId[item.variant_id] = item;
        if (item.barcode) byBarcode[item.barcode] = item;
    });

    const searchInput = document.getElementById('posSearchInput');
    const cartBody = document.getElementById('posCartBody');
    const emptyRow = document.getElementById('posEmptyRow');
    const tierSelect = document.getElementById('posPriceTier');
    const isGstCheck = document.getElementById('posIsGst');
    const billDiscInput = document.getElementById('posBillDiscount');
    let rowIdx = 0;

    function addToCart(item) {
        if (!item) return;
        emptyRow.style.display = 'none';
        const idx = rowIdx++;
        const tier = tierSelect.value;
        const basePrice = tier === 'wholesale' ? parseFloat(item.wholesale_price) : parseFloat(item.retail_price);

        const unitOptions = item.units.map(u =>
            `<option value="${u.unit_id}" data-factor="${u.conversion_factor}">${u.unit_code}</option>`
        ).join('');

        const tr = document.createElement('tr');
        tr.className = 'pos-cart-row';
        tr.dataset.baseRetail = item.retail_price;
        tr.dataset.baseWholesale = item.wholesale_price;
        tr.dataset.gstRate = item.gst_rate;
        tr.dataset.taxInclusive = item.tax_inclusive;

        tr.innerHTML = `
            <td>
                <div class="small fw-semibold">${item.product_name}</div>
                <div class="text-muted" style="font-size:0.72rem;">${item.sku}</div>
                <input type="hidden" name="items[${idx}][variant_id]" value="${item.variant_id}">
            </td>
            <td><select name="items[${idx}][unit_id]" class="form-select form-select-sm pos-unit-sel">${unitOptions}</select></td>
            <td><input type="number" step="0.0001" min="0.0001" name="items[${idx}][qty]" class="form-control form-control-sm pos-qty-inp" value="1"></td>
            <td><input type="number" step="0.01" min="0" name="items[${idx}][unit_price]" class="form-control form-control-sm pos-price-inp" value="${basePrice.toFixed(2)}"></td>
            <td class="small text-muted">${item.gst_rate}%</td>
            <td class="text-end fw-semibold small pos-line-total">0.00</td>
            <td><button type="button" class="btn btn-sm btn-link text-danger p-0 pos-remove-btn"><i class="bi bi-trash"></i></button></td>
        `;
        cartBody.appendChild(tr);

        tr.querySelector('.pos-unit-sel').addEventListener('change', () => {
            const sel = tr.querySelector('.pos-unit-sel');
            const factor = parseFloat(sel.options[sel.selectedIndex].dataset.factor || '1');
            const bp = tierSelect.value === 'wholesale' ? parseFloat(tr.dataset.baseWholesale) : parseFloat(tr.dataset.baseRetail);
            tr.querySelector('.pos-price-inp').value = (bp * factor).toFixed(2);
            recalcTotals();
        });
        tr.querySelector('.pos-qty-inp').addEventListener('input', recalcTotals);
        tr.querySelector('.pos-price-inp').addEventListener('input', recalcTotals);
        tr.querySelector('.pos-remove-btn').addEventListener('click', () => {
            tr.remove();
            if (!cartBody.querySelector('.pos-cart-row')) emptyRow.style.display = '';
            recalcTotals();
        });
        recalcTotals();
    }

    function recalcTotals() {
        let grand = 0;
        const gstOn = isGstCheck.checked;
        cartBody.querySelectorAll('.pos-cart-row').forEach(tr => {
            const qty = parseFloat(tr.querySelector('.pos-qty-inp').value || '0');
            const price = parseFloat(tr.querySelector('.pos-price-inp').value || '0');
            const gst = gstOn ? parseFloat(tr.dataset.gstRate || '0') : 0;
            const inc = tr.dataset.taxInclusive === '1';
            const net = qty * price;
            const total = inc ? net : net * (1 + gst / 100);
            tr.querySelector('.pos-line-total').textContent = total.toFixed(2);
            grand += total;
        });
        const disc = parseFloat(billDiscInput.value || '0');
        const netGrand = Math.max(0, Math.round(grand - disc));
        document.getElementById('posGrandTotalDisplay').textContent = '₹ ' + netGrand.toLocaleString('en-IN', {minimumFractionDigits: 2});

        const cash = parseFloat(document.getElementById('posPayCash').value || '0');
        const upi = parseFloat(document.getElementById('posPayUpi').value || '0');
        const due = Math.max(0, netGrand - cash - upi);
        document.getElementById('posCreditDueDisplay').textContent = '₹ ' + due.toLocaleString('en-IN', {minimumFractionDigits: 2});
    }

    document.querySelectorAll('.pos-product-btn').forEach(btn => {
        btn.addEventListener('click', () => addToCart(byId[btn.dataset.variantId]));
    });

    searchInput?.addEventListener('input', () => {
        const q = searchInput.value.trim().toLowerCase();
        if (byBarcode[searchInput.value.trim()]) {
            addToCart(byBarcode[searchInput.value.trim()]);
            searchInput.value = '';
            return;
        }
        document.querySelectorAll('.pos-product-btn').forEach(btn => {
            btn.style.display = btn.dataset.search.includes(q) ? '' : 'none';
        });
    });

    document.getElementById('posExactCashBtn')?.addEventListener('click', () => {
        recalcTotals();
        const txt = document.getElementById('posGrandTotalDisplay').textContent.replace(/[^0-9.]/g, '');
        document.getElementById('posPayCash').value = parseFloat(txt || '0').toFixed(2);
        document.getElementById('posPayUpi').value = '0.00';
        recalcTotals();
    });

    [isGstCheck, billDiscInput, ...document.querySelectorAll('.pos-pay-input')].forEach(el => {
        el?.addEventListener('input', recalcTotals);
        el?.addEventListener('change', recalcTotals);
    });
});
</script>
