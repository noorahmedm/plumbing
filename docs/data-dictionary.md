# Data Dictionary — `plumbing_erp` (InnoDB / `utf8mb4_unicode_ci`)

All currency fields use `DECIMAL(15,2)`. All quantities/pipe lengths use `DECIMAL(15,4)` or `DECIMAL(12,4)`. Conversion factors use `DECIMAL(14,6)`.

## 1. Business & Users (`001_phase1_foundation.sql`)
- **`businesses`**: `id`, `name`, `legal_name`, `gstin` (15-char), `pan` (10-char), `state_name`, `state_code` (2-char GST code), `phone`, `email`, `address_line1/2`, `city`, `pincode`, `logo_path`, `currency_code` (`INR`), `currency_symbol` (`₹`), `bank_name`, `bank_account_number`, `bank_ifsc`, `upi_id`, `invoice_footer`, `is_active`.
- **`business_settings`**: `business_id`, `setting_key` (`tax_mode`, `gst_enabled`, `allow_non_gst_billing`, `allow_negative_stock`, `default_invoice_template`, `thermal_paper_width`), `setting_value`, `setting_group`.
- **`financial_years`**: `business_id`, `label` (`2026-27`), `start_date`, `end_date`, `is_current`, `is_closed`.
- **`invoice_sequences`**: `business_id`, `financial_year_id`, `document_type`, `prefix`, `next_number`, `padding`.
- **`roles`**, **`permissions`**, **`role_permissions`**: RBAC role definitions and granular permission mappings (`20` system permissions).
- **`users`**: `business_id`, `role_id`, `full_name`, `username` (UK), `email` (UK), `password_hash`, `is_owner`, `is_active`, `last_login_at`, `last_login_ip`.
- **`user_sessions`**, **`sync_devices`**, **`api_tokens`**, **`login_attempts`**, **`password_resets`**, **`audit_logs`**, **`app_settings`**, **`migrations`**.

## 2. Product Catalog (`002_phase2_products.sql`)
- **`categories`**: Hierarchical plumbing categories (`parent_id` self-FK, `name`, `slug`, `code`).
- **`brands`**: Manufacturer brands (`name`, `slug`).
- **`units`**: `code` (`PCS`, `MTR`, `FT`, `KG`, `BOX`, `SET`, `ROLL`, `LTR`), `allow_decimal`, `is_system`.
- **`tax_rates`**: `name`, `rate_percent`, `cgst_percent`, `sgst_percent`, `igst_percent`, `effective_from`.
- **`price_lists`**: `slug` (`retail`, `wholesale`, `plumber`, `contractor`), `is_default`.
- **`products`**: `category_id`, `brand_id`, `base_unit_id`, `tax_rate_id`, `name`, `hsn_code`, `model`, `material`, `grade`, `pressure_rating`, `standard_length`, `is_cuttable_pipe`, `tax_inclusive`, `track_inventory`.
- **`product_variants`**: `product_id`, `sku` (UK), `variant_name`, `size`, `diameter`, `color`, `purchase_price`, `landed_cost`, `mrp`, `retail_price`, `wholesale_price`, `min_selling_price`, `reorder_level`.
- **`product_units`**: Product-specific unit conversions (`product_id`, `variant_id`, generated `variant_scope_id`, `unit_id`, `conversion_factor DECIMAL(14,6)`).
- **`product_barcodes`**, **`product_images`**, **`product_prices`**.

## 3. Inventory Engine (`003_phase3_inventory.sql`)
- **`warehouses`**, **`warehouse_locations`**, **`stock_batches`**.
- **`stock_balances`**: `warehouse_id`, `variant_id`, `quantity DECIMAL(15,4)`, `reserved_qty DECIMAL(15,4)`, `avg_cost DECIMAL(15,2)`.
- **`stock_lots`**: Cut-length pipe tracking (`lot_code`, `lot_type` enum `full_pipe,cut_remnant,standard`, `parent_lot_id`, `standard_length`, `piece_length`, `pieces_initial`, `pieces_remaining`, `total_length_remaining`, `status`).
- **`stock_movements`**: Immutable ledger (`movement_type`, `reference_type`, `reference_id`, `input_unit_id`, `input_qty`, `base_qty`, `balance_after`, `unit_cost`).
- **`stock_adjustments`**, **`stock_adjustment_items`**, **`stock_transfers`**, **`stock_transfer_items`**, **`stock_reservations`**, **`stock_counts`**, **`stock_count_items`**.

## 4. Suppliers & Purchases (`004_phase4_purchases.sql`)
- **`suppliers`**: `name`, `gstin`, `state_code`, `opening_balance`, `credit_days`.
- **`purchase_orders`**, **`purchase_order_items`**, **`goods_receipts`**.
- **`purchases`**, **`purchase_items`**: Stores historical prices, GST split (`cgst_total`, `sgst_total`, `igst_total`), `freight_charges`, `other_charges`, `allocated_extra_cost`, `landed_unit_cost`, `paid_amount`, `balance_due`, `status`.
- **`purchase_payments`**, **`purchase_returns`**, **`purchase_return_items`**.

## 5. Customers, Sales & Returns (`005_phase5_sales.sql`)
- **`customers`**: `customer_type`, `price_list_id`, `gstin`, `state_code`, `credit_limit`, `opening_balance`, `credit_days`, `is_walk_in`.
- **`quotations`**, **`quotation_items`**, **`sales_orders`**, **`sales_order_items`**, **`delivery_challans`**, **`delivery_items`**.
- **`sales`**, **`sale_items`**, **`sale_payments`**: `invoice_number` (UK), `client_uuid` (UK idempotency key), `price_tier`, `is_gst`, `is_inter_state`, `taxable_total`, `cgst_total`, `sgst_total`, `igst_total`, `cogs_total`, `grand_total`, `paid_amount`, `balance_due`, `status`.
- **`sales_returns`**, **`sales_return_items`**, **`credit_notes`**.

## 6. Customer Khata (`006_phase6_khata.sql`)
- **`payment_receipts`**: `receipt_number`, `client_uuid` (UK), `payment_mode`, `amount`, `allocated_amount`, `unallocated_advance`, `status`.
- **`receipt_allocations`**: Links `receipt_id` to `sale_id` with `allocated_amount`.
- **`customer_adjustments`**: `adjustment_type` (`debit`/`credit`), `amount`, `reason`.

## 7. Double-Entry Accounting (`007_phase7_accounting.sql`)
- **`account_groups`**, **`accounts`** (Chart of Accounts with `nature` and `normal_balance`).
- **`vouchers`**, **`voucher_lines`**, **`journal_entries`**: Balanced double-entry headers and immutable lines (`total_debit = total_credit`).
- **`cash_accounts`**, **`bank_accounts`**, **`bank_transactions`** (`is_reconciled`, `reconciled_at`).
- **`expense_categories`**, **`expenses`**, **`tax_transactions`**, **`fixed_assets`**, **`depreciation_entries`**.

## 8. Documents, Alerts, Backups & Sync (`008_phase8_gst_docs_backup.sql`, `009_phase10_sync.sql`)
- **`document_templates`**, **`document_share_links`** (`share_token`, `expires_at`), **`attachments`**, **`notifications`**, **`backups`** (`sha256_checksum`).
- **`sync_operations`** (`client_uuid`, `operation_type`, `status`), **`sync_conflicts`** (`conflict_reason`, `resolution_status`).
