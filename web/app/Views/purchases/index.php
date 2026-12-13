<?php
use App\Core\Auth;
use App\Core\View;

$canManage = Auth::can('purchases.manage');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Purchase Bills &amp; Input GST</h2>
        <p class="text-muted small mb-0">Atomic purchase posting updates inventory, pipe lots, landed cost, and supplier ledger.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= View::url('/purchases/orders') ?>" class="btn btn-outline-secondary btn-sm">Purchase Orders</a>
        <a href="<?= View::url('/purchases/returns') ?>" class="btn btn-outline-secondary btn-sm">Returns</a>
        <?php if ($canManage): ?>
            <a href="<?= View::url('/purchases/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> New Purchase Bill</a>
        <?php endif; ?>
    </div>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Bill No.</th>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>Taxable / GST</th>
                    <th>Grand Total</th>
                    <th>Balance Due</th>
                    <th>Status</th>
                    <th class="text-end">View</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($purchases)): ?>
                <tr><td colspan="8" class="text-center text-muted py-5">No purchase bills recorded yet.</td></tr>
            <?php else: ?>
                <?php foreach ($purchases as $p): ?>
                    <tr>
                        <td>
                            <a href="<?= View::url('/purchases/' . (int) $p['id']) ?>" class="fw-semibold font-monospace text-decoration-none"><?= View::e($p['purchase_number']) ?></a>
                            <div class="small text-muted">Inv: <?= View::e($p['supplier_invoice_no'] ?? '-') ?></div>
                        </td>
                        <td class="small text-nowrap"><?= View::formatDate($p['purchase_date']) ?></td>
                        <td>
                            <div class="fw-medium"><?= View::e($p['supplier_name']) ?></div>
                            <div class="small text-muted"><?= (int) $p['is_inter_state'] === 1 ? 'Inter-State (IGST)' : 'Intra-State (CGST+SGST)' ?></div>
                        </td>
                        <td class="small">
                            <div><?= View::formatInr($p['taxable_total']) ?></div>
                            <div class="text-muted">Tax: <?= View::formatInr($p['tax_total']) ?></div>
                        </td>
                        <td class="fw-bold"><?= View::formatInr($p['grand_total']) ?></td>
                        <td class="fw-semibold <?= (float) $p['balance_due'] > 0 ? 'text-danger' : 'text-success' ?>"><?= View::formatInr($p['balance_due']) ?></td>
                        <td><span class="badge text-bg-<?= $p['payment_status'] === 'paid' ? 'success' : ($p['payment_status'] === 'partial' ? 'warning' : 'danger') ?> text-uppercase"><?= View::e($p['payment_status']) ?></span></td>
                        <td class="text-end"><a href="<?= View::url('/purchases/' . (int) $p['id']) ?>" class="btn btn-sm btn-outline-primary">Details</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
