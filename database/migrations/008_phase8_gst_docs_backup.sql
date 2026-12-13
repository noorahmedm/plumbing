-- ============================================================================
-- Phase 8 Schema: Document Templates, Share Links, Attachments, Notifications, Backups
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

CREATE TABLE IF NOT EXISTS `document_templates` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `template_key` VARCHAR(60) NOT NULL,
    `document_type` ENUM('invoice','quotation','purchase_order','challan','receipt','credit_note') NOT NULL DEFAULT 'invoice',
    `name` VARCHAR(100) NOT NULL,
    `paper_size` ENUM('A4','A5','80mm','58mm') NOT NULL DEFAULT 'A4',
    `show_logo` TINYINT(1) NOT NULL DEFAULT 1,
    `show_bank_details` TINYINT(1) NOT NULL DEFAULT 1,
    `show_upi_details` TINYINT(1) NOT NULL DEFAULT 1,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_dt_biz_key` (`business_id`, `template_key`),
    CONSTRAINT `fk_dt_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `document_share_links` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `document_type` ENUM('sale','quotation','purchase','customer_statement') NOT NULL,
    `document_id` BIGINT UNSIGNED NOT NULL,
    `share_token` CHAR(48) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_dsl_token` (`share_token`),
    KEY `idx_dsl_doc` (`business_id`, `document_type`, `document_id`),
    CONSTRAINT `fk_dsl_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attachments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `entity_type` VARCHAR(60) NOT NULL,
    `entity_id` BIGINT UNSIGNED NOT NULL,
    `file_name` VARCHAR(180) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `mime_type` VARCHAR(80) NOT NULL,
    `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
    `uploaded_by` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_att_entity` (`business_id`, `entity_type`, `entity_id`),
    CONSTRAINT `fk_att_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NULL,
    `notification_type` ENUM('low_stock','customer_due','supplier_due','credit_limit','daily_summary','sync_alert') NOT NULL,
    `dedupe_key` VARCHAR(120) NULL,
    `title` VARCHAR(150) NOT NULL,
    `message` VARCHAR(500) NOT NULL,
    `link_url` VARCHAR(255) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_notif_dedupe` (`business_id`, `dedupe_key`),
    KEY `idx_notif_read` (`business_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_notif_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `backups` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `backup_name` VARCHAR(140) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `sha256_checksum` CHAR(64) NOT NULL,
    `backup_type` ENUM('manual','scheduled') NOT NULL DEFAULT 'manual',
    `status` ENUM('completed','failed','restored') NOT NULL DEFAULT 'completed',
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_backups_biz_date` (`business_id`, `created_at`),
    CONSTRAINT `fk_backups_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE `app_settings` SET `setting_value` = '8' WHERE `setting_key` = 'schema_phase';
