<?php
use App\Core\Auth;
use App\Core\View;

$current = $currentPath ?? '';
$tabs = [];

if (str_starts_with($current, '/pos') || str_starts_with($current, '/sales')) {
    if (Auth::can('sales.create')) {
        $tabs[] = ['label' => 'POS Terminal', 'url' => '/pos', 'icon' => 'bi-upc-scan'];
    }
    if (Auth::can('sales.view')) {
        $tabs[] = ['label' => 'Sales Invoices', 'url' => '/sales', 'icon' => 'bi-receipt'];
        $tabs[] = ['label' => 'Quotations', 'url' => '/sales/quotations', 'icon' => 'bi-file-earmark-text'];
        $tabs[] = ['label' => 'Delivery Challans', 'url' => '/sales/challans', 'icon' => 'bi-truck'];
        $tabs[] = ['label' => 'Sales Returns', 'url' => '/sales/returns', 'icon' => 'bi-arrow-return-right'];
    }
} elseif (str_starts_with($current, '/purchases') || str_starts_with($current, '/suppliers')) {
    if (Auth::can('purchases.view')) {
        $tabs[] = ['label' => 'Purchase Bills', 'url' => '/purchases', 'icon' => 'bi-receipt-cutoff'];
        $tabs[] = ['label' => 'Purchase Orders', 'url' => '/purchases/orders', 'icon' => 'bi-clipboard-check'];
        $tabs[] = ['label' => 'Debit Notes / Returns', 'url' => '/purchases/returns', 'icon' => 'bi-arrow-return-left'];
        $tabs[] = ['label' => 'Suppliers', 'url' => '/suppliers', 'icon' => 'bi-building'];
    }
} elseif (str_starts_with($current, '/inventory')) {
    if (Auth::can('inventory.view')) {
        $tabs[] = ['label' => 'Stock Balances', 'url' => '/inventory', 'icon' => 'bi-boxes'];
        $tabs[] = ['label' => 'Pipe Cut Lots', 'url' => '/inventory/lots', 'icon' => 'bi-rulers'];
        $tabs[] = ['label' => 'Movements Ledger', 'url' => '/inventory/movements', 'icon' => 'bi-arrow-left-right'];
        if (Auth::can('inventory.manage')) {
            $tabs[] = ['label' => 'Adjustments & Transfers', 'url' => '/inventory/adjustments', 'icon' => 'bi-sliders2'];
        }
        $tabs[] = ['label' => 'Warehouses & Racks', 'url' => '/inventory/warehouses', 'icon' => 'bi-geo-alt'];
    }
} elseif (str_starts_with($current, '/products') || str_starts_with($current, '/catalog') || str_starts_with($current, '/documents/barcodes')) {
    if (Auth::can('products.view')) {
        $tabs[] = ['label' => 'Products & Variants', 'url' => '/products', 'icon' => 'bi-box-seam'];
        $tabs[] = ['label' => 'Categories, Units & GST', 'url' => '/catalog/masters', 'icon' => 'bi-tags'];
        $tabs[] = ['label' => 'Barcode Labels', 'url' => '/documents/barcodes', 'icon' => 'bi-upc'];
    }
} elseif (str_starts_with($current, '/khata') || str_starts_with($current, '/customers')) {
    if (Auth::can('sales.view')) {
        $tabs[] = ['label' => 'Customer Khata', 'url' => '/khata', 'icon' => 'bi-wallet2'];
        $tabs[] = ['label' => 'Overdue Aging', 'url' => '/khata/overdue', 'icon' => 'bi-alarm'];
        $tabs[] = ['label' => 'Customer Directory', 'url' => '/customers', 'icon' => 'bi-people'];
    }
} elseif (str_starts_with($current, '/accounting') || str_starts_with($current, '/expenses') || str_starts_with($current, '/banking')) {
    if (Auth::can('accounting.view')) {
        $tabs[] = ['label' => 'Chart of Accounts', 'url' => '/accounting/accounts', 'icon' => 'bi-journal-bookmark'];
        $tabs[] = ['label' => 'Vouchers / Daybook', 'url' => '/accounting/vouchers', 'icon' => 'bi-journal-text'];
        $tabs[] = ['label' => 'General Ledger', 'url' => '/accounting/ledger', 'icon' => 'bi-list-columns'];
        $tabs[] = ['label' => 'Statements (P&L / BS)', 'url' => '/accounting/statements', 'icon' => 'bi-pie-chart'];
        $tabs[] = ['label' => 'Expenses', 'url' => '/expenses', 'icon' => 'bi-cash-stack'];
        $tabs[] = ['label' => 'Cash & Bank', 'url' => '/banking', 'icon' => 'bi-bank'];
    }
} elseif (str_starts_with($current, '/reports') || str_starts_with($current, '/notifications') || str_starts_with($current, '/backups') || str_starts_with($current, '/sync-conflicts') || str_starts_with($current, '/settings') || str_starts_with($current, '/users') || str_starts_with($current, '/audit-logs')) {
    if (Auth::can('reports.view')) {
        $tabs[] = ['label' => 'Operational Reports', 'url' => '/reports', 'icon' => 'bi-graph-up'];
        $tabs[] = ['label' => 'GST (GSTR-1/3B)', 'url' => '/reports/gst', 'icon' => 'bi-percent'];
    }
    if (Auth::can('devices.manage')) {
        $tabs[] = ['label' => 'Sync Queue', 'url' => '/sync-conflicts', 'icon' => 'bi-arrow-repeat'];
    }
    if (Auth::can('backups.manage')) {
        $tabs[] = ['label' => 'Backups', 'url' => '/backups', 'icon' => 'bi-database-check'];
    }
    if (Auth::can('settings.view')) {
        $tabs[] = ['label' => 'Business Settings', 'url' => '/settings/business', 'icon' => 'bi-building-gear'];
    }
    if (Auth::can('users.view')) {
        $tabs[] = ['label' => 'Users & Roles', 'url' => '/users', 'icon' => 'bi-people'];
        $tabs[] = ['label' => 'Audit Logs', 'url' => '/audit-logs', 'icon' => 'bi-shield-check'];
    }
}

if (!empty($tabs)):
?>
<div class="erp-subtabs" role="navigation" aria-label="Module Workspace Navigation">
    <div class="erp-subtabs-scroll">
        <?php foreach ($tabs as $t): ?>
            <?php $active = ($current === $t['url']) ? 'active' : ''; ?>
            <a href="<?= View::url($t['url']) ?>" class="erp-subtab-link <?= $active ?>">
                <i class="bi <?= View::e($t['icon']) ?>"></i>
                <span><?= View::e($t['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
