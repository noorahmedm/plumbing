-- ============================================================================
-- Phase 1 Seed Data (Idempotent)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

-- 1. Default Business
INSERT INTO `businesses` (
    `id`, `name`, `legal_name`, `gstin`, `pan`, `state_name`, `state_code`,
    `phone`, `email`, `address_line1`, `city`, `pincode`,
    `currency_code`, `currency_symbol`, `invoice_footer`, `is_active`
) VALUES (
    1,
    'Shree Ganesh Plumbing & Sanitaryware',
    'Shree Ganesh Plumbing & Sanitaryware Pvt. Ltd.',
    '27AABCS1429B1Z5',
    'AABCS1429B',
    'Maharashtra',
    '27',
    '+91 98200 00000',
    'owner@plumbing.local',
    'Shop No. 12, Industrial Hardware Market, MIDC Road',
    'Pune',
    '411019',
    'INR',
    '₹',
    'Goods once sold will be returned only in unused condition within 7 days with original invoice. Subject to Pune jurisdiction.',
    1
) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 2. Default Financial Year (April 2026 - March 2027)
INSERT INTO `financial_years` (`id`, `business_id`, `label`, `start_date`, `end_date`, `is_current`, `is_closed`)
VALUES (1, 1, '2026-27', '2026-04-01', '2027-03-31', 1, 0)
ON DUPLICATE KEY UPDATE `is_current` = VALUES(`is_current`);

-- 3. Default Business Settings
INSERT INTO `business_settings` (`business_id`, `setting_key`, `setting_value`, `value_type`, `setting_group`) VALUES
(1, 'date_format', 'd-m-Y', 'string', 'general'),
(1, 'timezone', 'Asia/Kolkata', 'string', 'general'),
(1, 'tax_mode', 'exclusive', 'string', 'tax'),
(1, 'gst_enabled', '1', 'boolean', 'tax'),
(1, 'allow_non_gst_billing', '1', 'boolean', 'tax'),
(1, 'allow_negative_stock', '0', 'boolean', 'inventory'),
(1, 'default_invoice_template', 'a4_standard', 'string', 'invoicing'),
(1, 'thermal_paper_width', '80mm', 'string', 'invoicing'),
(1, 'low_stock_alert_enabled', '1', 'boolean', 'notifications')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- 4. Default Invoice Sequences for FY 2026-27
INSERT INTO `invoice_sequences` (`business_id`, `financial_year_id`, `document_type`, `prefix`, `next_number`, `padding`) VALUES
(1, 1, 'sale_gst', 'INV/26-27/', 1, 4),
(1, 1, 'sale_non_gst', 'EST/26-27/', 1, 4),
(1, 1, 'quotation', 'QTN/26-27/', 1, 4),
(1, 1, 'purchase', 'PUR/26-27/', 1, 4),
(1, 1, 'receipt', 'RCT/26-27/', 1, 4),
(1, 1, 'payment', 'PAY/26-27/', 1, 4),
(1, 1, 'credit_note', 'CN/26-27/', 1, 4),
(1, 1, 'debit_note', 'DN/26-27/', 1, 4),
(1, 1, 'challan', 'DC/26-27/', 1, 4)
ON DUPLICATE KEY UPDATE `prefix` = VALUES(`prefix`);

