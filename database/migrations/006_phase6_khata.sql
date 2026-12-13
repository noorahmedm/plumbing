-- ============================================================================
-- Phase 6 Schema: Customer Khata, Payment Receipts, Allocations & Adjustments
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

CREATE TABLE IF NOT EXISTS `payment_receipts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `financial_year_id` BIGINT UNSIGNED NOT NULL,
    `customer_id` BIGINT UNSIGNED NOT NULL,
    `receipt_number` VARCHAR(50) NOT NULL,
    `client_uuid` VARCHAR(64) NULL COMMENT 'Idempotency key for Android payment collection sync',
    `receipt_date` DATE NOT NULL,
    `payment_mode` ENUM('cash','upi','bank','cheque','neft','card') NOT NULL DEFAULT 'cash',
    `reference_no` VARCHAR(80) NULL,
    `amount` DECIMAL(15,2) NOT NULL,
    `allocated_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `unallocated_advance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `notes` VARCHAR(255) NULL,
    `status` ENUM('posted','reversed') NOT NULL DEFAULT 'posted',
    `reversed_at` DATETIME NULL,
    `reversed_by` BIGINT UNSIGNED NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_prct_biz_num` (`business_id`, `receipt_number`),
    UNIQUE KEY `uq_prct_client_uuid` (`business_id`, `client_uuid`),
    KEY `idx_prct_cust_date` (`customer_id`, `receipt_date`),
    KEY `idx_prct_status_date` (`business_id`, `status`, `receipt_date`),
    CONSTRAINT `fk_prct_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_prct_fy` FOREIGN KEY (`financial_year_id`) REFERENCES `financial_years` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_prct_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `receipt_allocations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `receipt_id` BIGINT UNSIGNED NOT NULL,
    `sale_id` BIGINT UNSIGNED NOT NULL,
    `allocated_amount` DECIMAL(15,2) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ra_receipt` (`receipt_id`),
    KEY `idx_ra_sale` (`sale_id`),
    CONSTRAINT `fk_ra_receipt` FOREIGN KEY (`receipt_id`) REFERENCES `payment_receipts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ra_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_adjustments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `customer_id` BIGINT UNSIGNED NOT NULL,
    `adjustment_number` VARCHAR(50) NOT NULL,
    `adjustment_date` DATE NOT NULL,
    `adjustment_type` ENUM('debit','credit') NOT NULL COMMENT 'debit increases receivable, credit decreases receivable',
    `amount` DECIMAL(15,2) NOT NULL,
    `reason` VARCHAR(255) NOT NULL,
    `status` ENUM('posted','cancelled') NOT NULL DEFAULT 'posted',
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ca_biz_num` (`business_id`, `adjustment_number`),
    KEY `idx_ca_cust_date` (`customer_id`, `adjustment_date`),
    CONSTRAINT `fk_ca_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ca_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE `app_settings` SET `setting_value` = '6' WHERE `setting_key` = 'schema_phase';
