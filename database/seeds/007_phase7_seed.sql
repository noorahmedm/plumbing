-- ============================================================================
-- Phase 7 Seed Data: Chart of Accounts, Cash/Bank Accounts, Expense Categories
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

INSERT INTO `account_groups` (`id`, `business_id`, `code`, `name`, `nature`, `is_system`) VALUES
(1, 1, 'AST', 'Current & Fixed Assets', 'asset', 1),
(2, 1, 'LIA', 'Current & Long-Term Liabilities', 'liability', 1),
(3, 1, 'EQT', 'Owner Equity & Reserves', 'equity', 1),
(4, 1, 'INC', 'Operating & Other Income', 'income', 1),
(5, 1, 'EXP', 'Direct & Indirect Expenses', 'expense', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `accounts` (`id`, `business_id`, `account_group_id`, `code`, `name`, `nature`, `normal_balance`, `is_system`) VALUES
-- Assets
(1, 1, 1, '1010', 'Cash', 'asset', 'debit', 1),
(2, 1, 1, '1020', 'Bank', 'asset', 'debit', 1),
(3, 1, 1, '1100', 'Accounts Receivable', 'asset', 'debit', 1),
(4, 1, 1, '1200', 'Inventory', 'asset', 'debit', 1),
(5, 1, 1, '1300', 'Fixed Assets', 'asset', 'debit', 1),
(6, 1, 1, '1410', 'Input CGST', 'asset', 'debit', 1),
(7, 1, 1, '1420', 'Input SGST', 'asset', 'debit', 1),
(8, 1, 1, '1430', 'Input IGST', 'asset', 'debit', 1),
-- Liabilities
(9, 1, 2, '2010', 'Accounts Payable', 'liability', 'credit', 1),
(10, 1, 2, '2110', 'Output CGST', 'liability', 'credit', 1),
(11, 1, 2, '2120', 'Output SGST', 'liability', 'credit', 1),
(12, 1, 2, '2130', 'Output IGST', 'liability', 'credit', 1),
(13, 1, 2, '2200', 'Loans Payable', 'liability', 'credit', 1),
-- Equity
(14, 1, 3, '3010', 'Capital', 'equity', 'credit', 1),
(15, 1, 3, '3020', 'Drawings', 'equity', 'debit', 1),
(16, 1, 3, '3030', 'Retained Earnings', 'equity', 'credit', 1),
-- Income
(17, 1, 4, '4010', 'Sales Revenue', 'income', 'credit', 1),
(18, 1, 4, '4020', 'Other Income', 'income', 'credit', 1),
-- Expenses
(19, 1, 5, '5010', 'Cost of Goods Sold', 'expense', 'debit', 1),
(20, 1, 5, '5020', 'Rent', 'expense', 'debit', 1),
(21, 1, 5, '5030', 'Salaries', 'expense', 'debit', 1),
(22, 1, 5, '5040', 'Electricity', 'expense', 'debit', 1),
(23, 1, 5, '5050', 'Freight', 'expense', 'debit', 1),
(24, 1, 5, '5060', 'Transport', 'expense', 'debit', 1),
(25, 1, 5, '5070', 'Loading and Unloading', 'expense', 'debit', 1),
(26, 1, 5, '5080', 'Repairs', 'expense', 'debit', 1),
(27, 1, 5, '5090', 'Administrative Expenses', 'expense', 'debit', 1),
(28, 1, 5, '5100', 'Bank Charges', 'expense', 'debit', 1),
(29, 1, 5, '5110', 'Discounts & Rebates', 'expense', 'debit', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `cash_accounts` (`id`, `business_id`, `account_id`, `name`, `opening_balance`, `current_balance`, `is_default`) VALUES
(1, 1, 1, 'Main Shop Cash Drawer', 0.00, 0.00, 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `bank_accounts` (`id`, `business_id`, `account_id`, `bank_name`, `account_name`, `account_number`, `ifsc_code`, `branch`, `opening_balance`, `current_balance`, `is_default`) VALUES
(1, 1, 2, 'HDFC Bank', 'Shree Ganesh Plumbing Current A/C', '50200012345678', 'HDFC0000104', 'Pune MIDC', 0.00, 0.00, 1)
ON DUPLICATE KEY UPDATE `account_name` = VALUES(`account_name`);

INSERT INTO `expense_categories` (`id`, `business_id`, `account_id`, `name`) VALUES
(1, 1, 20, 'Shop & Godown Rent'),
(2, 1, 21, 'Staff Salaries & Wages'),
(3, 1, 22, 'Electricity & Utilities'),
(4, 1, 23, 'Freight & Logistics'),
(5, 1, 24, 'Local Transport / Tempo'),
(6, 1, 25, 'Loading & Unloading'),
(7, 1, 26, 'Repairs & Maintenance'),
(8, 1, 27, 'Administrative & Stationery'),
(9, 1, 28, 'Bank Charges')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `invoice_sequences` (`business_id`, `financial_year_id`, `document_type`, `prefix`, `next_number`, `padding`) VALUES
(1, 1, 'journal', 'JV/26-27/', 1, 4),
(1, 1, 'contra', 'CV/26-27/', 1, 4),
(1, 1, 'sales_voucher', 'SV/26-27/', 1, 4),
(1, 1, 'purchase_voucher', 'PV/26-27/', 1, 4),
(1, 1, 'expense', 'EXP/26-27/', 1, 4)
ON DUPLICATE KEY UPDATE `prefix` = VALUES(`prefix`);
