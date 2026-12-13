<?php
use App\Core\Csrf;
use App\Core\View;

$catalogJson = json_encode($posCatalog, JSON_UNESCAPED_UNICODE);
?>
<form method="POST" action="<?= View::url('/sales') ?>" id="posForm">
    <?= Csrf::field() ?>
    <div class="row g-3 align-items-start">
        <!-- Left (7 cols on XL): Terminal Bar, Barcode Search & 3-Column Product Quick-Add Grid -->
        <div class="col-xl-7">
            <div class="erp-card p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <h2 class="h5 fw-bold mb-0">Counter POS Terminal #1</h2>
                        <span class="stitch-pill stitch-pill-success">Online</span>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Price Tier">
                        <button type="button" class="btn btn-primary pos-tier-btn" data-tier="retail">Retail</button>
                        <button type="button" class="btn btn-outline-secondary pos-tier-btn" data-tier="wholesale">Wholesale</button>
                    </div>
                </div>
                <div class="input-group">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-upc-scan"></i></span>
                    <input type="text" id="posSearchInput" class="form-control" placeholder="Scan barcode or search product name / SKU (F2)..." autofocus>
                    <button type="button" class="btn btn-outline-primary" id="posCameraScanBtn" title="Camera Barcode Scan">
                        <i class="bi bi-camera"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary d-none d-md-inline-flex" id="posFocusSearchBtn" title="Focus search (F2)">
                        <i class="bi bi-keyboard me-1"></i>F2
                    </button>
                </div>
            </div>

            <div class="row g-2 overflow-auto" id="posProductList" style="max-height: 620px;">
                <?php foreach ($posCatalog as $item): ?>
                    <?php $isLow = (float) $item['stock_qty'] <= 5; ?>
                    <div class="col-sm-6 col-md-4 pos-product-wrap"
                         data-search="<?= View::e(strtolower($item['product_name'] . ' ' . $item['variant_name'] . ' ' . $item['sku'] . ' ' . ($item['barcode'] ?? ''))) ?>">
                        <button type="button" class="pos-grid-card pos-product-btn" data-variant-id="<?= (int) $item['variant_id'] ?>">
                            <div class="w-100">
                                <div class="d-flex justify-content-between align-items-start gap-1 mb-1">
                                    <span class="fw-semibold small lh-sm text-dark"><?= View::e($item['product_name']) ?></span>
                                    <span class="badge text-bg-light border font-monospace" style="font-size:0.65rem;"><?= View::e($item['base_unit_code']) ?></span>
                                </div>
                                <div class="text-muted font-monospace mb-1" style="font-size:0.7rem;"><?= View::e($item['variant_name']) ?> &bull; <?= View::e($item['sku']) ?></div>
                                <div class="small <?= $isLow ? 'text-danger fw-medium' : 'text-muted' ?>" style="font-size:0.72rem;">
                                    Stock: <span class="tabular-nums"><?= number_format((float) $item['stock_qty'], 2) ?> <?= View::e($item['base_unit_code']) ?></span> &bull; GST <?= View::e($item['gst_rate']) ?>%
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center w-100 pt-2 mt-2 border-top">
                                <span class="fw-bold tabular-nums pos-card-price" style="color:#17365D;"
                                      data-retail="<?= View::e($item['retail_price']) ?>"
                                      data-wholesale="<?= View::e($item['wholesale_price']) ?>">
                                    <?= View::formatInr($item['retail_price']) ?>
                                </span>
                                <span class="small fw-semibold text-primary">+ Add</span>
                            </div>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Right (5 cols on XL): Customer Selector, Live Cart & GST Totals -->
        <div class="col-xl-5">
            <div class="erp-card overflow-hidden">
                <div class="p-3 border-bottom bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-semibold text-muted">BILLING DETAILS</span>
                        <a href="<?= View::url('/customers') ?>" class="small fw-medium text-decoration-none">+ New Customer</a>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-medium mb-1">Customer *</label>
                            <select name="customer_id" id="posCustomerSelect" class="form-select form-select-sm" required>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" data-state="<?= View::e($c['state_code']) ?>" data-type="<?= View::e($c['customer_type']) ?>">
                                        <?= View::e($c['name']) ?> <?= (float) $c['outstanding_balance'] > 0 ? '(Due: ₹' . number_format((float) $c['outstanding_balance'], 0) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium mb-1">Warehouse *</label>
                            <select name="warehouse_id" class="form-select form-select-sm" required>
                                <?php foreach ($warehouses as $w): ?>
                                    <option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium mb-1">Price Tier</label>
                            <select name="price_tier" id="posPriceTier" class="form-select form-select-sm">
                                <option value="retail">Retail</option>
                                <option value="wholesale">Wholesale</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium mb-1">Invoice Date</label>
                            <input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required>
                        </div>
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 290px; overflow-y: auto;">
                    <table class="table table-sm align-middle mb-0" id="posCartTable" data-no-dt="true">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th style="width:82px;">Unit</th>
                                <th style="width:76px;">Qty</th>
                                <th style="width:88px;">Rate ₹</th>
                                <th class="text-end">Total ₹</th>
                                <th style="width:28px;"></th>
                            </tr>
                        </thead>
                        <tbody id="posCartBody">
                            <tr id="posEmptyRow"><td colspan="6" class="text-center text-muted py-4">Click a product card or scan a barcode to add items.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light border-top border-bottom">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Estimated Taxable + GST</span>
                        <span class="tabular-nums text-dark" id="posSubtotalDisplay">₹ 0.00</span>
                    </div>
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_gst" value="1" id="posIsGst" checked>
                                <label class="form-check-label small fw-medium" for="posIsGst">GST Invoice</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Disc ₹</span>
                                <input type="number" step="0.01" min="0" name="bill_discount" id="posBillDiscount" class="form-control text-end" value="0.00">
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-baseline pt-2 border-top">
                        <span class="fw-bold">Grand Total</span>
                        <span class="h4 fw-bold mb-0 tabular-nums" style="color:#17365D;" id="posGrandTotalDisplay">₹ 0.00</span>
                    </div>
                </div>

                <div class="p-3">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small text-muted mb-1">Cash Paid ₹</label>
                            <input type="hidden" name="payments[0][payment_mode]" value="cash">
                            <input type="number" step="0.01" min="0" name="payments[0][amount]" id="posPayCash" class="form-control form-control-sm pos-pay-input tabular-nums" value="0.00">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted mb-1">UPI / Bank Paid ₹</label>
                            <input type="hidden" name="payments[1][payment_mode]" value="upi">
                            <input type="number" step="0.01" min="0" name="payments[1][amount]" id="posPayUpi" class="form-control form-control-sm pos-pay-input tabular-nums" value="0.00">
                        </div>
                    </div>
                    <div class="d-flex gap-2 mb-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" id="posExactCashBtn">Full Cash</button>
                        <button type="button" class="btn btn-outline-primary btn-sm flex-fill" id="posExactUpiBtn">Full UPI</button>
                        <button type="button" class="btn btn-outline-warning btn-sm flex-fill" id="posCreditBtn">Credit</button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="small text-muted">Credit Due: <strong id="posCreditDueDisplay" class="text-danger tabular-nums">₹ 0.00</strong></div>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Generate Invoice
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Camera Barcode Scanner Modal (PWA Mobile & Desktop Webcam) -->
<div class="modal fade" id="posCameraModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold"><i class="bi bi-upc-scan me-1 text-primary"></i>Scan Product Barcode</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <video id="posCameraVideo" playsinline muted class="w-100 rounded border bg-dark" style="max-height:280px;object-fit:cover;"></video>
                <div id="posCameraStatus" class="small text-muted mt-2">Initializing camera...</div>
            </div>
        </div>
    </div>
