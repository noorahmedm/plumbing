<?php
declare(strict_types=1);

use App\Controllers\Api\V1\AccountingController as ApiAccountingController;
use App\Controllers\Api\V1\AuthController as ApiAuthController;
use App\Controllers\Api\V1\DashboardController as ApiDashboardController;
use App\Controllers\Api\V1\HealthController as ApiHealthController;
use App\Controllers\Api\V1\InventoryController as ApiInventoryController;
use App\Controllers\Api\V1\KhataController as ApiKhataController;
use App\Controllers\Api\V1\ProductController as ApiProductController;
use App\Controllers\Api\V1\PurchaseController as ApiPurchaseController;
use App\Controllers\Api\V1\ReportController as ApiReportController;
use App\Controllers\Api\V1\SalesController as ApiSalesController;
use App\Controllers\Api\V1\SyncController as ApiSyncController;
use App\Controllers\Web\AccountingController;
use App\Controllers\Web\AuthController;
use App\Controllers\Web\BankingController;
use App\Controllers\Web\CatalogController;
use App\Controllers\Web\CustomerController;
use App\Controllers\Web\DashboardController;
use App\Controllers\Web\DocumentController;
use App\Controllers\Web\ExpenseController;
use App\Controllers\Web\InventoryController;
use App\Controllers\Web\KhataController;
use App\Controllers\Web\ProductController;
use App\Controllers\Web\PurchaseController;
use App\Controllers\Web\PwaController;
use App\Controllers\Web\ReportController;
use App\Controllers\Web\SalesController;
use App\Controllers\Web\SettingsController;
use App\Controllers\Web\SupplierController;
use App\Controllers\Web\SystemController;
use App\Controllers\Web\UsersController;
use App\Core\Router;
use App\Middleware\ApiAuthMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\PermissionMiddleware;

