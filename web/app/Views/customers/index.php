<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Customers &amp; Credit Profiles</h2>
        <p class="text-muted small mb-0">Walk-in, Retail, Wholesale, Plumbers, Contractors, and Builders.</p>
    </div>
    <?php if (Auth::can('sales.create')): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
            <i class="bi bi-person-plus me-1"></i> Add Customer
        </button>
    <?php endif; ?>
</div>

<div class="erp-card p-3 mb-4">
    <form method="GET" action="<?= View::url('/customers') ?>" class="row g-2">
        <div class="col-md-6">
            <input type="text" name="q" class="form-control form-control-sm" value="<?= View::e($search) ?>" placeholder="Search by name, phone, GSTIN, or company">
        </div>
        <div class="col-md-4">
            <select name="type" class="form-select form-select-sm">
                <option value="">All Customer Types</option>
                <?php foreach (['walk_in','retail','wholesale','plumber','contractor','builder','business'] as $t): ?>
                    <option value="<?= $t ?>" <?= $selectedType === $t ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $t)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            <a href="<?= View::url('/customers') ?>" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Customer</th>
                    <th>Type / Price Level</th>
                    <th>State / GSTIN</th>
                    <th>Credit Limit</th>
                    <th>Total Sales</th>
                    <th>Outstanding Balance</th>
                    <th class="text-end">Khata</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= View::e($c['name']) ?></div>
                        <div class="small text-muted"><?= View::e($c['phone'] ?? '-') ?> &bull; <?= View::e($c['city'] ?? '') ?></div>
                    </td>
                    <td class="small">
                        <span class="badge text-bg-light border text-uppercase"><?= View::e($c['customer_type']) ?></span>
                        <div class="text-muted"><?= View::e($c['price_list_name'] ?? 'Retail') ?></div>
                    </td>
                    <td class="small">
                        <div><?= View::e($c['state_name'] . ' (' . $c['state_code'] . ')') ?></div>
                        <div class="font-monospace text-muted"><?= View::e($c['gstin'] ?? 'B2C') ?></div>
                    </td>
                    <td class="small"><?= (float) $c['credit_limit'] > 0 ? View::formatInr($c['credit_limit']) : 'No Limit' ?></td>
                    <td class="small"><?= View::formatInr($c['total_sales']) ?></td>
                    <td class="fw-bold <?= (float) $c['outstanding_balance'] > 0 ? 'text-danger' : 'text-success' ?>">
                        <?= View::formatInr($c['outstanding_balance']) ?>
                    </td>
                    <td class="text-end">
                        <a href="<?= View::url('/khata/customers/' . (int) $c['id']) ?>" class="btn btn-sm btn-outline-primary">Khata</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (Auth::can('sales.create')): ?>
<div class="modal fade" id="addCustomerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= View::url('/customers') ?>" class="modal-content needs-validation" novalidate>
            <?= Csrf::field() ?>
            <div class="modal-header"><h5 class="modal-title">Add Customer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                    <div class="col-md-3">
                        <label class="form-label small">Category *</label>
                        <select name="customer_type" class="form-select form-select-sm">
                            <option value="retail">Retail</option>
                            <option value="wholesale">Wholesale</option>
                            <option value="plumber">Plumber</option>
                            <option value="contractor">Contractor</option>
                            <option value="builder">Builder</option>
                            <option value="business">Business</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Price Level</label>
                        <select name="price_list_id" class="form-select form-select-sm">
                            <?php foreach ($priceLists as $pl): ?>
                                <option value="<?= (int) $pl['id'] ?>"><?= View::e($pl['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small">Phone</label><input type="text" name="phone" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small">GSTIN</label><input type="text" name="gstin" maxlength="15" class="form-control form-control-sm text-uppercase"></div>
                    <div class="col-md-4">
                        <label class="form-label small">State *</label>
                        <select name="state_code" class="form-select form-select-sm" required>
                            <?php foreach ($states as $code => $st): ?>
                                <option value="<?= View::e($code) ?>" <?= (string) $code === '27' ? 'selected' : '' ?>><?= View::e($code . ' - ' . $st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label small">Billing Address</label><input type="text" name="billing_address" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><label class="form-label small">City</label><input type="text" name="city" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><label class="form-label small">Credit Limit ₹</label><input type="number" step="0.01" name="credit_limit" class="form-control form-control-sm" value="0.00"></div>
                    <div class="col-md-3"><label class="form-label small">Opening Balance ₹</label><input type="number" step="0.01" name="opening_balance" class="form-control form-control-sm" value="0.00"></div>
                    <div class="col-md-3"><label class="form-label small">Credit Days</label><input type="number" name="credit_days" class="form-control form-control-sm" value="15"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Customer</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
