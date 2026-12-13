-- ============================================================================
-- Phase 8 Seed Data: Default Print & Invoice Templates
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

INSERT INTO `document_templates` (`business_id`, `template_key`, `document_type`, `name`, `paper_size`, `is_default`) VALUES
(1, 'a4_standard', 'invoice', 'A4 Standard GST Tax Invoice', 'A4', 1),
(1, 'a5_compact', 'invoice', 'A5 Half-Page GST Invoice', 'A5', 0),
(1, 'thermal_80mm', 'invoice', '80mm Thermal POS Receipt', '80mm', 0),
(1, 'thermal_58mm', 'invoice', '58mm Thermal Mini Receipt', '58mm', 0)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
