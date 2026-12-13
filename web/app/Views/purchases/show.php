<?php
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Purchase <?= View::e($purchase['purchase_number']) ?></h2>
        <div class="small text-muted">
            Supplier: <strong><?= View::e($purchase['supplier_name']) ?></strong> &bull;
            Date: <?= View::formatDate($purchase['purchase_date']) ?> &bull;
            Warehouse: <?= View::e($purchase['warehouse_name']) ?>
        </div>
    </div>
    <a href="<?= View::url('/purchases') ?>" class="btn btn-outline-secondary btn-sm">Back to Purchases</a>
</div>

<div class="erp-card mb-4">
    <div class="erp-card-header"><span>Purchased Line Items &amp; Landed Cost Allocation</span></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Item</th>
                    <th>Qty (Base)</th>
                    <th>Rate</th>
                    <th>Taxable</th>
                    <th>GST</th>
                    <th>Freight Alloc</th>
                    <th>Landed / Base</th>
                    <th>Line Total</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($purchase['items'] as $item): ?>
                <tr>
                    <td>
                        <div class="fw-medium"><?= View::e($item['product_name']) ?></div>
                        <div class="small text-muted font-monospace"><?= View::e($item['sku']) ?></div>
                    </td>
                    <td class="small"><?= View::e($item['qty']) ?> <?= View::e($item['unit_code']) ?> (<?= View::e($item['base_qty']) ?> <?= View::e($item['base_unit_code']) ?>)</td>
                    <td class="small"><?= View::formatInr($item['unit_price']) ?></td>
                    <td class="small"><?= View::formatInr($item['taxable_value']) ?></td>
                    <td class="small">
                        <?= View::e($item['gst_rate']) ?>%
                        <div class="text-muted">
                            <?= (int) $purchase['is_inter_state'] === 1
                                ? 'IGST ' . View::formatInr($item['igst_amount'])
                                : 'C ' . View::formatInr($item['cgst_amount']) . ' + S ' . View::formatInr($item['sgst_amount']) ?>
                        </div>
                    </td>
                    <td class="small"><?= View::formatInr($item['allocated_extra_cost']) ?></td>
                    <td class="small fw-semibold text-primary"><?= View::formatInr($item['landed_unit_cost']) ?></td>
                    <td class="fw-bold"><?= View::formatInr($item['line_total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Payments Recorded</h3>
            <?php if (empty($purchase['payments'])): ?>
                <p class="small text-muted mb-0">No payments recorded against this bill yet.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                <?php foreach ($purchase['payments'] as $pay): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between small">
                        <span><?= View::e($pay['payment_number']) ?> (<?= View::formatDate($pay['payment_date']) ?> &bull; <?= strtoupper($pay['payment_mode']) ?>)</span>
                        <strong class="text-success"><?= View::formatInr($pay['amount']) ?></strong>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-6">
        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Bill Totals</h3>
            <div class="d-flex justify-content-between small mb-1"><span>Taxable Total</span><span><?= View::formatInr($purchase['taxable_total']) ?></span></div>
            <div class="d-flex justify-content-between small mb-1"><span>Input GST Total</span><span><?= View::formatInr($purchase['tax_total']) ?></span></div>
            <div class="d-flex justify-content-between small mb-1"><span>Freight &amp; Other Charges</span><span><?= View::formatInr((float) $purchase['freight_charges'] + (float) $purchase['other_charges']) ?></span></div>
            <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2"><span>Grand Total</span><span><?= View::formatInr($purchase['grand_total']) ?></span></div>
            <div class="d-flex justify-content-between small text-success mt-1"><span>Paid</span><span><?= View::formatInr($purchase['paid_amount']) ?></span></div>
            <div class="d-flex justify-content-between fw-bold text-danger mt-1"><span>Balance Due</span><span><?= View::formatInr($purchase['balance_due']) ?></span></div>
        </div>
    </div>
</div>