</div>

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

    function syncTierButtons(tier) {
        tierSelect.value = tier;
        document.querySelectorAll('.pos-tier-btn').forEach(b => {
            const active = b.dataset.tier === tier;
            b.className = 'btn pos-tier-btn ' + (active ? 'btn-primary' : 'btn-outline-secondary');
        });
        document.querySelectorAll('.pos-card-price').forEach(el => {
            const val = parseFloat(tier === 'wholesale' ? el.dataset.wholesale : el.dataset.retail);
            el.textContent = '₹ ' + val.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        });
    }

    document.querySelectorAll('.pos-tier-btn').forEach(btn => {
        btn.addEventListener('click', () => syncTierButtons(btn.dataset.tier));
    });
    tierSelect.addEventListener('change', () => syncTierButtons(tierSelect.value));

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
                <div class="small fw-semibold lh-sm">${item.product_name}</div>
                <div class="text-muted font-monospace" style="font-size:0.68rem;">${item.sku} &bull; ${item.gst_rate}%</div>
                <input type="hidden" name="items[${idx}][variant_id]" value="${item.variant_id}">
            </td>
            <td><select name="items[${idx}][unit_id]" class="form-select form-select-sm pos-unit-sel">${unitOptions}</select></td>
            <td><input type="number" step="0.0001" min="0.0001" name="items[${idx}][qty]" class="form-control form-control-sm pos-qty-inp tabular-nums" value="1"></td>
            <td><input type="number" step="0.01" min="0" name="items[${idx}][unit_price]" class="form-control form-control-sm pos-price-inp tabular-nums" value="${basePrice.toFixed(2)}"></td>
            <td class="text-end fw-semibold small pos-line-total tabular-nums">0.00</td>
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
        document.getElementById('posSubtotalDisplay').textContent = '₹ ' + grand.toLocaleString('en-IN', {minimumFractionDigits: 2});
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
        document.querySelectorAll('.pos-product-wrap').forEach(card => {
            card.style.display = card.dataset.search.includes(q) ? '' : 'none';
        });
    });

    document.getElementById('posFocusSearchBtn')?.addEventListener('click', () => searchInput?.focus());

    // Mobile PWA Camera Barcode Scanner (BarcodeDetector + getUserMedia)
    let scanStream = null;
    let scanTimer = null;
    const camModalEl = document.getElementById('posCameraModal');
    const camVideo = document.getElementById('posCameraVideo');
    const camStatus = document.getElementById('posCameraStatus');

    function stopScanner() {
        if (scanTimer) { clearInterval(scanTimer); scanTimer = null; }
        if (scanStream) { scanStream.getTracks().forEach(t => t.stop()); scanStream = null; }
    }
    camModalEl?.addEventListener('hidden.bs.modal', stopScanner);

    document.getElementById('posCameraScanBtn')?.addEventListener('click', async () => {
        const modal = new bootstrap.Modal(camModalEl);
        modal.show();
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            camStatus.textContent = 'Camera requires HTTPS (or Chrome insecure-origin flag on LAN). Enter barcode in the search box instead.';
            return;
        }
        try {
            camStatus.textContent = 'Starting rear camera...';
            scanStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            camVideo.srcObject = scanStream;
            await camVideo.play();
            if (!('BarcodeDetector' in window)) {
                camStatus.textContent = 'Camera active, but BarcodeDetector API is unsupported in this browser. Type/scan barcode manually.';
                return;
            }
            const detector = new BarcodeDetector({ formats: ['ean_13', 'ean_8', 'code_128', 'code_39', 'qr_code'] });
            camStatus.textContent = 'Point camera at product barcode...';
            scanTimer = setInterval(async () => {
                if (camVideo.readyState < 2) return;
                try {
                    const codes = await detector.detect(camVideo);
                    if (codes.length > 0) {
                        const raw = (codes[0].rawValue || '').trim();
                        if (byBarcode[raw]) {
                            addToCart(byBarcode[raw]);
                            modal.hide();
                        } else if (raw) {
                            searchInput.value = raw;
                            searchInput.dispatchEvent(new Event('input'));
                            modal.hide();
                        }
                    }
                } catch {}
            }, 350);
        } catch (err) {
            camStatus.textContent = 'Camera permission denied or unavailable: ' + err.message;
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'F2') {
            e.preventDefault();
            searchInput?.focus();
        }
    });

    document.getElementById('posExactCashBtn')?.addEventListener('click', () => {
        recalcTotals();
        const txt = document.getElementById('posGrandTotalDisplay').textContent.replace(/[^0-9.]/g, '');
        document.getElementById('posPayCash').value = parseFloat(txt || '0').toFixed(2);
        document.getElementById('posPayUpi').value = '0.00';
        recalcTotals();
    });
    document.getElementById('posExactUpiBtn')?.addEventListener('click', () => {
        recalcTotals();
        const txt = document.getElementById('posGrandTotalDisplay').textContent.replace(/[^0-9.]/g, '');
        document.getElementById('posPayCash').value = '0.00';
        document.getElementById('posPayUpi').value = parseFloat(txt || '0').toFixed(2);
        recalcTotals();
    });
    document.getElementById('posCreditBtn')?.addEventListener('click', () => {
        document.getElementById('posPayCash').value = '0.00';
        document.getElementById('posPayUpi').value = '0.00';
        recalcTotals();
    });

    [isGstCheck, billDiscInput, ...document.querySelectorAll('.pos-pay-input')].forEach(el => {
        el?.addEventListener('input', recalcTotals);
        el?.addEventListener('change', recalcTotals);
    });
});
</script>
