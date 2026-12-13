-- ============================================================================
-- Phase 4 Seed Data: Plumbing Suppliers (Intra-state & Inter-state)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

INSERT INTO `suppliers` (
    `id`, `business_id`, `name`, `company_name`, `gstin`, `pan`, `state_name`, `state_code`,
    `phone`, `email`, `billing_address`, `city`, `pincode`, `opening_balance`, `credit_days`
) VALUES
(1, 1, 'Astral Regional Hub Pune', 'Astral Poly Technik Ltd. (Pune Hub)', '27AAACA1234B1Z2', 'AAACA1234B', 'Maharashtra', '27', '+91 98230 11111', 'pune.dispatch@astral.example', 'Plot 45, Chakan MIDC Phase II', 'Pune', '410501', 0.00, 30),
(2, 1, 'Ashirvad Pipes Gujarat Depot', 'Ashirvad Pipes Pvt. Ltd.', '24AABCA9876D1Z9', 'AABCA9876D', 'Gujarat', '24', '+91 98250 22222', 'depot.ahm@ashirvad.example', 'GIDC Sanand Industrial Estate', 'Ahmedabad', '382110', 0.00, 45),
(3, 1, 'Pune Brass & Sanitary Distributors', 'Deccan Hardware Agencies', '27AABCD4567E1Z1', 'AABCD4567E', 'Maharashtra', '27', '+91 98220 33333', 'sales@deccanhardware.example', '184 Guruwar Peth, Timber & Pipe Market', 'Pune', '411042', 0.00, 15)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Add PO & GRN sequences if not present for FY 2026-27
INSERT INTO `invoice_sequences` (`business_id`, `financial_year_id`, `document_type`, `prefix`, `next_number`, `padding`) VALUES
(1, 1, 'purchase_order', 'PO/26-27/', 1, 4),
(1, 1, 'grn', 'GRN/26-27/', 1, 4)
ON DUPLICATE KEY UPDATE `prefix` = VALUES(`prefix`);