-- 5. Roles
INSERT INTO `roles` (`id`, `business_id`, `slug`, `name`, `description`, `is_system`) VALUES
(1, 1, 'owner', 'Owner / Super Admin', 'Full unrestricted access to web ERP, accounting, settings, and Android app', 1),
(2, 1, 'manager', 'Store Manager', 'Manages inventory, purchases, sales, customers, and suppliers', 1),
(3, 1, 'cashier', 'POS Cashier', 'Handles retail/wholesale billing, receipts, and product lookup', 1),
(4, 1, 'accountant', 'Accountant', 'Manages vouchers, ledgers, expenses, banking, and GST reports', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 6. Granular Permissions
INSERT INTO `permissions` (`slug`, `module`, `name`, `description`) VALUES
('dashboard.view', 'dashboard', 'View Dashboard', 'View executive KPI dashboard and summaries'),
('settings.view', 'settings', 'View Business Settings', 'View business profile, GSTIN, and financial year settings'),
('settings.manage', 'settings', 'Manage Business Settings', 'Update business settings, bank details, and invoice templates'),
('users.view', 'users', 'View Users & Audit Logs', 'View user accounts, roles, login sessions, and audit logs'),
('users.manage', 'users', 'Manage Users & Roles', 'Create, edit, activate/deactivate users and assign roles/permissions'),
('devices.manage', 'users', 'Manage Android Devices', 'Authorize or revoke owner Android devices and API tokens'),
('products.view', 'products', 'View Products', 'View product catalog, prices, and units'),
('products.manage', 'products', 'Manage Products', 'Create and edit products, categories, brands, and units'),
('inventory.view', 'inventory', 'View Inventory', 'View stock balances, cut-length lots, and movements'),
('inventory.manage', 'inventory', 'Manage Inventory', 'Adjust stock, verify physical counts, and transfer stock'),
('purchases.view', 'purchases', 'View Purchases', 'View suppliers, purchase orders, and purchase bills'),
('purchases.manage', 'purchases', 'Manage Purchases', 'Create purchases, goods receipts, and purchase returns'),
('sales.view', 'sales', 'View Sales', 'View invoices, quotations, and customer ledgers'),
('sales.create', 'sales', 'Create Sales & POS', 'Create retail/wholesale bills and collect payments'),
('sales.reverse', 'sales', 'Cancel / Reverse Sales', 'Authorize sales returns, credit notes, and reversals'),
('accounting.view', 'accounting', 'View Accounting', 'View vouchers, ledgers, P&L, and balance sheet'),
('accounting.manage', 'accounting', 'Manage Accounting', 'Post vouchers, expenses, and bank reconciliations'),
('gst.view', 'gst', 'View GST Reports', 'View GSTR-1, GSTR-3B preparation, and tax registers'),
('reports.view', 'reports', 'View All Reports', 'Access and export analytical and financial reports'),
('backups.manage', 'system', 'Manage Backups', 'Create, download, and restore database backups')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 7. Role Permissions Mapping
-- Owner gets all permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `id` FROM `permissions`;

-- Manager permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, `id` FROM `permissions`
WHERE `slug` IN (
    'dashboard.view', 'products.view', 'products.manage',
    'inventory.view', 'inventory.manage', 'purchases.view', 'purchases.manage',
    'sales.view', 'sales.create', 'sales.reverse', 'reports.view', 'gst.view'
);

-- Cashier permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, `id` FROM `permissions`
WHERE `slug` IN ('dashboard.view', 'products.view', 'inventory.view', 'sales.view', 'sales.create');

-- Accountant permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 4, `id` FROM `permissions`
WHERE `slug` IN (
    'dashboard.view', 'purchases.view', 'sales.view',
    'accounting.view', 'accounting.manage', 'gst.view', 'reports.view'
);

-- 8. Default Owner User (Password: Owner@12345)
INSERT INTO `users` (
    `id`, `business_id`, `role_id`, `full_name`, `username`, `email`, `phone`,
    `password_hash`, `is_owner`, `is_active`, `must_change_password`
) VALUES (
    1,
    1,
    1,
    'Rajesh Sharma (Owner)',
    'owner',
    'owner@plumbing.local',
    '+91 98200 00000',
    '$2y$10$pPib4Qfi8iKoaSPIvFzP/e7SWNcgDClLIHbP3kHOFUp5imGZewc6C',
    1,
    1,
    0
) ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);

-- 9. System App Settings
INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES
('schema_phase', '1'),
('app_version', '1.0.0-phase1')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);
