<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Invoice <?= View::e($sale['invoice_number']) ?></h2>
        <div class="small text-muted">
            Date: <?= View::formatDate($sale['invoice_date']) ?> &bull;
            Customer: <strong><?= View::e($sale['customer_name']) ?></strong> &bull;
            Status: <span class="badge text-bg-<?= $sale['status'] === 'cancelled' ? 'secondary' : 'primary' ?> text-uppercase"><?= View::e($sale['status']) ?></span>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <div class="btn-group btn-group-sm">
            <a href="<?= View::url('/documents/invoice/' . (int) $sale['id'] . '/print?format=A4') ?>" target="_blank" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i>A4</a>
            <a href="<?= View::url('/documents/invoice/' . (int) $sale['id'] . '/print?format=A5') ?>" target="_blank" class="btn btn-outline-primary">A5</a>
            <a href="<?= View::url('/documents/invoice/' . (int) $sale['id'] . '/print?format=80mm') ?>" target="_blank" class="btn btn-outline-primary">80mm</a>
            <a href="<?= View::url('/documents/invoice/' . (int) $sale['id'] . '/print?format=58mm') ?>" target="_blank" class="btn btn-outline-primary">58mm</a>
        </div>
        <a href="<?= View::url('/documents/invoice/' . (int) $sale['id'] . '/pdf') ?>" target="_blank" class="btn btn-outline-dark btn-sm"><i class="bi bi-file-pdf me-1"></i>PDF</a>
        <form method="POST" action="<?= View::url('/documents/share/create') ?>" class="d-inline">
            <?= Csrf::field() ?>
            <input type="hidden" name="document_type" value="sale">
            <input type="hidden" name="document_id" value="<?= (int) $sale['id'] ?>">
            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-whatsapp me-1"></i>Share Link</button>
        </form>
        <?php if (!empty($_SESSION['_last_whatsapp_url'])): ?>
            <a href="<?= View::e($_SESSION['_last_whatsapp_url']) ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm">Open WhatsApp</a>
            <?php unset($_SESSION['_last_whatsapp_url']); ?>
        <?php endif; ?>
        <a href="<?= View::url('/sales') ?>" class="btn btn-outline-secondary btn-sm">Back to Invoices</a>
        <?php if ($sale['status'] === 'posted' && Auth::can('sales.reverse')): ?>
            <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#salesReturnModal">Sales Return / Credit Note</button>
            <form method="POST" action="<?= View::url('/sales/' . (int) $sale['id'] . '/cancel') ?>" onsubmit="return confirm('Cancel this invoice and restore stock?');">
                <?= Csrf::field() ?>
                <input type="hidden" name="reason" value="Cancelled from Invoice View">
                <button type="submit" class="btn btn-outline-danger btn-sm">Cancel &amp; Reverse</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="erp-card mb-4">
    <div class="erp-card-header"><span>Billed Line Items</span></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Item &amp; HSN</th><th>Qty (Base)</th><th>Rate ₹</th><th>Taxable</th><th>GST</th><th class="text-end">Line Total</th></tr>
            </thead>
            <tbody>
            <?php foreach ($sale['items'] as $it): ?>
                <tr>
                    <td>
                        <div class="fw-medium"><?= View::e($it['product_name']) ?> (<?= View::e($it['variant_name']) ?>)</div>
                        <div class="small text-muted">SKU: <?= View::e($it['sku']) ?> &bull; HSN: <?= View::e($it['hsn_code'] ?? '-') ?></div>
                    </td>
                    <td class="small"><?= View::e($it['qty']) ?> <?= View::e($it['unit_code']) ?> (<?= View::e($it['base_qty']) ?> <?= View::e($it['base_unit_code']) ?>)</td>
                    <td class="small"><?= View::formatInr($it['unit_price']) ?></td>
                    <td class="small"><?= View::formatInr($it['taxable_value']) ?></td>
                    <td class="small">
                        <?= View::e($it['gst_rate']) ?>%
                        <div class="text-muted">
                            <?= (int) $sale['is_inter_state'] === 1
                                ? 'IGST ' . View::formatInr($it['igst_amount'])
                                : 'C ' . View::formatInr($it['cgst_amount']) . ' + S ' . View::formatInr($it['sgst_amount']) ?>
                        </div>
                    </td>
                    <td class="text-end fw-bold"><?= View::formatInr($it['line_total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Payments &amp; Returns</h3>
            <?php foreach ($sale['payments'] as $p): ?>
                <div class="d-flex justify-content-between small border-bottom py-1">
                    <span><?= strtoupper($p['payment_mode']) ?> (<?= View::formatDate($p['payment_date']) ?>)</span>
                    <strong class="text-success"><?= View::formatInr($p['amount']) ?></strong>
                </div>
            <?php endforeach; ?>
            <?php if (empty($sale['payments'])): ?>
                <p class="small text-muted">Full credit invoice (no immediate payment collected).</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-6">
        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Invoice Summary</h3>
            <div class="d-flex justify-content-between small mb-1"><span>Taxable Value</span><span><?= View::formatInr($sale['taxable_total']) ?></span></div>
            <div class="d-flex justify-content-between small mb-1"><span>Output GST Total</span><span><?= View::formatInr($sale['tax_total']) ?></span></div>
            <div class="d-flex justify-content-between small mb-1"><span>Bill Discount</span><span>- <?= View::formatInr($sale['bill_discount']) ?></span></div>
            <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2"><span>Grand Total</span><span><?= View::formatInr($sale['grand_total']) ?></span></div>
            <div class="d-flex justify-content-between small text-success mt-1"><span>Paid</span><span><?= View::formatInr($sale['paid_amount']) ?></span></div>
            <div class="d-flex justify-content-between fw-bold text-danger mt-1"><span>Balance Due</span><span><?= View::formatInr($sale['balance_due']) ?></span></div>
        </div>
    </div>
</div>

<?php if ($sale['status'] === 'posted' && Auth::can('sales.reverse')): ?>
<div class="modal fade" id="salesReturnModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= View::url('/sales/returns') ?>" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="sale_id" value="<?= (int) $sale['id'] ?>">
            <div class="modal-header"><h5 class="modal-title">Sales Return / Credit Note</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-4"><label class="form-label small">Return Date</label><input type="date" name="return_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="col-md-4">
                        <label class="form-label small">Refund Mode</label>
                        <select name="refund_mode" class="form-select form-select-sm">
                            <option value="credit_adjustment">Adjust Customer Khata / Balance</option>
                            <option value="cash">Cash Refund</option>
                            <option value="upi">UPI Refund</option>
                            <option value="bank">Bank Refund</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="restock_inventory" value="1" id="chkRestock" checked>
                            <label class="form-check-label small" for="chkRestock">Restock Physical Inventory</label>
                        </div>
                    </div>
                </div>
                <table class="table table-sm align-middle">
                    <thead class="table-light"><tr><th>Item</th><th>Sold Qty</th><th>Return Qty (<?= View::e($sale['items'][0]['unit_code'] ?? '') ?>)</th></tr></thead>
                    <tbody>
                    <?php foreach ($sale['items'] as $idx => $it): ?>
                        <tr>
                            <td class="small"><?= View::e($it['product_name']) ?> (<?= View::e($it['sku']) ?>)</td>
                            <td class="small"><?= View::e($it['qty']) ?> <?= View::e($it['unit_code']) ?></td>
                            <td style="width:160px;">
                                <input type="hidden" name="items[<?= $idx ?>][sale_item_id]" value="<?= (int) $it['id'] ?>">
                                <input type="hidden" name="items[<?= $idx ?>][unit_id]" value="<?= (int) $it['unit_id'] ?>">
                                <input type="number" step="0.0001" min="0" max="<?= View::e($it['qty']) ?>" name="items[<?= $idx ?>][qty]" class="form-control form-control-sm" value="0">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="mt-2"><label class="form-label small">Reason</label><input type="text" name="reason" class="form-control form-control-sm" placeholder="Customer returned unused material"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-warning fw-semibold">Post Credit Note</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
