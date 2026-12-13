-- ============================================================================
-- Phase 7 Schema: Double-Entry Accounting, Cash & Bank, Expenses, Tax Ledger
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

CREATE TABLE IF NOT EXISTS `account_groups` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `parent_id` BIGINT UNSIGNED NULL,
    `code` VARCHAR(20) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `nature` ENUM('asset','liability','income','expense','equity') NOT NULL,
    `is_system` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ag_biz_code` (`business_id`, `code`),
    CONSTRAINT `fk_ag_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ag_parent` FOREIGN KEY (`parent_id`) REFERENCES `account_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `accounts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `account_group_id` BIGINT UNSIGNED NOT NULL,
    `code` VARCHAR(20) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `nature` ENUM('asset','liability','income','expense','equity') NOT NULL,
    `normal_balance` ENUM('debit','credit') NOT NULL,
    `is_system` TINYINT(1) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_acc_biz_code` (`business_id`, `code`),
    KEY `idx_acc_nature` (`business_id`, `nature`),
    CONSTRAINT `fk_acc_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_acc_group` FOREIGN KEY (`account_group_id`) REFERENCES `account_groups` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vouchers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `financial_year_id` BIGINT UNSIGNED NOT NULL,
    `voucher_type` ENUM('receipt','payment','journal','contra','sales','purchase','debit_note','credit_note') NOT NULL,
    `voucher_number` VARCHAR(60) NOT NULL,
    `voucher_date` DATE NOT NULL,
    `reference_type` VARCHAR(60) NULL,
    `reference_id` BIGINT UNSIGNED NULL,
    `narration` VARCHAR(255) NOT NULL,
    `total_debit` DECIMAL(15,2) NOT NULL,
    `total_credit` DECIMAL(15,2) NOT NULL,
    `status` ENUM('posted','reversed') NOT NULL DEFAULT 'posted',
    `reversed_voucher_id` BIGINT UNSIGNED NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_vch_biz_num` (`business_id`, `voucher_number`),
    KEY `idx_vch_date` (`business_id`, `voucher_date`),
    KEY `idx_vch_ref` (`reference_type`, `reference_id`),
    CONSTRAINT `fk_vch_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_vch_fy` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `voucher_lines` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `voucher_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NOT NULL,
    `debit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `credit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `party_type` VARCHAR(40) NULL,
    `party_id` BIGINT UNSIGNED NULL,
    `line_narration` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    KEY `idx_vl_voucher` (`voucher_id`),
    KEY `idx_vl_account` (`account_id`),
    CONSTRAINT `fk_vl_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_vl_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal_entries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `financial_year_id` BIGINT UNSIGNED NOT NULL,
    `voucher_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NOT NULL,
    `entry_date` DATE NOT NULL,
    `debit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `credit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `party_type` VARCHAR(40) NULL,
    `party_id` BIGINT UNSIGNED NULL,
    `description` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_je_acc_date` (`business_id`, `account_id`, `entry_date`),
    KEY `idx_je_voucher` (`voucher_id`),
    CONSTRAINT `fk_je_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_je_fy` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_je_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_je_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cash_accounts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `opening_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `current_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_ca_acc_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ca_acc_gl` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bank_accounts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NOT NULL,
    `bank_name` VARCHAR(120) NOT NULL,
    `account_name` VARCHAR(120) NOT NULL,
    `account_number` VARCHAR(40) NOT NULL,
    `ifsc_code` VARCHAR(20) NULL,
    `branch` VARCHAR(120) NULL,
    `opening_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `current_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_ba_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ba_gl` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bank_transactions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `bank_account_id` BIGINT UNSIGNED NOT NULL,
    `voucher_id` BIGINT UNSIGNED NULL,
    `txn_date` DATE NOT NULL,
    `txn_type` ENUM('deposit','withdrawal','transfer_in','transfer_out','charge','receipt','payment') NOT NULL,
    `amount` DECIMAL(15,2) NOT NULL,
    `reference_no` VARCHAR(80) NULL,
    `description` VARCHAR(255) NULL,
    `is_reconciled` TINYINT(1) NOT NULL DEFAULT 0,
    `reconciled_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_bt_bank_date` (`bank_account_id`, `txn_date`),
    CONSTRAINT `fk_bt_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bt_bank` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bt_vch` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expense_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ec_biz_name` (`business_id`, `name`),
    CONSTRAINT `fk_ec_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ec_acc` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expenses` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `financial_year_id` BIGINT UNSIGNED NOT NULL,
    `expense_category_id` BIGINT UNSIGNED NOT NULL,
    `voucher_id` BIGINT UNSIGNED NULL,
    `expense_number` VARCHAR(50) NOT NULL,
    `expense_date` DATE NOT NULL,
    `payee_name` VARCHAR(150) NOT NULL,
    `payment_mode` ENUM('cash','bank','upi','cheque','card') NOT NULL DEFAULT 'cash',
    `cash_account_id` BIGINT UNSIGNED NULL,
    `bank_account_id` BIGINT UNSIGNED NULL,
    `amount` DECIMAL(15,2) NOT NULL,
    `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(15,2) NOT NULL,
    `is_recurring` TINYINT(1) NOT NULL DEFAULT 0,
    `recurrence_interval` ENUM('monthly','quarterly','yearly') NULL,
    `attachment_path` VARCHAR(255) NULL,
    `notes` VARCHAR(255) NULL,
    `status` ENUM('posted','cancelled') NOT NULL DEFAULT 'posted',
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exp_biz_num` (`business_id`, `expense_number`),
    KEY `idx_exp_date` (`business_id`, `expense_date`, `status`),
    CONSTRAINT `fk_exp_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_exp_fy` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_exp_cat` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_exp_vch` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tax_transactions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `voucher_id` BIGINT UNSIGNED NULL,
    `source_type` VARCHAR(50) NOT NULL,
    `source_id` BIGINT UNSIGNED NOT NULL,
    `txn_date` DATE NOT NULL,
    `tax_direction` ENUM('input','output') NOT NULL,
    `tax_component` ENUM('cgst','sgst','igst') NOT NULL,
    `taxable_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_tt_dir_date` (`business_id`, `tax_direction`, `txn_date`),
    CONSTRAINT `fk_tt_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_tt_vch` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fixed_assets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `purchase_date` DATE NOT NULL,
    `cost` DECIMAL(15,2) NOT NULL,
    `depreciation_rate` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    `accumulated_depreciation` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('active','disposed') NOT NULL DEFAULT 'active',
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_fa_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fa_acc` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `depreciation_entries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fixed_asset_id` BIGINT UNSIGNED NOT NULL,
    `voucher_id` BIGINT UNSIGNED NULL,
    `entry_date` DATE NOT NULL,
    `amount` DECIMAL(15,2) NOT NULL,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_de_asset` FOREIGN KEY (`fixed_asset_id`) REFERENCES `fixed_assets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_de_vch` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE `app_settings` SET `setting_value` = '7' WHERE `setting_key` = 'schema_phase';
