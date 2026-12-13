<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 fw-bold mb-0">Delivery Challans</h2>
    <a href="<?= View::url('/sales') ?>" class="btn btn-outline-secondary btn-sm">Sales Invoices</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="erp-card">
            <div class="erp-card-header"><span>Challan Register</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Challan No.</th><th>Date</th><th>Customer</th><th>Vehicle</th><th>Notes</th></tr></thead>
                    <tbody>
                    <?php if (empty($challans)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No delivery challans issued yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($challans as $dc): ?>
                            <tr>
                                <td class="font-monospace small fw-semibold"><?= View::e($dc['challan_number']) ?></td>
                                <td class="small"><?= View::formatDate($dc['challan_date']) ?></td>
                                <td class="small"><?= View::e($dc['customer_name']) ?></td>
                                <td class="small"><?= View::e($dc['vehicle_no'] ?? '-') ?></td>
                                <td class="small text-muted"><?= View::e($dc['notes'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (Auth::can('sales.create')): ?>
    <div class="col-lg-4">
        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Issue Delivery Challan</h3>
            <form method="POST" action="<?= View::url('/sales/challans') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small">Customer *</label>
                    <select name="customer_id" class="form-select form-select-sm" required>
                        <?php foreach ($customers as $c): ?><option value="<?= (int) $c['id'] ?>"><?= View::e($c['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Warehouse *</label>
                    <select name="warehouse_id" class="form-select form-select-sm" required>
                        <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Date *</label><input type="date" name="challan_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small">Vehicle No.</label><input type="text" name="vehicle_no" class="form-control form-control-sm" placeholder="MH12AB1234"></div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Item *</label>
                    <select name="items[0][variant_id]" class="form-select form-select-sm">
                        <?php foreach ($variants as $v): ?><option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small">Unit</label>
                        <select name="items[0][unit_id]" class="form-select form-select-sm">
                            <?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label small">Qty</label><input type="number" step="0.0001" name="items[0][qty]" class="form-control form-control-sm" required></div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Issue Challan</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
