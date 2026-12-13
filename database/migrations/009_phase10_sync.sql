-- ============================================================================
-- Phase 10 Schema: Offline Sync Operations & Conflict Resolution Queue
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

CREATE TABLE IF NOT EXISTS `sync_operations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `device_id` BIGINT UNSIGNED NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `client_uuid` VARCHAR(64) NOT NULL,
    `operation_type` ENUM('sale','receipt') NOT NULL,
    `payload_json` LONGTEXT NOT NULL,
    `status` ENUM('pending','synchronizing','synchronized','failed','conflict') NOT NULL DEFAULT 'pending',
    `server_entity_type` VARCHAR(60) NULL,
    `server_entity_id` BIGINT UNSIGNED NULL,
    `error_message` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `synced_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_so_biz_uuid` (`business_id`, `client_uuid`),
    KEY `idx_so_device_status` (`device_id`, `status`),
    CONSTRAINT `fk_syncop_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_syncop_device` FOREIGN KEY (`device_id`) REFERENCES `sync_devices` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_syncop_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sync_conflicts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `sync_operation_id` BIGINT UNSIGNED NOT NULL,
    `device_id` BIGINT UNSIGNED NULL,
    `client_uuid` VARCHAR(64) NOT NULL,
    `conflict_reason` VARCHAR(500) NOT NULL,
    `server_snapshot_json` LONGTEXT NULL,
    `resolution_status` ENUM('unresolved','resolved_server_kept','resolved_retried') NOT NULL DEFAULT 'unresolved',
    `resolved_by` BIGINT UNSIGNED NULL,
    `resolved_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sc_biz_res` (`business_id`, `resolution_status`),
    CONSTRAINT `fk_sc_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sc_op` FOREIGN KEY (`sync_operation_id`) REFERENCES `sync_operations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sc_dev` FOREIGN KEY (`device_id`) REFERENCES `sync_devices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE `app_settings` SET `setting_value` = '10' WHERE `setting_key` = 'schema_phase';
UPDATE `app_settings` SET `setting_value` = '1.0.0' WHERE `setting_key` = 'app_version';
