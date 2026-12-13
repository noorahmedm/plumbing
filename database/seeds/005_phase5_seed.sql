-- ============================================================================
-- Phase 5 Seed Data: Walk-in & Business Customers
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

INSERT INTO `customers` (
    `id`, `business_id`, `customer_type`, `price_list_id`, `name`, `company_name`,
    `phone`, `email`, `gstin`, `state_name`, `state_code`, `billing_address`, `city`, `pincode`,
    `credit_limit`, `opening_balance`, `credit_days`, `is_walk_in`
) VALUES
(1, 1, 'walk_in', 1, 'Walk-in Cash Customer', NULL, NULL, NULL, NULL, 'Maharashtra', '27', 'Counter Sale', 'Pune', '411019', 0.00, 0.00, 0, 1),
(2, 1, 'contractor', 4, 'Patel Plumbing Contractors', 'Patel Plumbing & Civil Works', '+91 98220 44444', 'billing@patelplumbing.example', '27AABCP5566L1Z3', 'Maharashtra', '27', '42 Wakad Road, Hinjewadi', 'Pune', '411057', 250000.00, 0.00, 30, 0),
(3, 1, 'wholesale', 2, 'Surat Sanitary & Pipes Mart', 'Surat Sanitary Mart LLP', '+91 98790 44444', 'accounts@suratsanitary.example', '24AABCS8899K1Z7', 'Gujarat', '24', 'Ring Road Hardware Plaza', 'Surat', '395002', 500000.00, 0.00, 45, 0),
(4, 1, 'plumber', 3, 'Ramesh Tukaram (Plumber)', NULL, '+91 97650 55555', NULL, NULL, 'Maharashtra', '27', 'Bhosari Gaon', 'Pune', '411039', 25000.00, 0.00, 15, 0)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