return static function (Router $router): void {
    // Public Web Auth & PWA Manifest Routes
    $router->get('/', [AuthController::class, 'home']);
    $router->get('/manifest.webmanifest', [PwaController::class, 'manifest']);
    $router->post('/pwa/sync-batch', [PwaController::class, 'syncBatch'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
    $router->post('/forgot-password', [AuthController::class, 'requestReset'], [CsrfMiddleware::class]);
    $router->post('/reset-password', [AuthController::class, 'resetPassword'], [CsrfMiddleware::class]);

    // Authenticated Web Routes
    $router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->get('/profile/password', [AuthController::class, 'showChangePassword'], [AuthMiddleware::class]);
    $router->post('/profile/password', [AuthController::class, 'changePassword'], [AuthMiddleware::class, CsrfMiddleware::class]);

    $router->get('/dashboard', [DashboardController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'dashboard.view'],
    ]);

    // Business Settings
    $router->get('/settings/business', [SettingsController::class, 'business'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'settings.view'],
    ]);
    $router->post('/settings/business', [SettingsController::class, 'updateBusiness'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'settings.manage'],
    ]);

    // Users, Roles, Devices & Audit Logs
    $router->get('/users', [UsersController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'users.view'],
    ]);
    $router->post('/users', [UsersController::class, 'store'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'users.manage'],
    ]);
    $router->post('/users/{id}/update', [UsersController::class, 'update'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'users.manage'],
    ]);
    $router->post('/users/roles/{id}/permissions', [UsersController::class, 'updateRolePermissions'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'users.manage'],
    ]);
    $router->post('/users/devices/{id}/toggle', [UsersController::class, 'toggleDevice'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'devices.manage'],
    ]);
    $router->get('/audit-logs', [UsersController::class, 'auditLogs'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'users.view'],
    ]);

    // Phase 2: Catalog Masters & Products
    $router->get('/catalog/masters', [CatalogController::class, 'masters'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->post('/catalog/categories', [CatalogController::class, 'storeCategory'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'products.manage'],
    ]);
    $router->post('/catalog/brands', [CatalogController::class, 'storeBrand'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'products.manage'],
    ]);
    $router->post('/catalog/units', [CatalogController::class, 'storeUnit'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'products.manage'],
    ]);
    $router->post('/catalog/tax-rates', [CatalogController::class, 'storeTaxRate'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'products.manage'],
    ]);

    $router->get('/products', [ProductController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->get('/products/create', [ProductController::class, 'create'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'products.manage'],
    ]);
    $router->post('/products', [ProductController::class, 'store'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'products.manage'],
    ]);
    $router->get('/products/{id}', [ProductController::class, 'show'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->get('/products/{id}/edit', [ProductController::class, 'edit'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'products.manage'],
    ]);
    $router->post('/products/{id}/update', [ProductController::class, 'update'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'products.manage'],
    ]);

    // Phase 3: Inventory Engine
    $router->get('/inventory', [InventoryController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.view'],
    ]);
    $router->get('/inventory/lots', [InventoryController::class, 'lots'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.view'],
    ]);
    $router->get('/inventory/movements', [InventoryController::class, 'movements'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.view'],
    ]);
    $router->get('/inventory/adjustments', [InventoryController::class, 'adjustments'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.manage'],
    ]);
    $router->post('/inventory/adjustments', [InventoryController::class, 'storeAdjustment'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'inventory.manage'],
    ]);
    $router->post('/inventory/transfers', [InventoryController::class, 'storeTransfer'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'inventory.manage'],
    ]);
    $router->post('/inventory/counts', [InventoryController::class, 'storePhysicalCount'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'inventory.manage'],
    ]);
    $router->get('/inventory/warehouses', [InventoryController::class, 'warehouses'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.view'],
    ]);
    $router->post('/inventory/warehouses', [InventoryController::class, 'storeWarehouse'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'inventory.manage'],
    ]);
    $router->post('/inventory/locations', [InventoryController::class, 'storeLocation'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'inventory.manage'],
    ]);

    // Phase 4: Suppliers & Purchase Management
    $router->get('/suppliers', [SupplierController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.view'],
    ]);
    $router->post('/suppliers', [SupplierController::class, 'store'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'purchases.manage'],
    ]);
    $router->get('/suppliers/{id}/ledger', [SupplierController::class, 'ledger'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.view'],
    ]);
    $router->post('/suppliers/{id}/payments', [SupplierController::class, 'recordPayment'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'purchases.manage'],
    ]);

    $router->get('/purchases', [PurchaseController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.view'],
    ]);
    $router->get('/purchases/create', [PurchaseController::class, 'create'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.manage'],
    ]);
    $router->post('/purchases', [PurchaseController::class, 'store'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'purchases.manage'],
    ]);
    $router->get('/purchases/orders', [PurchaseController::class, 'orders'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.view'],
    ]);
    $router->post('/purchases/orders', [PurchaseController::class, 'storeOrder'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'purchases.manage'],
    ]);
    $router->get('/purchases/returns', [PurchaseController::class, 'returns'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.view'],
    ]);
    $router->post('/purchases/returns', [PurchaseController::class, 'storeReturn'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'purchases.manage'],
    ]);
    $router->get('/purchases/{id}', [PurchaseController::class, 'show'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.view'],
    ]);

    // Phase 5: Customers, POS, Sales, Quotations, Challans & Returns
    $router->get('/customers', [CustomerController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/customers', [CustomerController::class, 'store'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);

    $router->get('/pos', [SalesController::class, 'pos'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);
    $router->get('/sales', [SalesController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/sales', [SalesController::class, 'store'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);
    $router->get('/sales/quotations', [SalesController::class, 'quotations'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/sales/quotations', [SalesController::class, 'storeQuotation'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);
    $router->get('/sales/returns', [SalesController::class, 'returns'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/sales/returns', [SalesController::class, 'storeReturn'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.reverse'],
    ]);
    $router->get('/sales/challans', [SalesController::class, 'challans'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/sales/challans', [SalesController::class, 'storeChallan'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);
    $router->get('/sales/{id}', [SalesController::class, 'show'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/sales/{id}/cancel', [SalesController::class, 'cancel'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.reverse'],
    ]);

    // Phase 6: Customer Khata, Receipts, Credit Limits & Overdue
    $router->get('/khata', [KhataController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->get('/khata/overdue', [KhataController::class, 'overdue'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->get('/khata/customers/{id}', [KhataController::class, 'show'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/khata/customers/{id}/receipts', [KhataController::class, 'storeReceipt'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);
    $router->post('/khata/receipts/{id}/reverse', [KhataController::class, 'reverseReceipt'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.reverse'],
    ]);
    $router->post('/khata/customers/{id}/adjustments', [KhataController::class, 'storeAdjustment'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.reverse'],
    ]);
    $router->post('/khata/customers/{id}/credit-limit', [KhataController::class, 'updateCreditPolicy'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.reverse'],
    ]);

    // Phase 7: Double-Entry Accounting, Expenses & Banking
    $router->get('/accounting/accounts', [AccountingController::class, 'accounts'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);
    $router->get('/accounting/vouchers', [AccountingController::class, 'vouchers'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);
    $router->post('/accounting/vouchers', [AccountingController::class, 'storeVoucher'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'accounting.manage'],
    ]);
    $router->post('/accounting/vouchers/{id}/reverse', [AccountingController::class, 'reverseVoucher'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'accounting.manage'],
    ]);
    $router->get('/accounting/ledger', [AccountingController::class, 'ledger'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);
    $router->get('/accounting/statements', [AccountingController::class, 'statements'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);

    $router->get('/expenses', [ExpenseController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);
    $router->post('/expenses', [ExpenseController::class, 'store'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'accounting.manage'],
    ]);

    $router->get('/banking', [BankingController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);
    $router->post('/banking/contra', [BankingController::class, 'storeContra'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'accounting.manage'],
    ]);
    $router->post('/banking/charges', [BankingController::class, 'storeBankCharge'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'accounting.manage'],
    ]);
    $router->post('/banking/transactions/{id}/reconcile', [BankingController::class, 'toggleReconcile'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'accounting.manage'],
    ]);

    // Phase 8: GST Reports, Operational Reports, Documents, Print, PDF, Notifications & Backups
    $router->get('/reports', [ReportController::class, 'index'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'reports.view'],
    ]);
    $router->get('/reports/gst', [ReportController::class, 'gst'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'gst.view'],
    ]);
    $router->get('/reports/export', [ReportController::class, 'exportCsv'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'reports.view'],
    ]);

    $router->get('/documents/invoice/{id}/print', [DocumentController::class, 'printInvoice'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->get('/documents/invoice/{id}/pdf', [DocumentController::class, 'downloadInvoicePdf'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->get('/documents/customer/{id}/pdf', [DocumentController::class, 'downloadCustomerStatementPdf'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->get('/documents/barcodes', [DocumentController::class, 'barcodes'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->post('/documents/share/create', [DocumentController::class, 'createShareLink'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->get('/share/{token}', [DocumentController::class, 'viewSharedDocument']);

    $router->get('/notifications', [SystemController::class, 'notifications'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'dashboard.view'],
    ]);
    $router->post('/notifications/{id}/read', [SystemController::class, 'markNotificationRead'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'dashboard.view'],
    ]);

    $router->get('/backups', [SystemController::class, 'backups'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'backups.manage'],
    ]);
    $router->post('/backups/create', [SystemController::class, 'createBackup'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'backups.manage'],
    ]);
    $router->get('/backups/{id}/download', [SystemController::class, 'downloadBackup'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'backups.manage'],
    ]);
    $router->post('/backups/{id}/restore', [SystemController::class, 'restoreBackup'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'backups.manage'],
    ]);
    $router->get('/sync-conflicts', [SystemController::class, 'syncConflicts'], [
        AuthMiddleware::class,
        [PermissionMiddleware::class, 'devices.manage'],
    ]);
    $router->post('/sync-conflicts/{id}/resolve', [SystemController::class, 'resolveSyncConflict'], [
        AuthMiddleware::class,
        CsrfMiddleware::class,
        [PermissionMiddleware::class, 'devices.manage'],
    ]);

    // REST API v1
    $router->get('/api/v1/health', [ApiHealthController::class, 'index']);
    $router->post('/api/v1/auth/login', [ApiAuthController::class, 'login']);
    $router->get('/api/v1/auth/me', [ApiAuthController::class, 'me'], [ApiAuthMiddleware::class]);
    $router->post('/api/v1/auth/logout', [ApiAuthController::class, 'logout'], [ApiAuthMiddleware::class]);
    $router->get('/api/v1/dashboard', [ApiDashboardController::class, 'index'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'dashboard.view'],
    ]);

    // Phase 2 API v1: Catalog & Products
    $router->get('/api/v1/categories', [ApiProductController::class, 'categories'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->get('/api/v1/brands', [ApiProductController::class, 'brands'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->get('/api/v1/units', [ApiProductController::class, 'units'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->get('/api/v1/tax-rates', [ApiProductController::class, 'taxRates'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->get('/api/v1/products', [ApiProductController::class, 'index'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->post('/api/v1/products', [ApiProductController::class, 'store'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'products.manage'],
    ]);
    $router->get('/api/v1/products/barcode/{code}', [ApiProductController::class, 'byBarcode'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->get('/api/v1/products/{id}', [ApiProductController::class, 'show'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);
    $router->get('/api/v1/products/{id}/convert', [ApiProductController::class, 'convertUnit'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'products.view'],
    ]);

    // Phase 3 API v1: Inventory
    $router->get('/api/v1/inventory', [ApiInventoryController::class, 'index'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.view'],
    ]);
    $router->get('/api/v1/inventory/lots', [ApiInventoryController::class, 'lots'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.view'],
    ]);
    $router->get('/api/v1/inventory/movements', [ApiInventoryController::class, 'movements'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.view'],
    ]);
    $router->get('/api/v1/inventory/low-stock', [ApiInventoryController::class, 'lowStock'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.view'],
    ]);
    $router->post('/api/v1/inventory/adjustments', [ApiInventoryController::class, 'adjust'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.manage'],
    ]);
    $router->post('/api/v1/inventory/transfers', [ApiInventoryController::class, 'transfer'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'inventory.manage'],
    ]);

    // Phase 4 API v1: Suppliers & Purchases
    $router->get('/api/v1/suppliers', [ApiPurchaseController::class, 'suppliers'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.view'],
    ]);
    $router->post('/api/v1/suppliers', [ApiPurchaseController::class, 'storeSupplier'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.manage'],
    ]);
    $router->get('/api/v1/suppliers/{id}/ledger', [ApiPurchaseController::class, 'supplierLedger'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.view'],
    ]);
    $router->get('/api/v1/purchases', [ApiPurchaseController::class, 'index'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.view'],
    ]);
    $router->post('/api/v1/purchases', [ApiPurchaseController::class, 'store'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.manage'],
    ]);
    $router->get('/api/v1/purchases/{id}', [ApiPurchaseController::class, 'show'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.view'],
    ]);
    $router->post('/api/v1/purchases/{id}/payments', [ApiPurchaseController::class, 'recordPayment'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.manage'],
    ]);
    $router->post('/api/v1/purchase-returns', [ApiPurchaseController::class, 'storeReturn'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'purchases.manage'],
    ]);

    // Phase 5 API v1: Customers, Sales & Quotations
    $router->get('/api/v1/customers', [ApiSalesController::class, 'customers'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/api/v1/customers', [ApiSalesController::class, 'storeCustomer'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);
    $router->get('/api/v1/sales', [ApiSalesController::class, 'index'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/api/v1/sales', [ApiSalesController::class, 'store'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);
    $router->get('/api/v1/sales/{id}', [ApiSalesController::class, 'show'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/api/v1/sales/{id}/cancel', [ApiSalesController::class, 'cancel'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.reverse'],
    ]);
    $router->post('/api/v1/sales-returns', [ApiSalesController::class, 'storeReturn'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.reverse'],
    ]);
    $router->get('/api/v1/quotations', [ApiSalesController::class, 'quotations'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/api/v1/quotations', [ApiSalesController::class, 'storeQuotation'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);

    // Phase 6 API v1: Khata & Payment Collection
    $router->get('/api/v1/khata', [ApiKhataController::class, 'index'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->get('/api/v1/khata/overdue', [ApiKhataController::class, 'overdue'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->get('/api/v1/khata/customers/{id}', [ApiKhataController::class, 'show'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);
    $router->post('/api/v1/khata/customers/{id}/receipts', [ApiKhataController::class, 'storeReceipt'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.create'],
    ]);
    $router->post('/api/v1/khata/customers/{id}/adjustments', [ApiKhataController::class, 'storeAdjustment'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.reverse'],
    ]);

    // Phase 7 API v1: Accounting & Expenses
    $router->get('/api/v1/accounting/trial-balance', [ApiAccountingController::class, 'trialBalance'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);
    $router->get('/api/v1/accounting/pnl', [ApiAccountingController::class, 'pnl'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);
    $router->get('/api/v1/accounting/balance-sheet', [ApiAccountingController::class, 'balanceSheet'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);
    $router->get('/api/v1/accounting/daybook', [ApiAccountingController::class, 'daybook'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);
    $router->get('/api/v1/expenses', [ApiAccountingController::class, 'expenses'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.view'],
    ]);
    $router->post('/api/v1/expenses', [ApiAccountingController::class, 'storeExpense'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'accounting.manage'],
    ]);

    // Phase 8 API v1: Reports, Notifications & PDF
    $router->get('/api/v1/reports/gst', [ApiReportController::class, 'gst'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'gst.view'],
    ]);
    $router->get('/api/v1/reports/operational', [ApiReportController::class, 'operational'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'reports.view'],
    ]);
    $router->get('/api/v1/notifications', [ApiReportController::class, 'notifications'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'dashboard.view'],
    ]);
    $router->get('/api/v1/documents/invoice/{id}/pdf', [ApiReportController::class, 'invoicePdf'], [
        ApiAuthMiddleware::class,
        [PermissionMiddleware::class, 'sales.view'],
    ]);

    // Phase 10 API v1: Offline Synchronization
    $router->post('/api/v1/sync/batch', [ApiSyncController::class, 'batch'], [
        ApiAuthMiddleware::class,
    ]);
    $router->get('/api/v1/sync/status', [ApiSyncController::class, 'status'], [
        ApiAuthMiddleware::class,
    ]);
    $router->get('/api/v1/sync/pull', [ApiSyncController::class, 'pull'], [
        ApiAuthMiddleware::class,
    ]);
};
