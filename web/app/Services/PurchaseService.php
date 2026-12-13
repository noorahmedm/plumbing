<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;
use App\Models\Business;
use App\Models\Supplier;
use PDO;

/**
 * Atomic Purchase, Purchase Order, Landed Cost Allocation & Purchase Return Service.
 * All financial totals, GST input splits, unit conversions, and landed costs are computed server-side.
 */
final class PurchaseService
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

    public function createPurchaseOrder(int $businessId, array $payload): int
    {
        $items = $payload['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            throw new ValidationException(['items' => 'At least one line item is required for a purchase order.']);
        }

        return Database::transaction(function (PDO $pdo) use ($businessId, $payload, $items): int {
            $seq = SequenceService::nextNumber($businessId, 'purchase_order');
            $taxableTotal = '0.00';
            $taxTotal = '0.00';
            $computedItems = [];

            foreach ($items as $item) {
                $variantId = (int) ($item['variant_id'] ?? 0);
                $unitId = (int) ($item['unit_id'] ?? 0);
                $qty = $this->converter->normalizeDecimal($item['qty'] ?? 0, 4);
                $unitPrice = number_format((float) ($item['unit_price'] ?? 0), 2, '.', '');
                if ($variantId <= 0 || $unitId <= 0 || bccomp($qty, '0', 4) <= 0) {
                    continue;
                }

                $meta = $this->getVariantTaxMeta($pdo, $businessId, $variantId);
                $calc = $this->gst->calculateLine($qty, $unitPrice, 0, $meta['gst_rate'], false, false, true);

                $taxableTotal = bcadd($taxableTotal, $calc['taxable_value'], 2);
                $taxTotal = bcadd($taxTotal, $calc['total_tax'], 2);
                $computedItems[] = [
                    'variant_id' => $variantId,
                    'unit_id' => $unitId,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'gst_rate' => $calc['gst_rate'],
                    'line_total' => $calc['line_total'],
                ];
            }

            if (empty($computedItems)) {
                throw new ValidationException(['items' => 'No valid purchase order items provided.']);
            }

            $grandTotal = bcadd($taxableTotal, $taxTotal, 2);
            $pdo->prepare("
                INSERT INTO purchase_orders (
                    business_id, financial_year_id, supplier_id, warehouse_id,
                    po_number, po_date, expected_date, status, taxable_total, tax_total, grand_total, notes, created_by
                ) VALUES (
                    :bid, :fyid, :sid, :wid, :ponum, :podate, :expdate, 'sent', :taxable, :tax, :grand, :notes, :uid
                )
            ")->execute([
                'bid' => $businessId,
                'fyid' => $seq['financial_year_id'],
                'sid' => (int) $payload['supplier_id'],
                'wid' => (int) $payload['warehouse_id'],
                'ponum' => $seq['number'],
                'podate' => $payload['po_date'] ?? date('Y-m-d'),
                'expdate' => !empty($payload['expected_date']) ? $payload['expected_date'] : null,
                'taxable' => $taxableTotal,
                'tax' => $taxTotal,
                'grand' => $grandTotal,
                'notes' => $payload['notes'] ?? null,
                'uid' => Auth::id(),
            ]);
            $poId = (int) $pdo->lastInsertId();

            $insItem = $pdo->prepare("
                INSERT INTO purchase_order_items (purchase_order_id, variant_id, unit_id, qty, unit_price, gst_rate, line_total)
                VALUES (:poid, :vid, :uid, :qty, :price, :gst, :total)
            ");
            foreach ($computedItems as $ci) {
                $insItem->execute([
                    'poid' => $poId,
                    'vid' => $ci['variant_id'],
                    'uid' => $ci['unit_id'],
                    'qty' => $ci['qty'],
                    'price' => $ci['unit_price'],
                    'gst' => $ci['gst_rate'],
                    'total' => $ci['line_total'],
                ]);
            }

            AuditService::log('purchases', 'po_created', "Created PO {$seq['number']}", 'purchase_order', $poId);
            return $poId;
        });
    }

    /**
     * Posts a Purchase Bill atomically:
     * 1. Server-recalculates GST (CGST+SGST vs IGST) & proportional freight landed cost.
     * 2. Receives stock into InventoryService (updating stock_balances, stock_lots, stock_movements).
     * 3. Records optional immediate/partial payment in purchase_payments.
     */
    public function createPurchase(int $businessId, array $payload): int
    {
        $items = $payload['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            throw new ValidationException(['items' => 'At least one purchase item is required.']);
        }

        $supplierId = (int) ($payload['supplier_id'] ?? 0);
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $supplier = (new Supplier())->find($supplierId);
        if ($supplier === null || (int) $supplier['business_id'] !== $businessId) {
            throw new ValidationException(['supplier_id' => 'Valid supplier is required.']);
        }

        $business = (new Business())->find($businessId);
        $isGst = !isset($payload['is_gst']) || !empty($payload['is_gst']);
        $isInterState = $isGst && ($supplier['state_code'] !== $business['state_code']);

        $freight = number_format(max(0, (float) ($payload['freight_charges'] ?? 0)), 2, '.', '');
        $otherCharges = number_format(max(0, (float) ($payload['other_charges'] ?? 0)), 2, '.', '');
        $extraTotal = bcadd($freight, $otherCharges, 2);

        return Database::transaction(function (PDO $pdo) use (
            $businessId, $supplierId, $warehouseId, $payload, $items, $isGst, $isInterState, $freight, $otherCharges, $extraTotal, $supplier
        ): int {
            $seq = SequenceService::nextNumber($businessId, 'purchase');
            $poId = !empty($payload['purchase_order_id']) ? (int) $payload['purchase_order_id'] : null;

            $taxableTotal = '0.00';
            $discountTotal = '0.00';
            $cgstTotal = '0.00';
            $sgstTotal = '0.00';
            $igstTotal = '0.00';
            $computedLines = [];

            foreach ($items as $row) {
                $variantId = (int) ($row['variant_id'] ?? 0);
                $unitId = (int) ($row['unit_id'] ?? 0);
                $qty = $this->converter->normalizeDecimal($row['qty'] ?? 0, 4);
                $unitPrice = number_format(max(0, (float) ($row['unit_price'] ?? 0)), 2, '.', '');
                $discount = number_format(max(0, (float) ($row['discount_amount'] ?? 0)), 2, '.', '');

                if ($variantId <= 0 || $unitId <= 0 || bccomp($qty, '0', 4) <= 0) {
                    continue;
                }

                $meta = $this->getVariantTaxMeta($pdo, $businessId, $variantId);
                $baseQty = $this->converter->toBaseUnit((int) $meta['product_id'], $qty, $unitId, $variantId);
                $calc = $this->gst->calculateLine($qty, $unitPrice, $discount, $meta['gst_rate'], $isInterState, false, $isGst);

                $taxableTotal = bcadd($taxableTotal, $calc['taxable_value'], 2);
                $discountTotal = bcadd($discountTotal, $calc['discount_amount'], 2);
                $cgstTotal = bcadd($cgstTotal, $calc['cgst_amount'], 2);
                $sgstTotal = bcadd($sgstTotal, $calc['sgst_amount'], 2);
                $igstTotal = bcadd($igstTotal, $calc['igst_amount'], 2);

                $computedLines[] = [
                    'meta' => $meta,
                    'variant_id' => $variantId,
                    'unit_id' => $unitId,
                    'qty' => $qty,
                    'base_qty' => $baseQty,
                    'unit_price' => $unitPrice,
                    'calc' => $calc,
                ];
            }

            if (empty($computedLines)) {
                throw new ValidationException(['items' => 'No valid line items provided.']);
            }

            $taxTotal = bcadd(bcadd($cgstTotal, $sgstTotal, 2), $igstTotal, 2);
            $rawGrand = bcadd(bcadd($taxableTotal, $taxTotal, 2), $extraTotal, 2);
            $roundedGrand = number_format(round((float) $rawGrand), 2, '.', '');
            $roundOff = bcsub($roundedGrand, $rawGrand, 2);

            $initialPaid = number_format(max(0, (float) ($payload['paid_amount'] ?? 0)), 2, '.', '');
            if (bccomp($initialPaid, $roundedGrand, 2) > 0) {
                $initialPaid = $roundedGrand;
            }
            $balanceDue = bcsub($roundedGrand, $initialPaid, 2);
            $payStatus = bccomp($balanceDue, '0.00', 2) === 0
                ? 'paid'
                : (bccomp($initialPaid, '0.00', 2) > 0 ? 'partial' : 'unpaid');

            $purchaseDate = $payload['purchase_date'] ?? date('Y-m-d');
            $dueDate = !empty($payload['due_date'])
                ? $payload['due_date']
                : date('Y-m-d', strtotime($purchaseDate . ' +' . (int) $supplier['credit_days'] . ' days'));

            $pdo->prepare("
                INSERT INTO purchases (
                    business_id, financial_year_id, supplier_id, warehouse_id, purchase_order_id,
                    purchase_number, supplier_invoice_no, purchase_date, due_date, is_gst, is_inter_state,
                    taxable_total, discount_total, cgst_total, sgst_total, igst_total, tax_total,
                    freight_charges, other_charges, round_off, grand_total, paid_amount, balance_due,
                    payment_status, status, notes, created_by
                ) VALUES (
                    :bid, :fyid, :sid, :wid, :poid,
                    :pnum, :sinv, :pdate, :ddate, :isgst, :inter,
                    :taxable, :disc, :cgst, :sgst, :igst, :tax,
                    :freight, :other, :roundoff, :grand, :paid, :due,
                    :pstat, 'posted', :notes, :uid
                )
            ")->execute([
                'bid' => $businessId,
                'fyid' => $seq['financial_year_id'],
                'sid' => $supplierId,
                'wid' => $warehouseId,
                'poid' => $poId,
                'pnum' => $seq['number'],
                'sinv' => !empty($payload['supplier_invoice_no']) ? trim((string) $payload['supplier_invoice_no']) : null,
                'pdate' => $purchaseDate,
                'ddate' => $dueDate,
                'isgst' => $isGst ? 1 : 0,
                'inter' => $isInterState ? 1 : 0,
                'taxable' => $taxableTotal,
                'disc' => $discountTotal,
                'cgst' => $cgstTotal,
                'sgst' => $sgstTotal,
                'igst' => $igstTotal,
                'tax' => $taxTotal,
                'freight' => $freight,
                'other' => $otherCharges,
                'roundoff' => $roundOff,
                'grand' => $roundedGrand,
                'paid' => $initialPaid,
                'due' => $balanceDue,
                'pstat' => $payStatus,
                'notes' => $payload['notes'] ?? null,
                'uid' => Auth::id(),
            ]);
            $purchaseId = (int) $pdo->lastInsertId();

            // Insert purchase items with proportional landed cost allocation & update inventory
            $insItem = $pdo->prepare("
                INSERT INTO purchase_items (
                    purchase_id, variant_id, unit_id, qty, base_qty, unit_price, discount_amount,
                    taxable_value, gst_rate, cgst_amount, sgst_amount, igst_amount, line_total,
                    allocated_extra_cost, landed_unit_cost
                ) VALUES (
                    :pid, :vid, :uid, :qty, :bqty, :price, :disc,
                    :taxable, :gst, :cgst, :sgst, :igst, :total,
                    :alloc, :landed
                )
            ");

            foreach ($computedLines as $line) {
                $lineTaxable = $line['calc']['taxable_value'];
                $allocExtra = '0.00';
                if (bccomp($extraTotal, '0.00', 2) > 0 && bccomp($taxableTotal, '0.00', 2) > 0) {
                    $share = bcdiv($lineTaxable, $taxableTotal, 8);
                    $allocExtra = $this->converter->roundDecimal(bcmul($extraTotal, $share, 6), 2);
                }

                $totalBaseCost = bcadd($lineTaxable, $allocExtra, 2);
                $landedPerBase = $this->converter->roundDecimal(bcdiv($totalBaseCost, $line['base_qty'], 6), 2);

                $insItem->execute([
                    'pid' => $purchaseId,
                    'vid' => $line['variant_id'],
                    'uid' => $line['unit_id'],
                    'qty' => $line['qty'],
                    'bqty' => $line['base_qty'],
                    'price' => $line['unit_price'],
                    'disc' => $line['calc']['discount_amount'],
                    'taxable' => $lineTaxable,
                    'gst' => $line['calc']['gst_rate'],
                    'cgst' => $line['calc']['cgst_amount'],
                    'sgst' => $line['calc']['sgst_amount'],
                    'igst' => $line['calc']['igst_amount'],
                    'total' => $line['calc']['line_total'],
                    'alloc' => $allocExtra,
                    'landed' => $landedPerBase,
                ]);

                // Convert landed base cost back to input unit cost for InventoryService::receiveStock
                $factor = $this->converter->getConversionFactor((int) $line['meta']['product_id'], $line['unit_id'], $line['variant_id']);
                $landedPerInputUnit = $this->converter->roundDecimal(bcmul($landedPerBase, $factor, 6), 2);

                $this->inventory->receiveStock([
                    'business_id' => $businessId,
                    'warehouse_id' => $warehouseId,
                    'variant_id' => $line['variant_id'],
                    'unit_id' => $line['unit_id'],
                    'qty' => $line['qty'],
                    'unit_cost' => $landedPerInputUnit,
                    'movement_type' => 'purchase',
                    'reference_type' => 'purchase',
                    'reference_id' => $purchaseId,
                    'notes' => "Purchase {$seq['number']} ({$supplier['name']})",
                ]);

                // Update latest variant purchase_price & landed_cost reference
                $pdo->prepare("UPDATE product_variants SET landed_cost = :lc WHERE id = :vid")
                    ->execute(['lc' => $landedPerBase, 'vid' => $line['variant_id']]);
            }

            if (bccomp($initialPaid, '0.00', 2) > 0) {
                $paySeq = SequenceService::nextNumber($businessId, 'payment', (int) $seq['financial_year_id']);
                $pdo->prepare("
                    INSERT INTO purchase_payments (
                        business_id, supplier_id, purchase_id, payment_number, payment_date,
                        payment_mode, reference_no, amount, notes, status, created_by
                    ) VALUES (
                        :bid, :sid, :pid, :pnum, :pdate, :pmode, :ref, :amt, :notes, 'posted', :uid
                    )
                ")->execute([
                    'bid' => $businessId,
                    'sid' => $supplierId,
                    'pid' => $purchaseId,
                    'pnum' => $paySeq['number'],
                    'pdate' => $purchaseDate,
                    'pmode' => $payload['payment_mode'] ?? 'cash',
                    'ref' => $payload['payment_reference'] ?? null,
                    'amt' => $initialPaid,
                    'notes' => "Initial payment on {$seq['number']}",
                    'uid' => Auth::id(),
                ]);
            }

            if ($poId !== null) {
                $pdo->prepare("UPDATE purchase_orders SET status = 'received' WHERE id = :id AND business_id = :bid")
                    ->execute(['id' => $poId, 'bid' => $businessId]);
            }

            // Double-entry Accounting Posting (Purchase Voucher + Input GST + Optional Initial Payment)
            $acc = new AccountingService();
            $invAmount = bcadd(bcadd($taxableTotal, $extraTotal, 2), $roundOff, 2);
            $vLines = [
                ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_INVENTORY), 'debit' => $invAmount, 'credit' => '0.00', 'party_type' => 'supplier', 'party_id' => $supplierId, 'line_narration' => "Purchase {$seq['number']}"],
            ];
            if (bccomp($cgstTotal, '0.00', 2) > 0) {
                $vLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_INPUT_CGST), 'debit' => $cgstTotal, 'credit' => '0.00', 'line_narration' => "Input CGST on {$seq['number']}"];
            }
            if (bccomp($sgstTotal, '0.00', 2) > 0) {
                $vLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_INPUT_SGST), 'debit' => $sgstTotal, 'credit' => '0.00', 'line_narration' => "Input SGST on {$seq['number']}"];
            }
            if (bccomp($igstTotal, '0.00', 2) > 0) {
                $vLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_INPUT_IGST), 'debit' => $igstTotal, 'credit' => '0.00', 'line_narration' => "Input IGST on {$seq['number']}"];
            }
            $vLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_AP), 'debit' => '0.00', 'credit' => $roundedGrand, 'party_type' => 'supplier', 'party_id' => $supplierId, 'line_narration' => "Payable to {$supplier['name']}"];

            $vchId = $acc->postVoucher($businessId, [
                'voucher_type' => 'purchase',
                'voucher_date' => $purchaseDate,
                'reference_type' => 'purchase',
                'reference_id' => $purchaseId,
                'narration' => "Purchase {$seq['number']} from {$supplier['name']}",
                'lines' => $vLines,
            ]);
            $acc->recordTaxTransaction($businessId, $vchId, 'purchase', $purchaseId, $purchaseDate, 'input', $cgstTotal, $sgstTotal, $igstTotal, $taxableTotal);

            if (bccomp($initialPaid, '0.00', 2) > 0) {
                $payCode = $acc->paymentAccountCode((string) ($payload['payment_mode'] ?? 'cash'));
                $acc->postVoucher($businessId, [
                    'voucher_type' => 'payment',
                    'voucher_date' => $purchaseDate,
                    'reference_type' => 'purchase_initial_payment',
                    'reference_id' => $purchaseId,
                    'narration' => "Payment on {$seq['number']} to {$supplier['name']}",
                    'lines' => [
                        ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_AP), 'debit' => $initialPaid, 'credit' => '0.00', 'party_type' => 'supplier', 'party_id' => $supplierId],
                        ['account_id' => $acc->accountIdByCode($businessId, $payCode), 'debit' => '0.00', 'credit' => $initialPaid, 'party_type' => 'supplier', 'party_id' => $supplierId],
                    ],
                ]);
            }

            AuditService::log(
                'purchases',
                'purchase_posted',
                "Posted purchase {$seq['number']} for ₹{$roundedGrand} ({$supplier['name']})",
                'purchase',
                $purchaseId
            );

            return $purchaseId;
        });
    }

    /**
     * Posts a Purchase Return / Debit Note atomically:
     * Deducts stock via InventoryService and reduces supplier/purchase payable.
     */
    public function createPurchaseReturn(int $businessId, array $payload): int
    {
        $items = $payload['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            throw new ValidationException(['items' => 'At least one return item is required.']);
        }

        $supplierId = (int) $payload['supplier_id'];
        $warehouseId = (int) $payload['warehouse_id'];
        $purchaseId = !empty($payload['purchase_id']) ? (int) $payload['purchase_id'] : null;

        $supplier = (new Supplier())->find($supplierId);
        $business = (new Business())->find($businessId);
        if ($supplier === null || (int) $supplier['business_id'] !== $businessId) {
            throw new ValidationException(['supplier_id' => 'Supplier not found.']);
        }
        $isInterState = $supplier['state_code'] !== $business['state_code'];

        return Database::transaction(function (PDO $pdo) use ($businessId, $supplierId, $warehouseId, $purchaseId, $payload, $items, $isInterState, $supplier): int {
            $seq = SequenceService::nextNumber($businessId, 'debit_note');
            $taxableTotal = '0.00';
            $cgstTotal = '0.00';
            $sgstTotal = '0.00';
            $igstTotal = '0.00';
            $computed = [];

            foreach ($items as $row) {
                $variantId = (int) ($row['variant_id'] ?? 0);
                $unitId = (int) ($row['unit_id'] ?? 0);
                $purchaseItemId = !empty($row['purchase_item_id']) ? (int) $row['purchase_item_id'] : null;
                $qty = $this->converter->normalizeDecimal($row['qty'] ?? 0, 4);
                $unitPrice = number_format(max(0, (float) ($row['unit_price'] ?? 0)), 2, '.', '');
                if ($variantId <= 0 || $unitId <= 0 || bccomp($qty, '0', 4) <= 0) {
                    continue;
                }

                $meta = $this->getVariantTaxMeta($pdo, $businessId, $variantId);
                $baseQty = $this->converter->toBaseUnit((int) $meta['product_id'], $qty, $unitId, $variantId);

                if ($purchaseItemId !== null) {
                    $piStmt = $pdo->prepare("SELECT * FROM purchase_items WHERE id = :id FOR UPDATE");
                    $piStmt->execute(['id' => $purchaseItemId]);
                    $pi = $piStmt->fetch();
                    if (!$pi) {
                        throw new ValidationException(['purchase_item_id' => 'Original purchase line item not found.']);
                    }
                    $returnable = bcsub((string) $pi['base_qty'], (string) $pi['returned_base_qty'], 4);
                    if (bccomp($baseQty, $returnable, 4) > 0) {
                        throw new ValidationException(['qty' => "Return quantity ({$baseQty}) exceeds remaining purchased quantity ({$returnable})."]);
                    }
                    $pdo->prepare("UPDATE purchase_items SET returned_base_qty = returned_base_qty + :rqty WHERE id = :id")
                        ->execute(['id' => $purchaseItemId, 'rqty' => $baseQty]);
                }

                $calc = $this->gst->calculateLine($qty, $unitPrice, 0, $meta['gst_rate'], $isInterState, false, true);
                $taxableTotal = bcadd($taxableTotal, $calc['taxable_value'], 2);
                $cgstTotal = bcadd($cgstTotal, $calc['cgst_amount'], 2);
                $sgstTotal = bcadd($sgstTotal, $calc['sgst_amount'], 2);
                $igstTotal = bcadd($igstTotal, $calc['igst_amount'], 2);

                $computed[] = [
                    'purchase_item_id' => $purchaseItemId,
                    'variant_id' => $variantId,
                    'unit_id' => $unitId,
                    'qty' => $qty,
                    'base_qty' => $baseQty,
                    'unit_price' => $unitPrice,
                    'calc' => $calc,
                ];
            }

            if (empty($computed)) {
                throw new ValidationException(['items' => 'No valid return items specified.']);
            }

            $grandTotal = bcadd(bcadd($taxableTotal, bcadd($cgstTotal, $sgstTotal, 2), 2), $igstTotal, 2);
            $pdo->prepare("
                INSERT INTO purchase_returns (
                    business_id, financial_year_id, supplier_id, purchase_id, warehouse_id,
                    debit_note_number, return_date, is_inter_state, taxable_total,
                    cgst_total, sgst_total, igst_total, grand_total, reason, status, created_by
                ) VALUES (
                    :bid, :fyid, :sid, :pid, :wid,
                    :dnnum, :rdate, :inter, :taxable, :cgst, :sgst, :igst, :grand, :reason, 'posted', :uid
                )
            ")->execute([
                'bid' => $businessId,
                'fyid' => $seq['financial_year_id'],
                'sid' => $supplierId,
                'pid' => $purchaseId,
                'wid' => $warehouseId,
                'dnnum' => $seq['number'],
                'rdate' => $payload['return_date'] ?? date('Y-m-d'),
                'inter' => $isInterState ? 1 : 0,
                'taxable' => $taxableTotal,
                'cgst' => $cgstTotal,
                'sgst' => $sgstTotal,
                'igst' => $igstTotal,
                'grand' => $grandTotal,
                'reason' => $payload['reason'] ?? 'Returned to supplier',
                'uid' => Auth::id(),
            ]);
            $returnId = (int) $pdo->lastInsertId();

            $insItem = $pdo->prepare("
                INSERT INTO purchase_return_items (
                    purchase_return_id, purchase_item_id, variant_id, unit_id, qty, base_qty,
                    unit_price, taxable_value, gst_rate, cgst_amount, sgst_amount, igst_amount, line_total
                ) VALUES (
                    :prid, :piid, :vid, :uid, :qty, :bqty, :price, :taxable, :gst, :cgst, :sgst, :igst, :total
                )
            ");

            foreach ($computed as $c) {
                $insItem->execute([
                    'prid' => $returnId,
                    'piid' => $c['purchase_item_id'],
                    'vid' => $c['variant_id'],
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

                $this->inventory->deductStock([
                    'business_id' => $businessId,
                    'warehouse_id' => $warehouseId,
                    'variant_id' => $c['variant_id'],
                    'unit_id' => $c['unit_id'],
                    'qty' => $c['qty'],
                    'movement_type' => 'purchase_return',
                    'reference_type' => 'purchase_return',
                    'reference_id' => $returnId,
                    'notes' => "Debit Note {$seq['number']} ({$supplier['name']})",
                ]);
            }

            if ($purchaseId !== null) {
                $pStmt = $pdo->prepare("SELECT * FROM purchases WHERE id = :id FOR UPDATE");
                $pStmt->execute(['id' => $purchaseId]);
                $pur = $pStmt->fetch();
                if ($pur) {
                    $newReturned = bcadd(number_format((float) $pur['returned_amount'], 2, '.', ''), $grandTotal, 2);
                    $netBill = bcsub(number_format((float) $pur['grand_total'], 2, '.', ''), $newReturned, 2);
                    $newDue = bcsub($netBill, number_format((float) $pur['paid_amount'], 2, '.', ''), 2);
                    if (bccomp($newDue, '0.00', 2) < 0) {
                        $newDue = '0.00';
                    }
                    $payStatus = bccomp($newDue, '0.00', 2) === 0 ? 'paid' : (bccomp((string) $pur['paid_amount'], '0.00', 2) > 0 ? 'partial' : 'unpaid');
                    $pdo->prepare("UPDATE purchases SET returned_amount = :ret, balance_due = :due, payment_status = :pst WHERE id = :id")
                        ->execute(['id' => $purchaseId, 'ret' => $newReturned, 'due' => $newDue, 'pst' => $payStatus]);
                }
            }

            // Double-entry Debit Note Voucher
            $acc = new AccountingService();
            $dnLines = [
                ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_AP), 'debit' => $grandTotal, 'credit' => '0.00', 'party_type' => 'supplier', 'party_id' => $supplierId, 'line_narration' => "Debit Note {$seq['number']}"],
                ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_INVENTORY), 'debit' => '0.00', 'credit' => $taxableTotal, 'line_narration' => "Inventory returned {$seq['number']}"],
            ];
            if (bccomp($cgstTotal, '0.00', 2) > 0) {
                $dnLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_INPUT_CGST), 'debit' => '0.00', 'credit' => $cgstTotal];
            }
            if (bccomp($sgstTotal, '0.00', 2) > 0) {
                $dnLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_INPUT_SGST), 'debit' => '0.00', 'credit' => $sgstTotal];
            }
            if (bccomp($igstTotal, '0.00', 2) > 0) {
                $dnLines[] = ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_INPUT_IGST), 'debit' => '0.00', 'credit' => $igstTotal];
            }
            $acc->postVoucher($businessId, [
                'voucher_type' => 'debit_note',
                'voucher_date' => $payload['return_date'] ?? date('Y-m-d'),
                'reference_type' => 'purchase_return',
                'reference_id' => $returnId,
                'narration' => "Debit Note {$seq['number']} to {$supplier['name']}",
                'lines' => $dnLines,
            ]);

            AuditService::log('purchases', 'purchase_return_posted', "Posted Debit Note {$seq['number']} for ₹{$grandTotal}", 'purchase_return', $returnId);
            return $returnId;
        });
    }

    private function getVariantTaxMeta(PDO $pdo, int $businessId, int $variantId): array
    {
        $stmt = $pdo->prepare("
            SELECT pv.id AS variant_id, pv.product_id, tr.rate_percent AS gst_rate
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
