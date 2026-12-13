<?php
use App\Core\Auth;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Sales Invoices</h2>
        <p class="text-muted small mb-0">Retail POS &amp; Wholesale GST invoices with atomic stock and tax tracking.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= View::url('/sales/quotations') ?>" class="btn btn-outline-secondary btn-sm">Quotations</a>
        <a href="<?= View::url('/sales/returns') ?>" class="btn btn-outline-secondary btn-sm">Returns</a>
        <?php if (Auth::can('sales.create')): ?>
            <a href="<?= View::url('/pos') ?>" class="btn btn-primary btn-sm"><i class="bi bi-cart-plus me-1"></i> Open POS Billing</a>
        <?php endif; ?>
    </div>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Invoice No.</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Taxable / GST</th>
                    <th>Grand Total</th>
                    <th>Balance Due</th>
                    <th>Status</th>
                    <th class="text-end">View</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($sales)): ?>
                <tr><td colspan="8" class="text-center text-muted py-5">No sales invoices generated yet.</td></tr>
            <?php else: ?>
                <?php foreach ($sales as $s): ?>
                    <tr>
                        <td>
                            <a href="<?= View::url('/sales/' . (int) $s['id']) ?>" class="fw-semibold font-monospace text-decoration-none"><?= View::e($s['invoice_number']) ?></a>
                            <div class="small text-muted"><?= (int) $s['is_gst'] === 1 ? 'GST' : 'Non-GST' ?> &bull; <?= ucfirst($s['price_tier']) ?></div>
                        </td>
                        <td class="small text-nowrap"><?= View::formatDate($s['invoice_date']) ?></td>
                        <td class="small fw-medium"><?= View::e($s['customer_name']) ?></td>
                        <td class="small">
                            <div><?= View::formatInr($s['taxable_total']) ?></div>
                            <div class="text-muted">Tax: <?= View::formatInr($s['tax_total']) ?></div>
                        </td>
                        <td class="fw-bold"><?= View::formatInr($s['grand_total']) ?></td>
                        <td class="fw-semibold <?= (float) $s['balance_due'] > 0 ? 'text-danger' : 'text-success' ?>"><?= View::formatInr($s['balance_due']) ?></td>
                        <td>
                            <?php if ($s['status'] === 'cancelled'): ?>
                                <span class="badge text-bg-secondary">CANCELLED</span>
                            <?php else: ?>
                                <span class="badge text-bg-<?= $s['payment_status'] === 'paid' ? 'success' : ($s['payment_status'] === 'partial' ? 'warning' : 'danger') ?> text-uppercase"><?= View::e($s['payment_status']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><a href="<?= View::url('/sales/' . (int) $s['id']) ?>" class="btn btn-sm btn-outline-primary">Invoice</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
