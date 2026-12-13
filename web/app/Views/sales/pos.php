<?php
use App\Core\Csrf;
use App\Core\View;

$catalogJson = json_encode($posCatalog, JSON_UNESCAPED_UNICODE);
$categories = array_values(array_unique(array_filter(array_map(
    static fn(array $r): string => (string) ($r['category_name'] ?? ''),
    $posCatalog
))));
sort($categories);
?>
<form method="POST" action="<?= View::url('/sales') ?>" id="posForm">
    <?= Csrf::field() ?>

    <!-- GoFrugal-Style POS Terminal Header Strip -->
    <div class="pos-terminal-bar mb-3">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-upc-scan text-info fs-5"></i>
                <span class="fw-bold">Counter POS Terminal #1</span>
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Price Tier">
                <button type="button" class="btn btn-primary pos-tier-btn" data-tier="retail">Retail Rate</button>
                <button type="button" class="btn btn-outline-light pos-tier-btn" data-tier="wholesale">Wholesale Rate</button>
            </div>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" name="is_gst" value="1" id="posIsGst" checked>
                <label class="form-check-label small fw-medium" for="posIsGst">Tax Invoice (GST)</label>
            </div>
        </div>
        <div class="d-none d-xl-flex align-items-center gap-2 small">
            <span><span class="pos-kbd">F2</span> Scan/Search</span>
            <span><span class="pos-kbd">F4</span> Exact Cash</span>
            <span><span class="pos-kbd">F6</span> Exact UPI</span>
            <span><span class="pos-kbd">F8</span> Clear Cart</span>
        </div>
    </div>

    <div class="row g-3 align-items-start">
        <!-- Main Billing Stage (8 cols): Customer Strip, Barcode Search, Active Cart Grid & Quick-Add Catalog -->
        <div class="col-xl-8">
            <!-- Customer, Warehouse & Search Controls -->
            <div class="erp-card p-3 mb-3">
                <div class="row g-2 mb-2">
                    <div class="col-md-5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-semibold mb-0">Customer *</label>
                            <span id="posCustDueBadge" class="small font-monospace text-muted">Walk-in Cash</span>
                        </div>
                        <select name="customer_id" id="posCustomerSelect" class="form-select form-select-sm" required>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"
                                        data-state="<?= View::e($c['state_code']) ?>"
                                        data-type="<?= View::e($c['customer_type']) ?>"
                                        data-due="<?= number_format((float) $c['outstanding_balance'], 2, '.', '') ?>"
                                        data-limit="<?= number_format((float) ($c['credit_limit'] ?? 0), 2, '.', '') ?>">
                                    <?= View::e($c['name']) ?> <?= (float) $c['outstanding_balance'] > 0 ? '(Due: ₹' . number_format((float) $c['outstanding_balance'], 0) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Warehouse *</label>
                        <select name="warehouse_id" class="form-select form-select-sm" required>
                            <?php foreach ($warehouses as $w): ?>
                                <option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Tier</label>
                        <select name="price_tier" id="posPriceTier" class="form-select form-select-sm">
                            <option value="retail">Retail</option>
                            <option value="wholesale">Wholesale</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Bill Date</label>
                        <input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required>
                    </div>
                </div>

                <div class="input-group">
                    <span class="input-group-text bg-white text-primary"><i class="bi bi-upc-scan"></i></span>
                    <input type="text" id="posSearchInput" class="form-control" placeholder="Scan barcode or type product name / SKU to add or filter (F2)..." autofocus>
                    <button type="button" class="btn btn-outline-primary" id="posCameraScanBtn" title="Camera Barcode Scan">
                        <i class="bi bi-camera me-1"></i><span class="d-none d-sm-inline">Scan</span>
                    </button>
                </div>
            </div>

            <!-- Live Tabular Billing Cart (GoFrugal Central Grid) -->
            <div class="erp-card mb-3 overflow-hidden">
                <div class="erp-card-header py-2">
                    <span class="small fw-bold text-uppercase"><i class="bi bi-cart-check me-2 text-primary"></i>Active Bill Items</span>
                    <button type="button" class="btn btn-outline-danger btn-sm py-0" id="posClearCartBtn">Clear [F8]</button>
                </div>
                <div class="table-responsive" style="max-height: 290px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0" id="posCartTable" data-no-dt="true">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th># &amp; Item</th>
                                <th style="width:92px;">Unit</th>
                                <th style="width:130px;">Qty</th>
                                <th style="width:105px;">Rate ₹</th>
                                <th style="width:65px;" class="text-end">GST</th>
                                <th style="width:110px;" class="text-end">Line Total ₹</th>
                                <th style="width:36px;"></th>
                            </tr>
                        </thead>
                        <tbody id="posCartBody">
                            <tr id="posEmptyRow"><td colspan="7" class="text-center text-muted py-4">Scan a barcode or click any item below to start billing.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Category Chips + Quick-Add Product Grid -->
            <div class="erp-card p-3">
                <div class="d-flex align-items-center gap-2 overflow-auto pb-2 mb-2 border-bottom">
                    <button type="button" class="pos-cat-chip active" data-cat="">All Items (<?= count($posCatalog) ?>)</button>
                    <?php foreach ($categories as $catName): ?>
                        <button type="button" class="pos-cat-chip" data-cat="<?= View::e(strtolower($catName)) ?>"><?= View::e($catName) ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="row g-2 overflow-auto" id="posProductList" style="max-height: 310px;">
                    <?php foreach ($posCatalog as $item): ?>
                        <?php $isLow = (float) $item['stock_qty'] <= 5; ?>
                        <div class="col-6 col-md-4 col-lg-3 pos-product-wrap"
                             data-cat="<?= View::e(strtolower((string) ($item['category_name'] ?? ''))) ?>"
                             data-search="<?= View::e(strtolower($item['product_name'] . ' ' . $item['variant_name'] . ' ' . $item['sku'] . ' ' . ($item['barcode'] ?? ''))) ?>">
                            <button type="button" class="pos-grid-card pos-product-btn" data-variant-id="<?= (int) $item['variant_id'] ?>">
                                <div class="w-100">
                                    <div class="d-flex justify-content-between align-items-start gap-1 mb-1">
                                        <span class="fw-semibold small lh-sm text-dark"><?= View::e($item['product_name']) ?></span>
                                        <span class="badge text-bg-light border font-monospace" style="font-size:0.62rem;"><?= View::e($item['base_unit_code']) ?></span>
                                    </div>
                                    <div class="text-muted font-monospace text-truncate" style="font-size:0.68rem;"><?= View::e($item['sku']) ?></div>
                                    <div class="small <?= $isLow ? 'text-danger fw-medium' : 'text-muted' ?>" style="font-size:0.7rem;">
                                        Avail: <span class="tabular-nums"><?= number_format((float) $item['stock_qty'], 2) ?></span>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center w-100 pt-1 mt-1 border-top">
                                    <span class="fw-bold small tabular-nums pos-card-price" style="color:#17365D;"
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
        </div>

        <!-- Right Sticky Settlement & Tender Dock (4 cols) -->
        <div class="col-xl-4">
            <div class="pos-tender-dock d-flex flex-column gap-3">
                <div class="pos-net-banner shadow-sm">
                    <div class="d-flex justify-content-between align-items-center small opacity-75 mb-1">
                        <span>NET PAYABLE</span>
                        <span id="posItemCountLabel" class="font-monospace">0 items</span>
                    </div>
                    <div class="display-6 fw-bold tabular-nums mb-0" id="posGrandTotalDisplay">₹ 0.00</div>
                </div>

                <div class="erp-card p-3">
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Estimated Taxable + GST</span>
                        <span class="fw-semibold tabular-nums" id="posSubtotalDisplay">₹ 0.00</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <span class="small text-muted">Bill Discount ₹</span>
                        <input type="number" step="0.01" min="0" name="bill_discount" id="posBillDiscount" class="form-control form-control-sm text-end tabular-nums" style="width:120px;" value="0.00">
                    </div>

                    <div class="small fw-bold text-uppercase text-muted mb-2">Payment Settlement</div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small text-muted mb-1">Cash Tendered ₹</label>
                            <input type="hidden" name="payments[0][payment_mode]" value="cash">
                            <input type="number" step="0.01" min="0" name="payments[0][amount]" id="posPayCash" class="form-control form-control-sm pos-pay-input tabular-nums" value="0.00">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted mb-1">UPI / Bank ₹</label>
                            <input type="hidden" name="payments[1][payment_mode]" value="upi">
                            <input type="number" step="0.01" min="0" name="payments[1][amount]" id="posPayUpi" class="form-control form-control-sm pos-pay-input tabular-nums" value="0.00">
                        </div>
                    </div>

                    <div class="d-grid gap-2 mb-3" style="grid-template-columns: repeat(3, 1fr);">
                        <button type="button" class="btn btn-outline-success btn-sm" id="posExactCashBtn">Cash [F4]</button>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="posExactUpiBtn">UPI [F6]</button>
                        <button type="button" class="btn btn-outline-warning btn-sm" id="posCreditBtn">Credit</button>
                    </div>

                    <div class="d-flex justify-content-between align-items-center p-2 rounded bg-light border mb-3">
                        <span class="small fw-medium text-muted">Balance / Khata Due</span>
                        <strong id="posCreditDueDisplay" class="text-danger tabular-nums">₹ 0.00</strong>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Generate &amp; Print Invoice
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Camera Barcode Scanner Modal -->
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
    const custSelect = document.getElementById('posCustomerSelect');
    const custBadge = document.getElementById('posCustDueBadge');
    let rowIdx = 0;
    let activeCategory = '';

    function updateCustBadge() {
        const opt = custSelect.options[custSelect.selectedIndex];
        if (!opt) return;
        const due = parseFloat(opt.dataset.due || '0');
        const lim = parseFloat(opt.dataset.limit || '0');
        custBadge.textContent = due > 0
            ? `Due: ₹${due.toLocaleString('en-IN')}` + (lim > 0 ? ` / Lim: ₹${lim.toLocaleString('en-IN')}` : '')
            : (opt.dataset.type === 'walk_in' ? 'Walk-in Cash' : 'Clear Balance');
        custBadge.className = 'small font-monospace ' + (due > 0 ? 'text-danger fw-semibold' : 'text-muted');
    }
    custSelect.addEventListener('change', updateCustBadge);
    updateCustBadge();

    function syncTierButtons(tier) {
        tierSelect.value = tier;
        document.querySelectorAll('.pos-tier-btn').forEach(b => {
            const active = b.dataset.tier === tier;
            b.className = 'btn pos-tier-btn ' + (active ? 'btn-primary' : 'btn-outline-light');
        });
        document.querySelectorAll('.pos-card-price').forEach(el => {
            const val = parseFloat(tier === 'wholesale' ? el.dataset.wholesale : el.dataset.retail);
            el.textContent = '₹ ' + val.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        });
    }
    document.querySelectorAll('.pos-tier-btn').forEach(btn => btn.addEventListener('click', () => syncTierButtons(btn.dataset.tier)));
    tierSelect.addEventListener('change', () => syncTierButtons(tierSelect.value));

    function filterProducts() {
        const q = (searchInput.value || '').trim().toLowerCase();
        document.querySelectorAll('.pos-product-wrap').forEach(card => {
            const matchText = card.dataset.search.includes(q);
            const matchCat = !activeCategory || card.dataset.cat === activeCategory;
            card.style.display = (matchText && matchCat) ? '' : 'none';
        });
    }

    document.querySelectorAll('.pos-cat-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            activeCategory = chip.dataset.cat || '';
            document.querySelectorAll('.pos-cat-chip').forEach(c => c.classList.toggle('active', c === chip));
            filterProducts();
        });
    });

    function addToCart(item) {
        if (!item) return;
        emptyRow.style.display = 'none';
        const idx = rowIdx++;
        const tier = tierSelect.value;
        const basePrice = tier === 'wholesale' ? parseFloat(item.wholesale_price) : parseFloat(item.retail_price);
        const unitOptions = item.units.map(u => `<option value="${u.unit_id}" data-factor="${u.conversion_factor}">${u.unit_code}</option>`).join('');

        const tr = document.createElement('tr');
        tr.className = 'pos-cart-row';
        tr.dataset.baseRetail = item.retail_price;
        tr.dataset.baseWholesale = item.wholesale_price;
        tr.dataset.gstRate = item.gst_rate;
        tr.dataset.taxInclusive = item.tax_inclusive;

        tr.innerHTML = `
            <td>
                <div class="small fw-semibold lh-sm">${item.product_name}</div>
                <div class="text-muted font-monospace" style="font-size:0.68rem;">${item.sku}</div>
                <input type="hidden" name="items[${idx}][variant_id]" value="${item.variant_id}">
            </td>
            <td><select name="items[${idx}][unit_id]" class="form-select form-select-sm pos-unit-sel">${unitOptions}</select></td>
            <td>
                <div class="input-group input-group-sm">
                    <button type="button" class="btn btn-outline-secondary pos-qty-dec">-</button>
                    <input type="number" step="0.0001" min="0.0001" name="items[${idx}][qty]" class="form-control text-center pos-qty-inp tabular-nums" value="1">
                    <button type="button" class="btn btn-outline-secondary pos-qty-inc">+</button>
                </div>
            </td>
            <td><input type="number" step="0.01" min="0" name="items[${idx}][unit_price]" class="form-control form-control-sm pos-price-inp tabular-nums" value="${basePrice.toFixed(2)}"></td>
            <td class="small text-muted text-end tabular-nums">${item.gst_rate}%</td>
            <td class="text-end fw-bold small pos-line-total tabular-nums">0.00</td>
            <td><button type="button" class="btn btn-sm btn-link text-danger p-0 pos-remove-btn"><i class="bi bi-trash"></i></button></td>
        `;
        cartBody.appendChild(tr);

        const qtyInp = tr.querySelector('.pos-qty-inp');
        tr.querySelector('.pos-qty-dec').addEventListener('click', () => {
            const v = Math.max(0.25, parseFloat(qtyInp.value || '1') - 1);
            qtyInp.value = Number.isInteger(v) ? String(v) : v.toFixed(2);
            recalcTotals();
        });
        tr.querySelector('.pos-qty-inc').addEventListener('click', () => {
            const v = parseFloat(qtyInp.value || '0') + 1;
            qtyInp.value = Number.isInteger(v) ? String(v) : v.toFixed(2);
            recalcTotals();
        });
        tr.querySelector('.pos-unit-sel').addEventListener('change', () => {
            const sel = tr.querySelector('.pos-unit-sel');
            const factor = parseFloat(sel.options[sel.selectedIndex].dataset.factor || '1');
            const bp = tierSelect.value === 'wholesale' ? parseFloat(tr.dataset.baseWholesale) : parseFloat(tr.dataset.baseRetail);
            tr.querySelector('.pos-price-inp').value = (bp * factor).toFixed(2);
            recalcTotals();
        });
        qtyInp.addEventListener('input', recalcTotals);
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
        let lineCount = 0;
        const gstOn = isGstCheck.checked;
        cartBody.querySelectorAll('.pos-cart-row').forEach(tr => {
            lineCount++;
            const qty = parseFloat(tr.querySelector('.pos-qty-inp').value || '0');
            const price = parseFloat(tr.querySelector('.pos-price-inp').value || '0');
            const gst = gstOn ? parseFloat(tr.dataset.gstRate || '0') : 0;
            const inc = tr.dataset.taxInclusive === '1';
            const net = qty * price;
            const total = inc ? net : net * (1 + gst / 100);
            tr.querySelector('.pos-line-total').textContent = total.toFixed(2);
            grand += total;
        });
        document.getElementById('posItemCountLabel').textContent = `${lineCount} line(s)`;
        document.getElementById('posSubtotalDisplay').textContent = '₹ ' + grand.toLocaleString('en-IN', {minimumFractionDigits: 2});
        const disc = parseFloat(billDiscInput.value || '0');
        const netGrand = Math.max(0, Math.round(grand - disc));
        document.getElementById('posGrandTotalDisplay').textContent = '₹ ' + netGrand.toLocaleString('en-IN', {minimumFractionDigits: 2});

        const cash = parseFloat(document.getElementById('posPayCash').value || '0');
        const upi = parseFloat(document.getElementById('posPayUpi').value || '0');
        const due = Math.max(0, netGrand - cash - upi);
        document.getElementById('posCreditDueDisplay').textContent = '₹ ' + due.toLocaleString('en-IN', {minimumFractionDigits: 2});
    }

    document.querySelectorAll('.pos-product-btn').forEach(btn => btn.addEventListener('click', () => addToCart(byId[btn.dataset.variantId])));

    searchInput?.addEventListener('input', () => {
        const raw = searchInput.value.trim();
        if (byBarcode[raw]) {
            addToCart(byBarcode[raw]);
            searchInput.value = '';
            filterProducts();
            return;
        }
        filterProducts();
    });

    function clearCart() {
        cartBody.querySelectorAll('.pos-cart-row').forEach(tr => tr.remove());
        emptyRow.style.display = '';
        document.getElementById('posPayCash').value = '0.00';
        document.getElementById('posPayUpi').value = '0.00';
        billDiscInput.value = '0.00';
        recalcTotals();
    }
    document.getElementById('posClearCartBtn')?.addEventListener('click', clearCart);

    function payExact(fieldId, otherId) {
        recalcTotals();
        const txt = document.getElementById('posGrandTotalDisplay').textContent.replace(/[^0-9.]/g, '');
        document.getElementById(fieldId).value = parseFloat(txt || '0').toFixed(2);
        document.getElementById(otherId).value = '0.00';
        recalcTotals();
    }
    document.getElementById('posExactCashBtn')?.addEventListener('click', () => payExact('posPayCash', 'posPayUpi'));
    document.getElementById('posExactUpiBtn')?.addEventListener('click', () => payExact('posPayUpi', 'posPayCash'));
    document.getElementById('posCreditBtn')?.addEventListener('click', () => {
        document.getElementById('posPayCash').value = '0.00';
        document.getElementById('posPayUpi').value = '0.00';
        recalcTotals();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'F2') { e.preventDefault(); searchInput?.focus(); }
        else if (e.key === 'F4') { e.preventDefault(); payExact('posPayCash', 'posPayUpi'); }
        else if (e.key === 'F6') { e.preventDefault(); payExact('posPayUpi', 'posPayCash'); }
        else if (e.key === 'F8') { e.preventDefault(); clearCart(); }
    });

    // Mobile PWA Camera Barcode Scanner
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
                camStatus.textContent = 'Camera active, but BarcodeDetector API is unsupported here. Enter barcode manually.';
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
                        if (byBarcode[raw]) { addToCart(byBarcode[raw]); modal.hide(); }
                        else if (raw) { searchInput.value = raw; searchInput.dispatchEvent(new Event('input')); modal.hide(); }
                    }
                } catch {}
            }, 350);
        } catch (err) {
            camStatus.textContent = 'Camera unavailable: ' + err.message;
        }
    });

    [isGstCheck, billDiscInput, ...document.querySelectorAll('.pos-pay-input')].forEach(el => {
        el?.addEventListener('input', recalcTotals);
        el?.addEventListener('change', recalcTotals);
    });
});
</script>
