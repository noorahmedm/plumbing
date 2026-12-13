<?php
use App\Core\Auth;
use App\Core\View;

$current = $currentPath ?? '';
$linkClass = static fn(string $path): string => 'erp-nav-link' . ($current === $path ? ' active' : '');
?>
<div class="nav-section-title">Core</div>
<?php if (Auth::can('dashboard.view')): ?>
    <a href="<?= View::url('/dashboard') ?>" class="<?= $linkClass('/dashboard') ?>">
        <i class="bi bi-speedometer2"></i>
        <span class="nav-label">Dashboard</span>
    </a>
<?php endif; ?>
<?php if (Auth::can('sales.create')): ?>
    <a href="<?= View::url('/pos') ?>" class="<?= $linkClass('/pos') ?>">
        <i class="bi bi-cart-check"></i>
        <span class="nav-label">POS Billing</span>
    </a>
<?php endif; ?>

<?php if (Auth::can('sales.view')): ?>
<div class="nav-section-title">Sales &amp; Customers</div>
    <a href="<?= View::url('/sales') ?>" class="<?= $linkClass('/sales') ?>">
        <i class="bi bi-receipt"></i>
        <span class="nav-label">Sales Invoices</span>
    </a>
    <a href="<?= View::url('/sales/quotations') ?>" class="<?= $linkClass('/sales/quotations') ?>">
        <i class="bi bi-file-earmark-text"></i>
        <span class="nav-label">Quotations</span>
    </a>
    <a href="<?= View::url('/sales/challans') ?>" class="<?= $linkClass('/sales/challans') ?>">
        <i class="bi bi-file-earmark-ruled"></i>
        <span class="nav-label">Delivery Challans</span>
    </a>
    <a href="<?= View::url('/sales/returns') ?>" class="<?= $linkClass('/sales/returns') ?>">
        <i class="bi bi-arrow-return-right"></i>
        <span class="nav-label">Sales Returns</span>
    </a>
    <a href="<?= View::url('/customers') ?>" class="<?= $linkClass('/customers') ?>">
        <i class="bi bi-person-badge"></i>
        <span class="nav-label">Customers</span>
    </a>
    <a href="<?= View::url('/khata') ?>" class="<?= $linkClass('/khata') ?>">
        <i class="bi bi-wallet2"></i>
        <span class="nav-label">Customer Khata</span>
    </a>
    <a href="<?= View::url('/khata/overdue') ?>" class="<?= $linkClass('/khata/overdue') ?>">
        <i class="bi bi-alarm"></i>
        <span class="nav-label">Overdue Receivables</span>
    </a>
<?php endif; ?>

<div class="nav-section-title">Catalog &amp; Units</div>
<?php if (Auth::can('products.view')): ?>
    <a href="<?= View::url('/products') ?>" class="<?= $linkClass('/products') ?>">
        <i class="bi bi-box-seam"></i>
        <span class="nav-label">Products &amp; Variants</span>
    </a>
    <a href="<?= View::url('/catalog/masters') ?>" class="<?= $linkClass('/catalog/masters') ?>">
        <i class="bi bi-tags"></i>
        <span class="nav-label">Categories, Brands &amp; Units</span>
    </a>
<?php endif; ?>

<?php if (Auth::can('inventory.view')): ?>
<div class="nav-section-title">Inventory &amp; Pipes</div>
    <a href="<?= View::url('/inventory') ?>" class="<?= $linkClass('/inventory') ?>">
        <i class="bi bi-boxes"></i>
        <span class="nav-label">Stock Balances</span>
    </a>
    <a href="<?= View::url('/inventory/lots') ?>" class="<?= $linkClass('/inventory/lots') ?>">
        <i class="bi bi-rulers"></i>
        <span class="nav-label">Cut-Length Pipe Lots</span>
    </a>
    <a href="<?= View::url('/inventory/movements') ?>" class="<?= $linkClass('/inventory/movements') ?>">
        <i class="bi bi-arrow-left-right"></i>
        <span class="nav-label">Stock Movements</span>
    </a>
    <?php if (Auth::can('inventory.manage')): ?>
    <a href="<?= View::url('/inventory/adjustments') ?>" class="<?= $linkClass('/inventory/adjustments') ?>">
        <i class="bi bi-sliders2"></i>
        <span class="nav-label">Adjustments &amp; Transfers</span>
    </a>
    <?php endif; ?>
    <a href="<?= View::url('/inventory/warehouses') ?>" class="<?= $linkClass('/inventory/warehouses') ?>">
        <i class="bi bi-building"></i>
        <span class="nav-label">Warehouses</span>
    </a>
<?php endif; ?>

