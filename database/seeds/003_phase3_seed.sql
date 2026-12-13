-- ============================================================================
-- Phase 3 Seed Data: Warehouses, Locations & Initial Opening Stock
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

INSERT INTO `warehouses` (`id`, `business_id`, `code`, `name`, `address`, `is_default`, `is_active`) VALUES
(1, 1, 'WH-MAIN', 'Main Showroom & Pipe Yard', 'Shop No. 12, MIDC Road, Pune', 1, 1),
(2, 1, 'WH-GODOWN', 'Backyard Godown', 'Plot 14, Industrial Estate, Pune', 0, 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `warehouse_locations` (`id`, `warehouse_id`, `code`, `name`) VALUES
(1, 1, 'RACK-PIPE-A', 'Pipe Stand A (CPVC/PVC)'),
(2, 1, 'SHELF-FIT-B', 'Fittings Shelf B'),
(3, 1, 'CAB-VLV-C', 'Brass & Valve Cabinet C'),
(4, 2, 'YARD-BULK', 'Bulk Pipe Yard')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
