<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 fw-bold mb-0">Purchase Returns &amp; Debit Notes</h2>
    <a href="<?= View::url('/purchases') ?>" class="btn btn-outline-secondary btn-sm">Purchase Bills</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="erp-card">
            <div class="erp-card-header"><span>Issued Debit Notes</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Debit Note</th><th>Date</th><th>Supplier</th><th>Total</th><th>Reason</th></tr></thead>
                    <tbody>
                    <?php if (empty($returns)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No purchase returns recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($returns as $r): ?>
                            <tr>
                                <td class="font-monospace small fw-semibold"><?= View::e($r['debit_note_number']) ?></td>
                                <td class="small"><?= View::formatDate($r['return_date']) ?></td>
                                <td class="small"><?= View::e($r['supplier_name']) ?></td>
                                <td class="fw-bold text-success"><?= View::formatInr($r['grand_total']) ?></td>
                                <td class="small text-muted"><?= View::e($r['reason'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (Auth::can('purchases.manage')): ?>
    <div class="col-lg-4">
        <div class="erp-card p-4">
            <h3 class="h6 fw-bold mb-3">Post Purchase Return</h3>
            <form method="POST" action="<?= View::url('/purchases/returns') ?>">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small">Supplier *</label>
                    <select name="supplier_id" class="form-select form-select-sm" required>
                        <?php foreach ($suppliers as $s): ?><option value="<?= (int) $s['id'] ?>"><?= View::e($s['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Warehouse *</label>
                    <select name="warehouse_id" class="form-select form-select-sm" required>
                        <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= View::e($w['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small">Return Date *</label><input type="date" name="return_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                <div class="mb-2">
                    <label class="form-label small">Item *</label>
                    <select name="items[0][variant_id]" class="form-select form-select-sm">
                        <?php foreach ($variants as $v): ?><option value="<?= (int) $v['variant_id'] ?>"><?= View::e($v['product_name'] . ' — ' . $v['sku']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label small">Unit</label>
                        <select name="items[0][unit_id]" class="form-select form-select-sm">
                            <?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>"><?= View::e($u['code']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4"><label class="form-label small">Qty</label><input type="number" step="0.0001" name="items[0][qty]" class="form-control form-control-sm" required></div>
                    <div class="col-4"><label class="form-label small">Rate ₹</label><input type="number" step="0.01" name="items[0][unit_price]" class="form-control form-control-sm" required></div>
                </div>
                <div class="mb-3"><label class="form-label small">Reason</label><input type="text" name="reason" class="form-control form-control-sm" placeholder="Defective / damaged"></div>
                <button type="submit" class="btn btn-warning btn-sm w-100 fw-semibold">Post Debit Note</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