<?php if (Auth::can('purchases.view')): ?>
<div class="nav-section-title">Purchases &amp; Suppliers</div>
    <a href="<?= View::url('/purchases') ?>" class="<?= $linkClass('/purchases') ?>">
        <i class="bi bi-receipt-cutoff"></i>
        <span class="nav-label">Purchase Bills</span>
    </a>
    <a href="<?= View::url('/purchases/orders') ?>" class="<?= $linkClass('/purchases/orders') ?>">
        <i class="bi bi-clipboard-plus"></i>
        <span class="nav-label">Purchase Orders</span>
    </a>
    <a href="<?= View::url('/purchases/returns') ?>" class="<?= $linkClass('/purchases/returns') ?>">
        <i class="bi bi-arrow-return-left"></i>
        <span class="nav-label">Purchase Returns</span>
    </a>
    <a href="<?= View::url('/suppliers') ?>" class="<?= $linkClass('/suppliers') ?>">
        <i class="bi bi-truck"></i>
        <span class="nav-label">Suppliers &amp; Ledgers</span>
    </a>
<?php endif; ?>

<?php if (Auth::can('accounting.view')): ?>
<div class="nav-section-title">Accounting &amp; Finance</div>
    <a href="<?= View::url('/accounting/statements') ?>" class="<?= $linkClass('/accounting/statements') ?>">
        <i class="bi bi-journal-check"></i>
        <span class="nav-label">Financial Statements</span>
    </a>
    <a href="<?= View::url('/accounting/vouchers') ?>" class="<?= $linkClass('/accounting/vouchers') ?>">
        <i class="bi bi-journal-text"></i>
        <span class="nav-label">Daybook &amp; Vouchers</span>
    </a>
    <a href="<?= View::url('/accounting/ledger') ?>" class="<?= $linkClass('/accounting/ledger') ?>">
        <i class="bi bi-book"></i>
        <span class="nav-label">General Ledger</span>
    </a>
    <a href="<?= View::url('/accounting/accounts') ?>" class="<?= $linkClass('/accounting/accounts') ?>">
        <i class="bi bi-diagram-3"></i>
        <span class="nav-label">Chart of Accounts</span>
    </a>
    <a href="<?= View::url('/banking') ?>" class="<?= $linkClass('/banking') ?>">
        <i class="bi bi-bank"></i>
        <span class="nav-label">Cash &amp; Bank</span>
    </a>
    <a href="<?= View::url('/expenses') ?>" class="<?= $linkClass('/expenses') ?>">
        <i class="bi bi-cash-stack"></i>
        <span class="nav-label">Expenses</span>
    </a>
<?php endif; ?>

<?php if (Auth::can('reports.view') || Auth::can('gst.view')): ?>
<div class="nav-section-title">Reports &amp; Printing</div>
    <?php if (Auth::can('gst.view')): ?>
    <a href="<?= View::url('/reports/gst') ?>" class="<?= $linkClass('/reports/gst') ?>">
        <i class="bi bi-file-earmark-spreadsheet"></i>
        <span class="nav-label">GST Reports (GSTR-1/3B)</span>
    </a>
    <?php endif; ?>
    <?php if (Auth::can('reports.view')): ?>
    <a href="<?= View::url('/reports') ?>" class="<?= $linkClass('/reports') ?>">
        <i class="bi bi-graph-up"></i>
        <span class="nav-label">Sales &amp; Stock Reports</span>
    </a>
    <?php endif; ?>
    <a href="<?= View::url('/documents/barcodes') ?>" class="<?= $linkClass('/documents/barcodes') ?>">
        <i class="bi bi-upc"></i>
        <span class="nav-label">Barcode Labels</span>
    </a>
<?php endif; ?>

<div class="nav-section-title">Administration</div>
    <a href="<?= View::url('/notifications') ?>" class="<?= $linkClass('/notifications') ?>">
        <i class="bi bi-bell"></i>
        <span class="nav-label">Alerts &amp; Notifications</span>
    </a>
<?php if (Auth::can('backups.manage')): ?>
    <a href="<?= View::url('/backups') ?>" class="<?= $linkClass('/backups') ?>">
        <i class="bi bi-database-check"></i>
        <span class="nav-label">Database Backups</span>
    </a>
<?php endif; ?>
<?php if (Auth::can('devices.manage')): ?>
    <a href="<?= View::url('/sync-conflicts') ?>" class="<?= $linkClass('/sync-conflicts') ?>">
        <i class="bi bi-arrow-repeat"></i>
        <span class="nav-label">Mobile Sync Conflicts</span>
    </a>
<?php endif; ?>
<?php if (Auth::can('settings.view')): ?>
    <a href="<?= View::url('/settings/business') ?>" class="<?= $linkClass('/settings/business') ?>">
        <i class="bi bi-building-gear"></i>
        <span class="nav-label">Business Settings</span>
    </a>
<?php endif; ?>

<?php if (Auth::can('users.view')): ?>
    <a href="<?= View::url('/users') ?>" class="<?= $linkClass('/users') ?>">
        <i class="bi bi-people"></i>
        <span class="nav-label">Users, Roles &amp; Devices</span>
    </a>
    <a href="<?= View::url('/audit-logs') ?>" class="<?= $linkClass('/audit-logs') ?>">
        <i class="bi bi-shield-check"></i>
        <span class="nav-label">Audit Logs</span>
    </a>
<?php endif; ?>

<a href="<?= View::url('/profile/password') ?>" class="<?= $linkClass('/profile/password') ?>">
    <i class="bi bi-key"></i>
    <span class="nav-label">Change Password</span>
</a>


