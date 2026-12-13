<?php
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Business Reports &amp; Profitability</h2>
        <p class="text-muted small mb-0">Product margins, customer/salesperson turnover, supplier purchases, and dead stock.</p>
    </div>
    <form method="GET" action="<?= View::url('/reports') ?>" class="d-flex gap-2 align-items-center">
        <input type="date" name="from" value="<?= View::e($data['from_date']) ?>" class="form-control form-control-sm">
        <input type="date" name="to" value="<?= View::e($data['to_date']) ?>" class="form-control form-control-sm">
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-12">
        <div class="erp-card">
            <div class="erp-card-header"><span>Product-wise Sales &amp; Gross Margin</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>SKU</th><th>Product</th><th>Qty Sold</th><th>Taxable Revenue</th><th>COGS</th><th>Gross Profit</th></tr></thead>
                    <tbody>
                    <?php if (empty($data['product_sales'])): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No product sales in selected range.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data['product_sales'] as $ps): ?>
                            <tr>
                                <td class="font-monospace small"><?= View::e($ps['sku']) ?></td>
                                <td class="fw-medium"><?= View::e($ps['product_name'] . ' (' . $ps['variant_name'] . ')') ?></td>
                                <td class="small"><?= number_format((float) $ps['qty_sold'], 2) ?> <?= View::e($ps['base_unit']) ?></td>
                                <td><?= View::formatInr($ps['revenue']) ?></td>
                                <td class="text-muted"><?= View::formatInr($ps['total_cogs']) ?></td>
                                <td class="fw-bold <?= (float) $ps['gross_profit'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= View::formatInr($ps['gross_profit']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="erp-card-header"><span>Customer-wise Sales</span></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Customer</th><th>Invoices</th><th>Total Billed</th><th>Due</th></tr></thead>
                    <tbody>
                    <?php foreach ($data['customer_sales'] as $cs): ?>
                        <tr>
                            <td class="small fw-medium"><?= View::e($cs['customer_name']) ?></td>
                            <td class="small"><?= (int) $cs['invoice_count'] ?></td>
                            <td class="fw-semibold"><?= View::formatInr($cs['total_billed']) ?></td>
                            <td class="small text-danger"><?= View::formatInr($cs['balance_due']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="erp-card-header"><span>Supplier-wise Purchases</span></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Supplier</th><th>Bills</th><th>Total Purchased</th><th>Payable</th></tr></thead>
                    <tbody>
                    <?php foreach ($data['supplier_purchases'] as $sp): ?>
                        <tr>
                            <td class="small fw-medium"><?= View::e($sp['supplier_name']) ?></td>
                            <td class="small"><?= (int) $sp['bill_count'] ?></td>
                            <td class="fw-semibold"><?= View::formatInr($sp['total_purchased']) ?></td>
                            <td class="small text-danger"><?= View::formatInr($sp['payable_due']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-12">
        <div class="erp-card">
            <div class="erp-card-header"><span>Dead Stock Report (No sales in 90 days)</span></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>SKU</th><th>Product</th><th>On Hand</th><th>Stock Value</th></tr></thead>
                    <tbody>
                    <?php foreach ($data['dead_stock'] as $ds): ?>
                        <tr>
                            <td class="font-monospace small"><?= View::e($ds['sku']) ?></td>
                            <td class="small"><?= View::e($ds['product_name']) ?></td>
                            <td class="small"><?= number_format((float) $ds['on_hand'], 2) ?> <?= View::e($ds['unit_code']) ?></td>
                            <td class="fw-medium"><?= View::formatInr($ds['stock_value']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
