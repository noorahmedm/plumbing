-- ============================================================================
-- Phase 2 Seed Data: Plumbing Categories, Brands, Units, Tax Rates, Sample Catalog
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

-- 1. Standard Units
INSERT INTO `units` (`id`, `business_id`, `code`, `name`, `allow_decimal`, `is_system`) VALUES
(1, 1, 'PCS', 'Pieces', 0, 1),
(2, 1, 'MTR', 'Meters', 1, 1),
(3, 1, 'FT', 'Feet', 1, 1),
(4, 1, 'KG', 'Kilograms', 1, 1),
(5, 1, 'BOX', 'Box', 0, 1),
(6, 1, 'SET', 'Set', 0, 1),
(7, 1, 'ROLL', 'Roll', 1, 1),
(8, 1, 'LTR', 'Liters', 1, 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 2. Configurable GST Tax Masters
INSERT INTO `tax_rates` (`id`, `business_id`, `name`, `rate_percent`, `cgst_percent`, `sgst_percent`, `igst_percent`, `effective_from`) VALUES
(1, 1, 'GST 0% (Exempt)', 0.00, 0.00, 0.00, 0.00, '2017-07-01'),
(2, 1, 'GST 5%', 5.00, 2.50, 2.50, 5.00, '2017-07-01'),
(3, 1, 'GST 12%', 12.00, 6.00, 6.00, 12.00, '2017-07-01'),
(4, 1, 'GST 18%', 18.00, 9.00, 9.00, 18.00, '2017-07-01'),
(5, 1, 'GST 28%', 28.00, 14.00, 14.00, 28.00, '2017-07-01')
ON DUPLICATE KEY UPDATE `rate_percent` = VALUES(`rate_percent`);

-- 3. Default Price Lists
INSERT INTO `price_lists` (`id`, `business_id`, `slug`, `name`, `description`, `is_default`) VALUES
(1, 1, 'retail', 'Retail Walk-in', 'Standard MRP/retail selling tier', 1),
(2, 1, 'wholesale', 'Wholesale Dealer', 'Bulk & sub-dealer pricing', 0),
(3, 1, 'plumber', 'Plumber / Technician', 'Trade discount tier for plumbers', 0),
(4, 1, 'contractor', 'Contractor / Builder', 'Project & bulk site supply rates', 0)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 4. Plumbing Categories
INSERT INTO `categories` (`id`, `business_id`, `parent_id`, `name`, `slug`, `code`) VALUES
(1, 1, NULL, 'PVC Pipes', 'pvc-pipes', 'PVC'),
(2, 1, NULL, 'CPVC Pipes', 'cpvc-pipes', 'CPVC'),
(3, 1, NULL, 'UPVC Pipes', 'upvc-pipes', 'UPVC'),
(4, 1, NULL, 'SWR Pipes', 'swr-pipes', 'SWR'),
(5, 1, NULL, 'HDPE Pipes', 'hdpe-pipes', 'HDPE'),
(6, 1, NULL, 'PPR Pipes', 'ppr-pipes', 'PPR'),
(7, 1, NULL, 'Pipe Fittings', 'pipe-fittings', 'FIT'),
(8, 1, 7, 'Elbows', 'elbows', 'ELB'),
(9, 1, 7, 'Tees', 'tees', 'TEE'),
(10, 1, 7, 'Reducers', 'reducers', 'RED'),
(11, 1, 7, 'Sockets', 'sockets', 'SOC'),
(12, 1, 7, 'Unions', 'unions', 'UNI'),
(13, 1, NULL, 'Valves', 'valves', 'VLV'),
(14, 1, 13, 'Ball Valves', 'ball-valves', 'BV'),
(15, 1, 13, 'Gate Valves', 'gate-valves', 'GV'),
(16, 1, NULL, 'Taps', 'taps', 'TAP'),
(17, 1, NULL, 'Mixers', 'mixers', 'MIX'),
(18, 1, NULL, 'Showers', 'showers', 'SHW'),
(19, 1, NULL, 'Sanitaryware', 'sanitaryware', 'SAN'),
(20, 1, NULL, 'Water Tanks', 'water-tanks', 'TNK'),
(21, 1, NULL, 'Water Pumps', 'water-pumps', 'PMP'),
(22, 1, NULL, 'Adhesives', 'adhesives', 'ADH'),
(23, 1, NULL, 'Solvents', 'solvents', 'SLV'),
(24, 1, NULL, 'Plumbing Accessories', 'plumbing-accessories', 'ACC')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 5. Plumbing Brands
INSERT INTO `brands` (`id`, `business_id`, `name`, `slug`) VALUES
(1, 1, 'Astral Pipes', 'astral-pipes'),
(2, 1, 'Ashirvad Pipes', 'ashirvad-pipes'),
(3, 1, 'Supreme Industries', 'supreme-industries'),
(4, 1, 'Finolex Pipes', 'finolex-pipes'),
(5, 1, 'Prince Pipes', 'prince-pipes'),
(6, 1, 'Jaquar', 'jaquar'),
(7, 1, 'Hindware', 'hindware'),
(8, 1, 'Sintex', 'sintex'),
(9, 1, 'Kirloskar', 'kirloskar')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 6. Sample Products (with cut-length pipes, fittings, valves, adhesives)
INSERT INTO `products` (
    `id`, `business_id`, `category_id`, `brand_id`, `base_unit_id`, `tax_rate_id`,
    `name`, `slug`, `hsn_code`, `model`, `material`, `grade`, `pressure_rating`,
    `standard_length`, `is_cuttable_pipe`, `tax_inclusive`, `track_inventory`, `description`
) VALUES
(1, 1, 2, 1, 2, 4, 'Astral CPVC Pro Pipe SDR-11', 'astral-cpvc-pro-pipe-sdr-11', '39172390', 'CPVC-PRO', 'CPVC', 'SDR-11', 'PN 25', 3.0000, 1, 0, 1, 'Hot & cold water CPVC pipe, 3 meter standard length. Base stock tracked in MTR; supports full PCS and FT conversion.'),
(2, 1, 1, 4, 2, 4, 'Finolex Rigid PVC Agricultural Pipe', 'finolex-rigid-pvc-pipe', '39172310', 'AGRI-6K', 'PVC', 'Type-A', '6 kgf/cm²', 6.0000, 1, 0, 1, '6 meter rigid PVC pipe. Demonstrates per-product conversion (1 PCS = 6 MTR).'),
(3, 1, 8, 1, 1, 4, 'Astral CPVC Brass Elbow 90°', 'astral-cpvc-brass-elbow-90', '39174000', 'CPVC-ELB-BR', 'CPVC + Brass', 'SDR-11', 'PN 25', NULL, 0, 0, 1, '90 degree threaded brass elbow fitting.'),
(4, 1, 14, 6, 1, 4, 'Brass Heavy Ball Valve Full Bore', 'brass-heavy-ball-valve', '84818030', 'BV-HVY', 'Forged Brass', 'Heavy', 'PN 25', NULL, 0, 0, 1, 'Quarter-turn chrome-plated brass ball valve.'),
(5, 1, 23, 2, 1, 4, 'Ashirvad CPVC Solvent Cement (237ml)', 'ashirvad-cpvc-solvent-237ml', '35069190', 'SOL-237', 'Solvent', 'Heavy Duty', NULL, NULL, 0, 0, 1, 'Yellow heavy-duty CPVC solvent cement tin.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 7. Sample Variants
INSERT INTO `product_variants` (
    `id`, `business_id`, `product_id`, `sku`, `variant_name`, `size`, `diameter`, `color`,
    `standard_length`, `purchase_price`, `landed_cost`, `mrp`, `retail_price`, `wholesale_price`, `min_selling_price`, `reorder_level`, `is_default`
) VALUES
(1, 1, 1, 'AST-CPVC-20MM', '3/4 Inch (20mm) x 3 MTR', '3/4 inch', '20mm', 'Ivory', 3.0000, 92.00, 95.00, 135.00, 120.00, 108.00, 102.00, 30.0000, 1),
(2, 1, 1, 'AST-CPVC-25MM', '1 Inch (25mm) x 3 MTR', '1 inch', '25mm', 'Ivory', 3.0000, 138.00, 142.00, 198.00, 175.00, 158.00, 150.00, 24.0000, 0),
(3, 1, 2, 'FIN-PVC-110MM', '4 Inch (110mm) x 6 MTR', '4 inch', '110mm', 'Grey', 6.0000, 210.00, 218.00, 290.00, 260.00, 238.00, 228.00, 30.0000, 1),
(4, 1, 3, 'AST-ELB-20MM', '3/4 x 1/2 Inch Brass Elbow', '3/4 x 1/2 inch', '20mm', 'Ivory', NULL, 68.00, 70.00, 110.00, 95.00, 82.00, 78.00, 20.0000, 1),
(5, 1, 4, 'JAQ-BV-25MM', '1 Inch (25mm) Brass Ball Valve', '1 inch', '25mm', 'Chrome', NULL, 320.00, 330.00, 480.00, 420.00, 380.00, 360.00, 10.0000, 1),
(6, 1, 5, 'ASH-SOL-237', '237 ml Tin', '237 ml', NULL, 'Yellow', NULL, 185.00, 190.00, 265.00, 235.00, 210.00, 200.00, 12.0000, 1)
ON DUPLICATE KEY UPDATE `variant_name` = VALUES(`variant_name`);

-- 8. Product-Specific Unit Conversions
-- Product 1 (Base: MTR): 1 MTR = 1 MTR, 1 PCS = 3 MTR, 1 FT = 0.304800 MTR (so 1 MTR = 3.28084 FT)
INSERT INTO `product_units` (`product_id`, `variant_id`, `unit_id`, `conversion_factor`, `is_purchase_unit`, `is_sales_unit`) VALUES
(1, NULL, 2, 1.000000, 1, 1),
(1, NULL, 1, 3.000000, 1, 1),
(1, NULL, 3, 0.304800, 0, 1),
-- Product 2 (Base: MTR, 6 MTR pipe): 1 MTR = 1 MTR, 1 PCS = 6 MTR, 1 FT = 0.304800 MTR
(2, NULL, 2, 1.000000, 1, 1),
(2, NULL, 1, 6.000000, 1, 1),
(2, NULL, 3, 0.304800, 0, 1),
-- Products 3, 4, 5 (Base: PCS): 1 PCS = 1 PCS; Product 3 also sold in BOX of 25 PCS
(3, NULL, 1, 1.000000, 1, 1),
(3, NULL, 5, 25.000000, 1, 1),
(4, NULL, 1, 1.000000, 1, 1),
(5, NULL, 1, 1.000000, 1, 1)
ON DUPLICATE KEY UPDATE `conversion_factor` = VALUES(`conversion_factor`);

-- 9. Sample Barcodes
INSERT INTO `product_barcodes` (`business_id`, `variant_id`, `unit_id`, `barcode`, `is_primary`) VALUES
(1, 1, 1, '8901234000011', 1),
(1, 2, 1, '8901234000028', 1),
(1, 3, 1, '8901234000035', 1),
(1, 4, 1, '8901234000042', 1),
(1, 5, 1, '8901234000059', 1),
(1, 6, 1, '8901234000066', 1)
ON DUPLICATE KEY UPDATE `variant_id` = VALUES(`variant_id`);

-- 10. Multi-Tier Price List Entries (Retail, Wholesale, Plumber, Contractor in base unit)
INSERT INTO `product_prices` (`price_list_id`, `variant_id`, `unit_id`, `price`, `min_qty`) VALUES
(1, 1, 2, 120.00, 1.0000),
(2, 1, 2, 108.00, 1.0000),
(3, 1, 2, 114.00, 1.0000),
(4, 1, 2, 105.00, 30.0000),
(1, 4, 1, 95.00, 1.0000),
(2, 4, 1, 82.00, 1.0000),
(3, 4, 1, 88.00, 1.0000)
ON DUPLICATE KEY UPDATE `price` = VALUES(`price`);
