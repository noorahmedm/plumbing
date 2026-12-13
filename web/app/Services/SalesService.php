<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;
use App\Models\Business;
use App\Models\Customer;
use PDO;

/**
 * Authoritative Sales, POS Billing, Quotations, Challans & Sales Returns Engine.
 * Server recalculates unit prices, conversions, GST splits, COGS, stock deduction,
 * credit limits, and idempotency keys before committing any transaction.
 */
final class SalesService
{
    private GstService $gst;
    private UnitConversionService $converter;
    private InventoryService $inventory;

    public function __construct()
    {
        $this->gst = new GstService();
        $this->converter = new UnitConversionService();
        $this->inventory = new InventoryService();
    }

    public function createSale(int $businessId, array $payload): int
    {
        // Idempotent check for offline Android sync
        $clientUuid = !empty($payload['client_uuid']) ? trim((string) $payload['client_uuid']) : null;
        if ($clientUuid !== null) {
            $pdo = Database::connection();
            $dup = $pdo->prepare("SELECT id FROM sales WHERE business_id = :bid AND client_uuid = :cuuid LIMIT 1");
            $dup->execute(['bid' => $businessId, 'cuuid' => $clientUuid]);
            $existingId = $dup->fetchColumn();
            if ($existingId !== false) {
                return (int) $existingId;
            }
        }

        $items = $payload['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            throw new ValidationException(['items' => 'At least one item is required to generate an invoice.']);
        }

        $customerId = (int) ($payload['customer_id'] ?? 1);
        $warehouseId = (int) ($payload['warehouse_id'] ?? 1);
        $customerModel = new Customer();
        $customer = $customerModel->find($customerId);
        if ($customer === null || (int) $customer['business_id'] !== $businessId) {
            throw new ValidationException(['customer_id' => 'Customer not found.']);
        }

        $business = (new Business())->find($businessId);
        $isGst = !isset($payload['is_gst']) || !empty($payload['is_gst']);
        $isInterState = $isGst && ($customer['state_code'] !== $business['state_code']);
        $priceTier = ($payload['price_tier'] ?? 'retail') === 'wholesale' ? 'wholesale' : 'retail';
        $saleMode = ($payload['sale_mode'] ?? 'pos_retail') === 'wholesale' ? 'wholesale' : 'pos_retail';
        $billDiscount = number_format(max(0, (float) ($payload['bill_discount'] ?? 0)), 2, '.', '');

        return Database::transaction(function (PDO $pdo) use (
            $businessId, $customerId, $warehouseId, $customer, $customerModel, $payload, $items,
            $isGst, $isInterState, $priceTier, $saleMode, $billDiscount, $clientUuid
        ): int {
            $docType = $isGst ? 'sale_gst' : 'sale_non_gst';
            $seq = SequenceService::nextNumber($businessId, $docType);

            $taxableTotal = '0.00';
            $itemDiscountTotal = '0.00';
            $cgstTotal = '0.00';
            $sgstTotal = '0.00';
            $igstTotal = '0.00';
            $cogsTotal = '0.00';
            $computedLines = [];

            foreach ($items as $row) {
                $variantId = (int) ($row['variant_id'] ?? 0);
                $unitId = (int) ($row['unit_id'] ?? 0);
                $qty = $this->converter->normalizeDecimal($row['qty'] ?? 0, 4);
                $discount = number_format(max(0, (float) ($row['discount_amount'] ?? 0)), 2, '.', '');

                if ($variantId <= 0 || $unitId <= 0 || bccomp($qty, '0', 4) <= 0) {
                    continue;
                }

                $meta = $this->getVariantSaleMeta($pdo, $businessId, $variantId);
                $factor = $this->converter->getConversionFactor((int) $meta['product_id'], $unitId, $variantId);
                $baseQty = $this->converter->toBaseUnit((int) $meta['product_id'], $qty, $unitId, $variantId);

                // Authoritative server-side unit price scaled by conversion factor
                $baseTierPrice = $priceTier === 'wholesale' ? $meta['wholesale_price'] : $meta['retail_price'];
                $serverUnitPrice = $this->converter->roundDecimal(bcmul((string) $baseTierPrice, $factor, 6), 2);
                $minUnitPrice = $this->converter->roundDecimal(bcmul((string) $meta['min_selling_price'], $factor, 6), 2);

                if (isset($row['unit_price']) && is_numeric($row['unit_price']) && (float) $row['unit_price'] > 0) {
                    $requestedPrice = number_format((float) $row['unit_price'], 2, '.', '');
                    if (bccomp($requestedPrice, $minUnitPrice, 2) < 0 && !Auth::can('sales.reverse')) {
                        throw new ValidationException([
                            'unit_price' => "Price ₹{$requestedPrice} for {$meta['sku']} is below minimum selling price ₹{$minUnitPrice}.",
                        ]);
                    }
                    $unitPrice = $requestedPrice;
                } else {
                    $unitPrice = $serverUnitPrice;
                }

                $calc = $this->gst->calculateLine(
                    $qty,
                    $unitPrice,
                    $discount,
                    $meta['gst_rate'],
                    $isInterState,
                    (bool) $meta['tax_inclusive'],
                    $isGst
                );

                // Fetch current warehouse avg_cost before deducting
                $costStmt = $pdo->prepare("SELECT avg_cost FROM stock_balances WHERE warehouse_id = :wid AND variant_id = :vid LIMIT 1");
                $costStmt->execute(['wid' => $warehouseId, 'vid' => $variantId]);
                $avgCost = $costStmt->fetchColumn();
                $costPerBase = number_format((float) ($avgCost !== false && (float) $avgCost > 0 ? $avgCost : $meta['landed_cost']), 2, '.', '');
                $lineCogs = $this->converter->roundDecimal(bcmul($baseQty, $costPerBase, 6), 2);

                $taxableTotal = bcadd($taxableTotal, $calc['taxable_value'], 2);
                $itemDiscountTotal = bcadd($itemDiscountTotal, $calc['discount_amount'], 2);
                $cgstTotal = bcadd($cgstTotal, $calc['cgst_amount'], 2);
                $sgstTotal = bcadd($sgstTotal, $calc['sgst_amount'], 2);
                $igstTotal = bcadd($igstTotal, $calc['igst_amount'], 2);
                $cogsTotal = bcadd($cogsTotal, $lineCogs, 2);

                $computedLines[] = [
                    'meta' => $meta,
                    'variant_id' => $variantId,
                    'unit_id' => $unitId,
                    'qty' => $qty,
                    'base_qty' => $baseQty,
                    'unit_price' => $unitPrice,
                    'cost_per_base_unit' => $costPerBase,
                    'calc' => $calc,
                ];
            }

            if (empty($computedLines)) {
                throw new ValidationException(['items' => 'No valid invoice line items provided.']);
            }

            $taxTotal = bcadd(bcadd($cgstTotal, $sgstTotal, 2), $igstTotal, 2);
            $grossBeforeBillDisc = bcadd($taxableTotal, $taxTotal, 2);
            if (bccomp($billDiscount, $grossBeforeBillDisc, 2) > 0) {
                $billDiscount = $grossBeforeBillDisc;
            }
            $netAfterBillDisc = bcsub($grossBeforeBillDisc, $billDiscount, 2);
            $roundedGrand = number_format(round((float) $netAfterBillDisc), 2, '.', '');
            $roundOff = bcsub($roundedGrand, $netAfterBillDisc, 2);

            // Process payments
            $payments = $payload['payments'] ?? [];
            $paidTotal = '0.00';
            $validPayments = [];
            if (is_array($payments)) {
                foreach ($payments as $p) {
                    $amt = number_format(max(0, (float) ($p['amount'] ?? 0)), 2, '.', '');
                    if (bccomp($amt, '0.00', 2) <= 0) {
                        continue;
                    }
                    $paidTotal = bcadd($paidTotal, $amt, 2);
                    $validPayments[] = [
                        'payment_mode' => $p['payment_mode'] ?? 'cash',
                        'reference_no' => $p['reference_no'] ?? null,
                        'amount' => $amt,
                    ];
                }
            }

            if (bccomp($paidTotal, $roundedGrand, 2) > 0) {
                throw new ValidationException(['payments' => 'Total payment cannot exceed grand invoice total.']);
            }

            $balanceDue = bcsub($roundedGrand, $paidTotal, 2);
            $payStatus = bccomp($balanceDue, '0.00', 2) === 0
                ? 'paid'
                : (bccomp($paidTotal, '0.00', 2) > 0 ? 'partial' : 'unpaid');

            // Credit control checks
            if (bccomp($balanceDue, '0.00', 2) > 0) {
                if ((int) $customer['is_walk_in'] === 1) {
                    throw new ValidationException(['payments' => 'Walk-in cash customers must pay the full invoice amount.']);
                }
                $limit = number_format((float) $customer['credit_limit'], 2, '.', '');
                if (bccomp($limit, '0.00', 2) > 0) {
                    $currentOut = $customerModel->getOutstandingBalance($customerId);
                    $projected = bcadd($currentOut, $balanceDue, 2);
                    if (bccomp($projected, $limit, 2) > 0) {
                        throw new ValidationException([
                            'credit_limit' => "Credit limit exceeded for {$customer['name']}. Limit: ₹{$limit}, Projected Outstanding: ₹{$projected}.",
                        ]);
                    }
                }
            }

            $invoiceDate = $payload['invoice_date'] ?? date('Y-m-d');
            $dueDate = !empty($payload['due_date'])
                ? $payload['due_date']
                : date('Y-m-d', strtotime($invoiceDate . ' +' . (int) $customer['credit_days'] . ' days'));

            $pdo->prepare("
                INSERT INTO sales (
                    business_id, financial_year_id, customer_id, warehouse_id, quotation_id, salesperson_id,
                    invoice_number, client_uuid, sale_mode, price_tier, invoice_date, due_date,
                    is_gst, is_inter_state, taxable_total, item_discount_total, bill_discount,
                    cgst_total, sgst_total, igst_total, tax_total, round_off, grand_total, cogs_total,
                    paid_amount, balance_due, payment_status, status, notes, created_by
                ) VALUES (
                    :bid, :fyid, :cid, :wid, :qid, :spid,
                    :inv, :cuuid, :smode, :ptier, :idate, :ddate,
                    :isgst, :inter, :taxable, :idisc, :bdisc,
                    :cgst, :sgst, :igst, :tax, :roundoff, :grand, :cogs,
                    :paid, :due, :pstat, 'posted', :notes, :uid
                )
            ")->execute([
                'bid' => $businessId,
                'fyid' => $seq['financial_year_id'],
                'cid' => $customerId,
                'wid' => $warehouseId,
                'qid' => !empty($payload['quotation_id']) ? (int) $payload['quotation_id'] : null,
                'spid' => Auth::id(),
                'inv' => $seq['number'],
                'cuuid' => $clientUuid,
                'smode' => $saleMode,
                'ptier' => $priceTier,
                'idate' => $invoiceDate,
                'ddate' => $dueDate,
                'isgst' => $isGst ? 1 : 0,
                'inter' => $isInterState ? 1 : 0,
                'taxable' => $taxableTotal,
                'idisc' => $itemDiscountTotal,
                'bdisc' => $billDiscount,
                'cgst' => $cgstTotal,
                'sgst' => $sgstTotal,
                'igst' => $igstTotal,
                'tax' => $taxTotal,
                'roundoff' => $roundOff,
                'grand' => $roundedGrand,
                'cogs' => $cogsTotal,
                'paid' => $paidTotal,
                'due' => $balanceDue,
                'pstat' => $payStatus,
                'notes' => $payload['notes'] ?? null,
                'uid' => Auth::id(),
            ]);
            $saleId = (int) $pdo->lastInsertId();

            $insItem = $pdo->prepare("
                INSERT INTO sale_items (
                    sale_id, variant_id, unit_id, qty, base_qty, unit_price, cost_per_base_unit,
                    discount_amount, taxable_value, gst_rate, cgst_amount, sgst_amount, igst_amount, line_total
                ) VALUES (
                    :sid, :vid, :uid, :qty, :bqty, :price, :cost,
                    :disc, :taxable, :gst, :cgst, :sgst, :igst, :total
                )
            ");

            foreach ($computedLines as $line) {
                $insItem->execute([
                    'sid' => $saleId,
                    'vid' => $line['variant_id'],
                    'uid' => $line['unit_id'],
                    'qty' => $line['qty'],
                    'bqty' => $line['base_qty'],
                    'price' => $line['unit_price'],
                    'cost' => $line['cost_per_base_unit'],
                    'disc' => $line['calc']['discount_amount'],
                    'taxable' => $line['calc']['taxable_value'],
                    'gst' => $line['calc']['gst_rate'],
                    'cgst' => $line['calc']['cgst_amount'],
                    'sgst' => $line['calc']['sgst_amount'],
                    'igst' => $line['calc']['igst_amount'],
                    'total' => $line['calc']['line_total'],
                ]);

                if ((int) $line['meta']['track_inventory'] === 1) {
                    $this->inventory->deductStock([
                        'business_id' => $businessId,
                        'warehouse_id' => $warehouseId,
                        'variant_id' => $line['variant_id'],
                        'unit_id' => $line['unit_id'],
                        'qty' => $line['qty'],
                        'movement_type' => 'sale',
                        'reference_type' => 'sale',
                        'reference_id' => $saleId,
                        'notes' => "Invoice {$seq['number']} ({$customer['name']})",
                    ]);
                }
            }

            $insPay = $pdo->prepare("
                INSERT INTO sale_payments (business_id, sale_id, customer_id, payment_date, payment_mode, reference_no, amount, status, created_by)
                VALUES (:bid, :sid, :cid, :pdate, :pmode, :ref, :amt, 'posted', :uid)
            ");
            foreach ($validPayments as $vp) {
                $insPay->execute([
                    'bid' => $businessId,
                    'sid' => $saleId,
                    'cid' => $customerId,
                    'pdate' => $invoiceDate,
                    'pmode' => $vp['payment_mode'],
                    'ref' => $vp['reference_no'],
                    'amt' => $vp['amount'],
                    'uid' => Auth::id(),
                ]);
            }

            if (!empty($payload['quotation_id'])) {
                $pdo->prepare("UPDATE quotations SET status = 'converted' WHERE id = :qid AND business_id = :bid")
                    ->execute(['qid' => (int) $payload['quotation_id'], 'bid' => $businessId]);
            }

            // Double-Entry Accounting Posting (Sales Voucher, Output GST, COGS & Immediate Payments)
            $acc = new AccountingService();
            $sLines = [
                ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_AR), 'debit' => $roundedGrand, 'credit' => '0.00', 'party_type' => 'customer', 'party_id' => $customerId, 'line_narration' => "Invoice {$seq['number']}"],
                ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_SALES_REVENUE), 'debit' => '0.00', 'credit' => $taxableTotal, 'party_type' => 'customer', 'party_id' => $customerId, 'line_narration' => "Sales Revenue {$seq['number']}"],
            ];
            if (bccomp($billDiscount, '0.00', 2) > 0) {
                $sLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_DISCOUNTS), 'debit' => $billDiscount, 'credit' => '0.00', 'line_narration' => "Bill Discount {$seq['number']}"];
            }
            if (bccomp($roundOff, '0.00', 2) > 0) {
                $sLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_OTHER_INCOME), 'debit' => '0.00', 'credit' => $roundOff, 'line_narration' => "Round off {$seq['number']}"];
            } elseif (bccomp($roundOff, '0.00', 2) < 0) {
                $sLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_DISCOUNTS), 'debit' => ltrim($roundOff, '-'), 'credit' => '0.00', 'line_narration' => "Round off {$seq['number']}"];
            }
            if (bccomp($cgstTotal, '0.00', 2) > 0) {
                $sLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_OUTPUT_CGST), 'debit' => '0.00', 'credit' => $cgstTotal, 'line_narration' => "Output CGST {$seq['number']}"];
            }
            if (bccomp($sgstTotal, '0.00', 2) > 0) {
                $sLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_OUTPUT_SGST), 'debit' => '0.00', 'credit' => $sgstTotal, 'line_narration' => "Output SGST {$seq['number']}"];
            }
            if (bccomp($igstTotal, '0.00', 2) > 0) {
                $sLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_OUTPUT_IGST), 'debit' => '0.00', 'credit' => $igstTotal, 'line_narration' => "Output IGST {$seq['number']}"];
            }

            $salesVoucherId = $acc->postVoucher($businessId, [
                'voucher_type' => 'sales',
                'voucher_date' => $invoiceDate,
                'reference_type' => 'sale',
                'reference_id' => $saleId,
                'narration' => "Sales Invoice {$seq['number']} - {$customer['name']}",
                'lines' => $sLines,
            ]);
            if ($isGst) {
                $acc->recordTaxTransaction($businessId, $salesVoucherId, 'sale', $saleId, $invoiceDate, 'output', $cgstTotal, $sgstTotal, $igstTotal, $taxableTotal);
            }

            if (bccomp($cogsTotal, '0.00', 2) > 0) {
                $acc->postVoucher($businessId, [
                    'voucher_type' => 'journal',
                    'voucher_date' => $invoiceDate,
                    'reference_type' => 'sale',
                    'reference_id' => $saleId,
                    'narration' => "COGS for {$seq['number']}",
                    'lines' => [
                        ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_COGS), 'debit' => $cogsTotal, 'credit' => '0.00'],
                        ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_INVENTORY), 'debit' => '0.00', 'credit' => $cogsTotal],
                    ],
                ]);
            }

            foreach ($validPayments as $vp) {
                $payCode = $acc->paymentAccountCode($vp['payment_mode']);
                $acc->postVoucher($businessId, [
                    'voucher_type' => 'receipt',
                    'voucher_date' => $invoiceDate,
                    'reference_type' => 'sale',
                    'reference_id' => $saleId,
                    'reference_no' => $vp['reference_no'],
                    'narration' => "POS Receipt ({$vp['payment_mode']}) on {$seq['number']}",
                    'lines' => [
                        ['account_id' => $acc->accountIdByCode($businessId, $payCode), 'debit' => $vp['amount'], 'credit' => '0.00', 'party_type' => 'customer', 'party_id' => $customerId],
                        ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_AR), 'debit' => '0.00', 'credit' => $vp['amount'], 'party_type' => 'customer', 'party_id' => $customerId],
                    ],
                ]);
            }

            AuditService::log(
                'sales',
                'sale_posted',
                "Posted invoice {$seq['number']} for ₹{$roundedGrand} ({$customer['name']})",
                'sale',
                $saleId
            );

            return $saleId;
        });
    }

    public function cancelSale(int $businessId, int $saleId, string $reason = 'Cancelled by authorized user'): void
    {
        Database::transaction(function (PDO $pdo) use ($businessId, $saleId, $reason): void {
            $stmt = $pdo->prepare("SELECT * FROM sales WHERE id = :id AND business_id = :bid FOR UPDATE");
            $stmt->execute(['id' => $saleId, 'bid' => $businessId]);
            $sale = $stmt->fetch();
            if (!$sale) {
                throw new ValidationException(['sale' => 'Invoice not found.']);
            }
            if ($sale['status'] === 'cancelled') {
                throw new ValidationException(['sale' => 'Invoice is already cancelled.']);
            }

            $itemsStmt = $pdo->prepare("
                SELECT si.*, p.base_unit_id, p.track_inventory
                FROM sale_items si
                INNER JOIN product_variants pv ON pv.id = si.variant_id
                INNER JOIN products p ON p.id = pv.product_id
                WHERE si.sale_id = :sid
            ");
            $itemsStmt->execute(['sid' => $saleId]);
            foreach ($itemsStmt->fetchAll() as $item) {
                $unreturned = bcsub((string) $item['base_qty'], (string) $item['returned_base_qty'], 4);
                if ((int) $item['track_inventory'] === 1 && bccomp($unreturned, '0.0000', 4) > 0) {
                    $this->inventory->receiveStock([
                        'business_id' => $businessId,
                        'warehouse_id' => (int) $sale['warehouse_id'],
                        'variant_id' => (int) $item['variant_id'],
                        'unit_id' => (int) $item['base_unit_id'],
                        'qty' => $unreturned,
                        'unit_cost' => $item['cost_per_base_unit'],
                        'movement_type' => 'sale_return',
                        'reference_type' => 'sale_cancel',
                        'reference_id' => $saleId,
                        'notes' => "Cancelled invoice {$sale['invoice_number']}: {$reason}",
                    ]);
                }
            }

            $pdo->prepare("UPDATE sale_payments SET status = 'reversed' WHERE sale_id = :sid")->execute(['sid' => $saleId]);
            $pdo->prepare("UPDATE sales SET status = 'cancelled', balance_due = 0.00, cancelled_at = NOW(), cancelled_by = :uid, notes = CONCAT(COALESCE(notes,''), ' | CANCELLED: ', :reason) WHERE id = :id")
                ->execute(['id' => $saleId, 'uid' => Auth::id(), 'reason' => $reason]);

            (new AccountingService())->reverseBySource($businessId, 'sale', $saleId, $reason);

            AuditService::log('sales', 'sale_cancelled', "Cancelled invoice {$sale['invoice_number']}: {$reason}", 'sale', $saleId);
        });
    }

    public function createSalesReturn(int $businessId, array $payload): int
    {
        $saleId = (int) ($payload['sale_id'] ?? 0);
        $items = $payload['items'] ?? [];
        if ($saleId <= 0 || empty($items) || !is_array($items)) {
            throw new ValidationException(['items' => 'Sale ID and at least one return item are required.']);
        }

        $restock = !isset($payload['restock_inventory']) || !empty($payload['restock_inventory']);
        $refundMode = $payload['refund_mode'] ?? 'credit_adjustment';

        return Database::transaction(function (PDO $pdo) use ($businessId, $saleId, $items, $payload, $restock, $refundMode): int {
            $sStmt = $pdo->prepare("SELECT * FROM sales WHERE id = :id AND business_id = :bid FOR UPDATE");
            $sStmt->execute(['id' => $saleId, 'bid' => $businessId]);
            $sale = $sStmt->fetch();
            if (!$sale || $sale['status'] !== 'posted') {
                throw new ValidationException(['sale_id' => 'Only posted invoices can have sales returns.']);
            }

            $seq = SequenceService::nextNumber($businessId, 'credit_note');
            $retNum = 'SR/' . date('y') . '-' . date('y', strtotime('+1 year')) . '/' . strtoupper(bin2hex(random_bytes(3)));
            $isInterState = (int) $sale['is_inter_state'] === 1;
            $isGst = (int) $sale['is_gst'] === 1;

            $taxableTotal = '0.00';
            $cgstTotal = '0.00';
            $sgstTotal = '0.00';
            $igstTotal = '0.00';
            $computed = [];

            foreach ($items as $row) {
                $saleItemId = (int) ($row['sale_item_id'] ?? 0);
                $qty = $this->converter->normalizeDecimal($row['qty'] ?? 0, 4);
                if ($saleItemId <= 0 || bccomp($qty, '0', 4) <= 0) {
                    continue;
                }

                $siStmt = $pdo->prepare("
                    SELECT si.*, pv.product_id, p.base_unit_id, p.tax_inclusive, p.track_inventory
                    FROM sale_items si
                    INNER JOIN product_variants pv ON pv.id = si.variant_id
                    INNER JOIN products p ON p.id = pv.product_id
                    WHERE si.id = :id AND si.sale_id = :sid
                    FOR UPDATE
                ");
                $siStmt->execute(['id' => $saleItemId, 'sid' => $saleId]);
                $si = $siStmt->fetch();
                if (!$si) {
                    throw new ValidationException(['sale_item_id' => 'Original sale item not found.']);
                }

                $unitId = !empty($row['unit_id']) ? (int) $row['unit_id'] : (int) $si['unit_id'];
                $baseQty = $this->converter->toBaseUnit((int) $si['product_id'], $qty, $unitId, (int) $si['variant_id']);
                $returnable = bcsub((string) $si['base_qty'], (string) $si['returned_base_qty'], 4);

                if (bccomp($baseQty, $returnable, 4) > 0) {
                    throw new ValidationException(['qty' => "Cannot return {$baseQty} base units; only {$returnable} remaining on invoice."]);
                }

                // Scale original unit price to return unit
                $origFactor = $this->converter->getConversionFactor((int) $si['product_id'], (int) $si['unit_id'], (int) $si['variant_id']);
                $retFactor = $this->converter->getConversionFactor((int) $si['product_id'], $unitId, (int) $si['variant_id']);
                $pricePerBase = bcdiv((string) $si['unit_price'], $origFactor, 6);
                $returnUnitPrice = $this->converter->roundDecimal(bcmul($pricePerBase, $retFactor, 6), 2);

                $calc = $this->gst->calculateLine(
                    $qty,
                    $returnUnitPrice,
                    0,
                    $si['gst_rate'],
                    $isInterState,
                    (bool) $si['tax_inclusive'],
                    $isGst
                );

                $pdo->prepare("UPDATE sale_items SET returned_base_qty = returned_base_qty + :rqty WHERE id = :id")
                    ->execute(['id' => $saleItemId, 'rqty' => $baseQty]);

                $taxableTotal = bcadd($taxableTotal, $calc['taxable_value'], 2);
                $cgstTotal = bcadd($cgstTotal, $calc['cgst_amount'], 2);
                $sgstTotal = bcadd($sgstTotal, $calc['sgst_amount'], 2);
                $igstTotal = bcadd($igstTotal, $calc['igst_amount'], 2);

                $computed[] = [
                    'si' => $si,
                    'unit_id' => $unitId,
                    'qty' => $qty,
                    'base_qty' => $baseQty,
                    'unit_price' => $returnUnitPrice,
                    'calc' => $calc,
                ];
            }

            if (empty($computed)) {
                throw new ValidationException(['items' => 'No valid return lines specified.']);
            }

            $grandTotal = bcadd(bcadd($taxableTotal, bcadd($cgstTotal, $sgstTotal, 2), 2), $igstTotal, 2);
            $returnDate = $payload['return_date'] ?? date('Y-m-d');

            $pdo->prepare("
                INSERT INTO sales_returns (
                    business_id, financial_year_id, sale_id, customer_id, warehouse_id,
                    return_number, return_date, restock_inventory, refund_mode, is_inter_state,
                    taxable_total, cgst_total, sgst_total, igst_total, grand_total, reason, status, created_by
                ) VALUES (
                    :bid, :fyid, :sid, :cid, :wid,
                    :rnum, :rdate, :restock, :rmode, :inter,
                    :taxable, :cgst, :sgst, :igst, :grand, :reason, 'posted', :uid
                )
            ")->execute([
                'bid' => $businessId,
                'fyid' => $seq['financial_year_id'],
                'sid' => $saleId,
                'cid' => $sale['customer_id'],
                'wid' => $sale['warehouse_id'],
                'rnum' => $retNum,
                'rdate' => $returnDate,
                'restock' => $restock ? 1 : 0,
                'rmode' => $refundMode,
                'inter' => $isInterState ? 1 : 0,
                'taxable' => $taxableTotal,
                'cgst' => $cgstTotal,
                'sgst' => $sgstTotal,
                'igst' => $igstTotal,
                'grand' => $grandTotal,
                'reason' => $payload['reason'] ?? 'Customer return',
                'uid' => Auth::id(),
            ]);
            $returnId = (int) $pdo->lastInsertId();

            $insSri = $pdo->prepare("
                INSERT INTO sales_return_items (
                    sales_return_id, sale_item_id, variant_id, unit_id, qty, base_qty,
                    unit_price, taxable_value, gst_rate, cgst_amount, sgst_amount, igst_amount, line_total
                ) VALUES (
                    :srid, :siid, :vid, :uid, :qty, :bqty, :price, :taxable, :gst, :cgst, :sgst, :igst, :total
                )
            ");

            foreach ($computed as $c) {
                $si = $c['si'];
                $insSri->execute([
                    'srid' => $returnId,
                    'siid' => $si['id'],
                    'vid' => $si['variant_id'],
                    'uid' => $c['unit_id'],
                    'qty' => $c['qty'],
                    'bqty' => $c['base_qty'],
                    'price' => $c['unit_price'],
                    'taxable' => $c['calc']['taxable_value'],
                    'gst' => $c['calc']['gst_rate'],
                    'cgst' => $c['calc']['cgst_amount'],
                    'sgst' => $c['calc']['sgst_amount'],
                    'igst' => $c['calc']['igst_amount'],
                    'total' => $c['calc']['line_total'],
                ]);

                if ($restock && (int) $si['track_inventory'] === 1) {
                    $this->inventory->receiveStock([
                        'business_id' => $businessId,
                        'warehouse_id' => (int) $sale['warehouse_id'],
                        'variant_id' => (int) $si['variant_id'],
                        'unit_id' => $c['unit_id'],
                        'qty' => $c['qty'],
                        'unit_cost' => $si['cost_per_base_unit'],
                        'movement_type' => 'sale_return',
                        'reference_type' => 'sales_return',
                        'reference_id' => $returnId,
                        'notes' => "Sales return {$retNum} (Inv {$sale['invoice_number']})",
                    ]);
                }
            }

            // Issue Credit Note
            $pdo->prepare("
                INSERT INTO credit_notes (business_id, sales_return_id, sale_id, customer_id, credit_note_number, issue_date, amount, status, notes, created_by)
                VALUES (:bid, :srid, :sid, :cid, :cnnum, :idate, :amt, 'active', :notes, :uid)
            ")->execute([
                'bid' => $businessId,
                'srid' => $returnId,
                'sid' => $saleId,
                'cid' => $sale['customer_id'],
                'cnnum' => $seq['number'],
                'idate' => $returnDate,
                'amt' => $grandTotal,
                'notes' => $payload['reason'] ?? "Credit Note against {$sale['invoice_number']}",
                'uid' => Auth::id(),
            ]);

            // Adjust invoice balance_due
            $newReturned = bcadd(number_format((float) $sale['returned_amount'], 2, '.', ''), $grandTotal, 2);
            $netInv = bcsub(number_format((float) $sale['grand_total'], 2, '.', ''), $newReturned, 2);
            $newDue = bcsub($netInv, number_format((float) $sale['paid_amount'], 2, '.', ''), 2);
            if (bccomp($newDue, '0.00', 2) < 0) {
                $newDue = '0.00';
            }
            $payStatus = bccomp($newDue, '0.00', 2) === 0 ? 'paid' : (bccomp((string) $sale['paid_amount'], '0.00', 2) > 0 ? 'partial' : 'unpaid');

            $pdo->prepare("UPDATE sales SET returned_amount = :ret, balance_due = :due, payment_status = :pst WHERE id = :id")
                ->execute(['id' => $saleId, 'ret' => $newReturned, 'due' => $newDue, 'pst' => $payStatus]);

            // Double-entry Credit Note Voucher + Output GST Reversal + Restock COGS Reversal
            $acc = new AccountingService();
            $cnCreditAcc = $refundMode === 'credit_adjustment'
                ? $acc->accountIdByCode($businessId, AccountingService::ACC_AR)
                : $acc->accountIdByCode($businessId, $acc->paymentAccountCode($refundMode));
            $cnLines = [
                ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_SALES_REVENUE), 'debit' => $taxableTotal, 'credit' => '0.00', 'party_type' => 'customer', 'party_id' => (int) $sale['customer_id'], 'line_narration' => "Sales Return {$retNum}"],
                ['account_id' => $cnCreditAcc, 'debit' => '0.00', 'credit' => $grandTotal, 'party_type' => 'customer', 'party_id' => (int) $sale['customer_id'], 'line_narration' => "Credit Note {$seq['number']}"],
            ];
            if (bccomp($cgstTotal, '0.00', 2) > 0) {
                $cnLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_OUTPUT_CGST), 'debit' => $cgstTotal, 'credit' => '0.00'];
            }
            if (bccomp($sgstTotal, '0.00', 2) > 0) {
                $cnLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_OUTPUT_SGST), 'debit' => $sgstTotal, 'credit' => '0.00'];
            }
            if (bccomp($igstTotal, '0.00', 2) > 0) {
                $cnLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_OUTPUT_IGST), 'debit' => $igstTotal, 'credit' => '0.00'];
            }
            $acc->postVoucher($businessId, [
                'voucher_type' => 'credit_note',
                'voucher_date' => $returnDate,
                'reference_type' => 'sales_return',
                'reference_id' => $returnId,
                'narration' => "Credit Note {$seq['number']} against {$sale['invoice_number']}",
                'lines' => $cnLines,
            ]);

            if ($restock) {
                $restockCogs = '0.00';
                foreach ($computed as $c) {
                    $lineCogs = $this->converter->roundDecimal(bcmul($c['base_qty'], (string) $c['si']['cost_per_base_unit'], 6), 2);
                    $restockCogs = bcadd($restockCogs, $lineCogs, 2);
                }
                if (bccomp($restockCogs, '0.00', 2) > 0) {
                    $acc->postVoucher($businessId, [
                        'voucher_type' => 'journal',
                        'voucher_date' => $returnDate,
                        'reference_type' => 'sales_return',
                        'reference_id' => $returnId,
                        'narration' => "Inventory restock on {$retNum}",
                        'lines' => [
                            ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_INVENTORY), 'debit' => $restockCogs, 'credit' => '0.00'],
                            ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_COGS), 'debit' => '0.00', 'credit' => $restockCogs],
                        ],
                    ]);
                }
            }

            AuditService::log('sales', 'sales_return_posted', "Posted Sales Return {$retNum} / Credit Note {$seq['number']} (₹{$grandTotal})", 'sales_return', $returnId);
            return $returnId;
        });
    }

    public function createQuotation(int $businessId, array $payload): int
    {
        $items = $payload['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            throw new ValidationException(['items' => 'At least one quotation item is required.']);
        }

        return Database::transaction(function (PDO $pdo) use ($businessId, $payload, $items): int {
            $seq = SequenceService::nextNumber($businessId, 'quotation');
            $taxableTotal = '0.00';
            $taxTotal = '0.00';
            $computed = [];

            foreach ($items as $row) {
                $variantId = (int) ($row['variant_id'] ?? 0);
                $unitId = (int) ($row['unit_id'] ?? 0);
                $qty = $this->converter->normalizeDecimal($row['qty'] ?? 0, 4);
                $unitPrice = number_format((float) ($row['unit_price'] ?? 0), 2, '.', '');
                if ($variantId <= 0 || $unitId <= 0 || bccomp($qty, '0', 4) <= 0) {
                    continue;
                }
                $meta = $this->getVariantSaleMeta($pdo, $businessId, $variantId);
                $calc = $this->gst->calculateLine($qty, $unitPrice, 0, $meta['gst_rate'], false, (bool) $meta['tax_inclusive'], true);
                $taxableTotal = bcadd($taxableTotal, $calc['taxable_value'], 2);
                $taxTotal = bcadd($taxTotal, $calc['total_tax'], 2);
                $computed[] = ['variant_id' => $variantId, 'unit_id' => $unitId, 'qty' => $qty, 'unit_price' => $unitPrice, 'gst_rate' => $calc['gst_rate'], 'line_total' => $calc['line_total']];
            }

            if (empty($computed)) {
                throw new ValidationException(['items' => 'No valid quotation lines found.']);
            }

            $grand = bcadd($taxableTotal, $taxTotal, 2);
            $pdo->prepare("
                INSERT INTO quotations (business_id, financial_year_id, customer_id, quotation_number, quotation_date, valid_until, price_tier, is_gst, taxable_total, tax_total, grand_total, notes, created_by)
                VALUES (:bid, :fyid, :cid, :qnum, :qdate, :valid, :tier, 1, :taxable, :tax, :grand, :notes, :uid)
            ")->execute([
                'bid' => $businessId,
                'fyid' => $seq['financial_year_id'],
                'cid' => (int) $payload['customer_id'],
                'qnum' => $seq['number'],
                'qdate' => $payload['quotation_date'] ?? date('Y-m-d'),
                'valid' => !empty($payload['valid_until']) ? $payload['valid_until'] : date('Y-m-d', strtotime('+15 days')),
                'tier' => ($payload['price_tier'] ?? 'retail') === 'wholesale' ? 'wholesale' : 'retail',
                'taxable' => $taxableTotal,
                'tax' => $taxTotal,
                'grand' => $grand,
                'notes' => $payload['notes'] ?? null,
                'uid' => Auth::id(),
            ]);
            $qId = (int) $pdo->lastInsertId();

            $ins = $pdo->prepare("INSERT INTO quotation_items (quotation_id, variant_id, unit_id, qty, unit_price, gst_rate, line_total) VALUES (:qid, :vid, :uid, :qty, :price, :gst, :total)");
            foreach ($computed as $c) {
                $ins->execute(['qid' => $qId, 'vid' => $c['variant_id'], 'uid' => $c['unit_id'], 'qty' => $c['qty'], 'price' => $c['unit_price'], 'gst' => $c['gst_rate'], 'total' => $c['line_total']]);
            }

            AuditService::log('sales', 'quotation_created', "Created Quotation {$seq['number']}", 'quotation', $qId);
            return $qId;
        });
    }

    public function createDeliveryChallan(int $businessId, array $payload): int
    {
        $items = $payload['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            throw new ValidationException(['items' => 'At least one delivery item is required.']);
        }

        return Database::transaction(function (PDO $pdo) use ($businessId, $payload, $items): int {
            $seq = SequenceService::nextNumber($businessId, 'challan');
            $pdo->prepare("
                INSERT INTO delivery_challans (business_id, financial_year_id, sale_id, customer_id, warehouse_id, challan_number, challan_date, vehicle_no, notes, created_by)
                VALUES (:bid, :fyid, :sid, :cid, :wid, :cnum, :cdate, :veh, :notes, :uid)
            ")->execute([
                'bid' => $businessId,
                'fyid' => $seq['financial_year_id'],
                'sid' => !empty($payload['sale_id']) ? (int) $payload['sale_id'] : null,
                'cid' => (int) $payload['customer_id'],
                'wid' => (int) $payload['warehouse_id'],
                'cnum' => $seq['number'],
                'cdate' => $payload['challan_date'] ?? date('Y-m-d'),
                'veh' => $payload['vehicle_no'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'uid' => Auth::id(),
            ]);
            $dcId = (int) $pdo->lastInsertId();

            $ins = $pdo->prepare("INSERT INTO delivery_items (challan_id, variant_id, unit_id, qty) VALUES (:dcid, :vid, :uid, :qty)");
            foreach ($items as $r) {
                $qty = $this->converter->normalizeDecimal($r['qty'] ?? 0, 4);
                if ((int) ($r['variant_id'] ?? 0) > 0 && bccomp($qty, '0', 4) > 0) {
                    $ins->execute(['dcid' => $dcId, 'vid' => (int) $r['variant_id'], 'uid' => (int) $r['unit_id'], 'qty' => $qty]);
                }
            }

            AuditService::log('sales', 'challan_created', "Created Delivery Challan {$seq['number']}", 'delivery_challan', $dcId);
            return $dcId;
        });
    }

    private function getVariantSaleMeta(PDO $pdo, int $businessId, int $variantId): array
    {
        $stmt = $pdo->prepare("
            SELECT pv.id AS variant_id, pv.product_id, pv.sku, pv.retail_price, pv.wholesale_price,
                   pv.min_selling_price, pv.landed_cost, p.tax_inclusive, p.track_inventory, tr.rate_percent AS gst_rate
            FROM product_variants pv
            INNER JOIN products p ON p.id = pv.product_id
            INNER JOIN tax_rates tr ON tr.id = p.tax_rate_id
            WHERE pv.id = :vid AND pv.business_id = :bid
            LIMIT 1
        ");
        $stmt->execute(['vid' => $variantId, 'bid' => $businessId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new ValidationException(['variant_id' => 'Product variant not found.']);
        }
        return $row;
    }
}
