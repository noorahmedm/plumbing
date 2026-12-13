<?php
use App\Core\Auth;
use App\Core\View;

$biz = $overview['business'] ?? [];
$fy = $overview['financial_year'] ?? null;
$kpis = $overview['kpis'] ?? [];
$stats = $overview['system_stats'] ?? [];
$chartJson = json_encode($overview['monthly_chart'] ?? [], JSON_UNESCAPED_UNICODE);
$logs = $overview['recent_audit_logs'] ?? [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= View::e($biz['name'] ?? 'Business Overview') ?></h2>
        <div class="text-muted small d-flex flex-wrap gap-3">
            <?php if (!empty($biz['gstin'])): ?>
                <span><strong>GSTIN:</strong> <span class="gstin-code"><?= View::e($biz['gstin']) ?></span></span>
            <?php endif; ?>
            <?php if ($fy): ?>
                <span><strong>Financial Year:</strong> <?= View::e($fy['label']) ?> (<span class="tabular-nums"><?= View::formatDate($fy['start_date']) ?></span> to <span class="tabular-nums"><?= View::formatDate($fy['end_date']) ?></span>)</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (Auth::can('sales.create')): ?>
            <a href="<?= View::url('/pos') ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-point-of-sale me-1"></i><i class="bi bi-upc-scan me-1"></i> Open Fast POS
            </a>
        <?php endif; ?>
        <?php if (Auth::can('settings.view')): ?>
            <a href="<?= View::url('/settings/business') ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-building-gear me-1"></i> Business Settings
            </a>
        <?php endif; ?>
        <?php if (Auth::can('users.view')): ?>
            <a href="<?= View::url('/users') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-people me-1"></i> Manage Users
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Zoho / GoFrugal Counter & Accounting Quick Launcher -->
<div class="erp-card p-2 mb-4">
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="small fw-bold text-uppercase text-muted px-2">Quick Actions:</span>
        <?php if (Auth::can('sales.create')): ?>
            <a href="<?= View::url('/pos') ?>" class="btn btn-primary btn-sm"><i class="bi bi-upc-scan me-1"></i>POS Billing</a>
        <?php endif; ?>
        <?php if (Auth::can('sales.view')): ?>
            <a href="<?= View::url('/sales') ?>" class="btn btn-light border btn-sm"><i class="bi bi-receipt me-1 text-primary"></i>Invoices</a>
            <a href="<?= View::url('/khata') ?>" class="btn btn-light border btn-sm"><i class="bi bi-wallet2 me-1 text-success"></i>Customer Khata</a>
        <?php endif; ?>
        <?php if (Auth::can('purchases.manage')): ?>
            <a href="<?= View::url('/purchases/create') ?>" class="btn btn-light border btn-sm"><i class="bi bi-bag-plus me-1 text-warning"></i>Purchase Bill</a>
        <?php endif; ?>
        <?php if (Auth::can('inventory.view')): ?>
            <a href="<?= View::url('/inventory') ?>" class="btn btn-light border btn-sm"><i class="bi bi-boxes me-1 text-info"></i>Inventory</a>
            <a href="<?= View::url('/inventory/lots') ?>" class="btn btn-light border btn-sm"><i class="bi bi-rulers me-1 text-primary"></i>Pipe Lots</a>
        <?php endif; ?>
        <?php if (Auth::can('accounting.view')): ?>
            <a href="<?= View::url('/accounting/statements') ?>" class="btn btn-light border btn-sm"><i class="bi bi-pie-chart me-1 text-secondary"></i>P&amp;L / Balance Sheet</a>
        <?php endif; ?>
        <?php if (Auth::can('reports.view')): ?>
            <a href="<?= View::url('/reports/gst') ?>" class="btn btn-light border btn-sm"><i class="bi bi-percent me-1 text-danger"></i>GST GSTR-1/3B</a>
        <?php endif; ?>
    </div>
</div>

<!-- Live Financial KPIs -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Today's Sales</span>
                <span class="kpi-icon stitch-icon-primary"><i class="bi bi-graph-up-arrow"></i></span>
            </div>
            <div class="h4 fw-bold mb-1 tabular-nums"><?= View::formatInr($kpis['today_sales'] ?? '0.00') ?></div>
            <div class="small text-success">Posted sales revenue</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Today's Purchases</span>
                <span class="kpi-icon stitch-icon-secondary"><i class="bi bi-bag-check"></i></span>
            </div>
            <div class="h4 fw-bold mb-1 tabular-nums"><?= View::formatInr($kpis['today_purchases'] ?? '0.00') ?></div>
            <div class="small text-muted">Supplier bills posted</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Today's Collections</span>
                <span class="kpi-icon stitch-icon-success"><i class="bi bi-cash-coin"></i></span>
            </div>
            <div class="h4 fw-bold mb-1 tabular-nums"><?= View::formatInr($kpis['today_collections'] ?? '0.00') ?></div>
            <div class="small text-success">POS + Khata receipts</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Today's Expenses</span>
                <span class="kpi-icon stitch-icon-warning"><i class="bi bi-wallet2"></i></span>
            </div>
            <div class="h4 fw-bold mb-1 tabular-nums"><?= View::formatInr($kpis['today_expenses'] ?? '0.00') ?></div>
            <div class="small text-muted">Voucher posted</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Customer Outstanding</span>
                <span class="kpi-icon stitch-icon-danger"><i class="bi bi-person-exclamation"></i></span>
            </div>
            <div class="h4 fw-bold text-danger mb-0 tabular-nums"><?= View::formatInr($kpis['customer_outstanding'] ?? '0.00') ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Supplier Outstanding</span>
                <span class="kpi-icon stitch-icon-warning"><i class="bi bi-truck"></i></span>
            </div>
            <div class="h4 fw-bold mb-0 tabular-nums" style="color:#855300;"><?= View::formatInr($kpis['supplier_outstanding'] ?? '0.00') ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Cash &amp; Bank Balance</span>
                <span class="kpi-icon stitch-icon-accent"><i class="bi bi-bank"></i></span>
            </div>
            <div class="h4 fw-bold mb-0 tabular-nums" style="color:#0D9488;">
                <?= View::formatInr((float) ($kpis['cash_balance'] ?? 0) + (float) ($kpis['bank_balance'] ?? 0)) ?>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-medium">Stock Valuation</span>
                <span class="kpi-icon stitch-icon-primary"><i class="bi bi-boxes"></i></span>
            </div>
            <div class="h4 fw-bold text-primary mb-0 tabular-nums"><?= View::formatInr($kpis['stock_valuation'] ?? '0.00') ?></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6">
        <div class="kpi-card d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small fw-medium">FY Gross Profit</div>
                <div class="h4 fw-bold text-success mt-1 mb-0 tabular-nums"><?= View::formatInr($kpis['gross_profit'] ?? '0.00') ?></div>
            </div>
            <span class="kpi-icon stitch-icon-success"><i class="bi bi-currency-rupee"></i></span>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="kpi-card d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small fw-medium">FY Net Profit</div>
                <div class="h4 fw-bold <?= (float) ($kpis['net_profit'] ?? 0) >= 0 ? 'text-primary' : 'text-danger' ?> mt-1 mb-0 tabular-nums"><?= View::formatInr($kpis['net_profit'] ?? '0.00') ?></div>
            </div>
            <span class="kpi-icon stitch-icon-primary"><i class="bi bi-calculator"></i></span>
        </div>
    </div>
</div>

<!-- Chart & System Readiness -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>6-Month Sales vs. Purchases Trend</span>
                <span class="badge rounded-pill border text-dark bg-light">Live DB Query</span>
            </div>
            <div class="p-3" style="height: 300px;">
                <canvas id="monthlySalesPurchaseChart" data-series="<?= View::e($chartJson) ?>"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <span><i class="bi bi-hdd-rack me-2 text-primary"></i>System Overview</span>
            </div>
            <div class="p-3">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>Active Web Users</span>
                        <span class="badge rounded-pill text-bg-primary tabular-nums"><?= (int) ($stats['active_users'] ?? 0) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>Authorized Sync Devices</span>
                        <span class="badge rounded-pill tabular-nums" style="background:#B3FFF3;color:#00201D;"><?= (int) ($stats['authorized_devices'] ?? 0) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>Catalog Products</span>
                        <span class="badge rounded-pill text-bg-secondary tabular-nums"><?= (int) ($stats['total_products'] ?? 0) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>Business State</span>
                        <span class="fw-medium font-monospace small"><?= View::e(($biz['state_name'] ?? '') . ' (' . ($biz['state_code'] ?? '') . ')') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>Currency &amp; Timezone</span>
                        <span class="fw-medium font-monospace small">INR (₹) / IST</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Recent Audit Activity -->
<div class="erp-card">
    <div class="erp-card-header">
        <span><i class="bi bi-clock-history me-2 text-primary"></i>Recent System Activity</span>
        <?php if (Auth::can('users.view')): ?>
            <a href="<?= View::url('/audit-logs') ?>" class="btn btn-sm btn-outline-secondary">View All Logs</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Timestamp (IST)</th>
                    <th>User</th>
                    <th>Module</th>
                    <th>Action</th>
                    <th>Description</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No audit events recorded yet.</td></tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="small text-nowrap tabular-nums"><?= View::formatDate($log['created_at'], true) ?></td>
                        <td class="fw-medium"><?= View::e($log['user_name'] ?? 'System') ?></td>
                        <td><span class="badge text-bg-light border font-monospace"><?= View::e($log['module']) ?></span></td>
                        <td class="small fw-medium"><?= View::e($log['action']) ?></td>
                        <td class="small"><?= View::e($log['description']) ?></td>
                        <td class="small text-muted font-monospace"><?= View::e($log['ip_address'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
