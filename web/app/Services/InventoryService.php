<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;
use App\Models\Business;
use PDO;

/**
 * Centralized Inventory Engine.
 * Guarantees atomic movements, row-level locking (FOR UPDATE), negative stock prevention,
 * unit conversions via UnitConversionService, and cut-length pipe lot tracking.
 */
final class InventoryService
{
    private UnitConversionService $converter;

    public function __construct()
    {
        $this->converter = new UnitConversionService();
    }

    public function receiveStock(array $params): array
    {
        $businessId = (int) $params['business_id'];
        $warehouseId = (int) $params['warehouse_id'];
        $variantId = (int) $params['variant_id'];
        $unitId = (int) $params['unit_id'];
        $inputQty = $this->converter->normalizeDecimal($params['qty'], 4);
        $unitCostInput = number_format(max(0, (float) ($params['unit_cost'] ?? 0)), 2, '.', '');
        $movementType = (string) ($params['movement_type'] ?? 'opening');
        $refType = $params['reference_type'] ?? null;
        $refId = isset($params['reference_id']) ? (int) $params['reference_id'] : null;
        $notes = $params['notes'] ?? null;
        $locationId = isset($params['location_id']) && $params['location_id'] ? (int) $params['location_id'] : null;

        if (bccomp($inputQty, '0', 4) <= 0) {
            throw new ValidationException(['qty' => 'Quantity must be greater than zero.']);
        }

        return Database::transaction(function (PDO $pdo) use (
            $businessId, $warehouseId, $variantId, $unitId, $inputQty, $unitCostInput,
            $movementType, $refType, $refId, $notes, $locationId
        ): array {
            $meta = $this->getVariantProductMeta($pdo, $businessId, $variantId);
            $factor = $this->converter->getConversionFactor((int) $meta['product_id'], $unitId, $variantId);
            $baseQty = $this->converter->toBaseUnit((int) $meta['product_id'], $inputQty, $unitId, $variantId);

            // Convert unit cost from input unit to base unit cost
            $baseUnitCost = bccomp($factor, '0', 6) > 0
                ? $this->converter->roundDecimal(bcdiv($unitCostInput, $factor, 6), 2)
                : $unitCostInput;
            if (bccomp($baseUnitCost, '0.00', 2) === 0 && bccomp((string) $meta['landed_cost'], '0.00', 2) > 0) {
                $baseUnitCost = number_format((float) $meta['landed_cost'], 2, '.', '');
            }

            $balance = $this->lockOrCreateBalance($pdo, $businessId, $warehouseId, $variantId);
            $oldQty = number_format((float) $balance['quantity'], 4, '.', '');
            $oldAvg = number_format((float) $balance['avg_cost'], 2, '.', '');
            $newQty = bcadd($oldQty, $baseQty, 4);

            // Weighted average cost calculation
            if (bccomp($newQty, '0', 4) > 0) {
                $oldVal = bcmul(max(0, (float) $oldQty) > 0 ? $oldQty : '0.0000', $oldAvg, 6);
                $inVal = bcmul($baseQty, $baseUnitCost, 6);
                $newAvg = $this->converter->roundDecimal(bcdiv(bcadd($oldVal, $inVal, 6), $newQty, 6), 2);
            } else {
                $newAvg = $baseUnitCost;
            }

            $updBal = $pdo->prepare("
                UPDATE stock_balances
                SET quantity = :qty, avg_cost = :avg_cost, last_movement_at = NOW()
                WHERE id = :id
            ");
            $updBal->execute([
                'id' => $balance['id'],
                'qty' => $newQty,
                'avg_cost' => $newAvg,
            ]);

            $lotId = $this->createLotsOnReceive($pdo, $businessId, $warehouseId, $locationId, $meta, $baseQty, $baseUnitCost);

            $mvStmt = $pdo->prepare("
                INSERT INTO stock_movements (
                    business_id, warehouse_id, variant_id, lot_id, movement_type,
                    reference_type, reference_id, input_unit_id, input_qty, base_qty,
                    balance_after, unit_cost, notes, created_by
                ) VALUES (
                    :business_id, :warehouse_id, :variant_id, :lot_id, :movement_type,
                    :reference_type, :reference_id, :input_unit_id, :input_qty, :base_qty,
                    :balance_after, :unit_cost, :notes, :created_by
                )
            ");
            $mvStmt->execute([
                'business_id' => $businessId,
                'warehouse_id' => $warehouseId,
                'variant_id' => $variantId,
                'lot_id' => $lotId,
                'movement_type' => $movementType,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'input_unit_id' => $unitId,
                'input_qty' => $inputQty,
                'base_qty' => $baseQty,
                'balance_after' => $newQty,
                'unit_cost' => $baseUnitCost,
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            return [
                'variant_id' => $variantId,
                'warehouse_id' => $warehouseId,
                'base_qty' => $baseQty,
                'balance_after' => $newQty,
                'lot_id' => $lotId,
                'movement_id' => (int) $pdo->lastInsertId(),
            ];
        });
    }

    public function deductStock(array $params): array
    {
        $businessId = (int) $params['business_id'];
        $warehouseId = (int) $params['warehouse_id'];
        $variantId = (int) $params['variant_id'];
        $unitId = (int) $params['unit_id'];
        $inputQty = $this->converter->normalizeDecimal($params['qty'], 4);
        $movementType = (string) ($params['movement_type'] ?? 'sale');
        $refType = $params['reference_type'] ?? null;
        $refId = isset($params['reference_id']) ? (int) $params['reference_id'] : null;
        $notes = $params['notes'] ?? null;

        if (bccomp($inputQty, '0', 4) <= 0) {
            throw new ValidationException(['qty' => 'Quantity must be greater than zero.']);
        }

        return Database::transaction(function (PDO $pdo) use (
            $businessId, $warehouseId, $variantId, $unitId, $inputQty, $movementType, $refType, $refId, $notes
        ): array {
            $meta = $this->getVariantProductMeta($pdo, $businessId, $variantId);
            $baseQty = $this->converter->toBaseUnit((int) $meta['product_id'], $inputQty, $unitId, $variantId);

            $balance = $this->lockOrCreateBalance($pdo, $businessId, $warehouseId, $variantId);
            $onHand = number_format((float) $balance['quantity'], 4, '.', '');
            $reserved = number_format((float) $balance['reserved_qty'], 4, '.', '');
            $available = bcsub($onHand, $reserved, 4);

            $settings = (new Business())->getSettings($businessId);
            $allowNegative = ($settings['allow_negative_stock'] ?? '0') === '1';

            if (!$allowNegative && bccomp($available, $baseQty, 4) < 0) {
                throw new ValidationException([
                    'stock' => "Insufficient available stock for {$meta['product_name']} ({$meta['sku']}). Available: {$available} {$meta['base_unit_code']}, Requested: {$baseQty} {$meta['base_unit_code']}.",
                ]);
            }

            $newQty = bcsub($onHand, $baseQty, 4);
            $pdo->prepare("UPDATE stock_balances SET quantity = :qty, last_movement_at = NOW() WHERE id = :id")
                ->execute(['id' => $balance['id'], 'qty' => $newQty]);

            $allocatedLotId = null;
            if ((int) $meta['is_cuttable_pipe'] === 1) {
                $allocatedLotId = $this->allocateFromPipeLots($pdo, $businessId, $warehouseId, $meta, $baseQty);
            }

            $signedDelta = '-' . $baseQty;
            $mvStmt = $pdo->prepare("
                INSERT INTO stock_movements (
                    business_id, warehouse_id, variant_id, lot_id, movement_type,
                    reference_type, reference_id, input_unit_id, input_qty, base_qty,
                    balance_after, unit_cost, notes, created_by
                ) VALUES (
                    :business_id, :warehouse_id, :variant_id, :lot_id, :movement_type,
                    :reference_type, :reference_id, :input_unit_id, :input_qty, :base_qty,
                    :balance_after, :unit_cost, :notes, :created_by
                )
            ");
            $mvStmt->execute([
                'business_id' => $businessId,
                'warehouse_id' => $warehouseId,
                'variant_id' => $variantId,
                'lot_id' => $allocatedLotId,
                'movement_type' => $movementType,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'input_unit_id' => $unitId,
                'input_qty' => $inputQty,
                'base_qty' => $signedDelta,
                'balance_after' => $newQty,
                'unit_cost' => $balance['avg_cost'],
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            return [
                'variant_id' => $variantId,
                'warehouse_id' => $warehouseId,
                'base_qty_deducted' => $baseQty,
                'balance_after' => $newQty,
                'lot_id' => $allocatedLotId,
                'movement_id' => (int) $pdo->lastInsertId(),
            ];
        });
    }

    public function recordAdjustment(int $businessId, array $payload): int
    {
        $warehouseId = (int) $payload['warehouse_id'];
        $variantId = (int) $payload['variant_id'];
        $unitId = (int) $payload['unit_id'];
        $reasonType = (string) $payload['reason_type']; // opening, increase, decrease, damaged
        $qty = $this->converter->normalizeDecimal($payload['qty'], 4);
        $unitCost = number_format((float) ($payload['unit_cost'] ?? 0), 2, '.', '');
        $notes = trim((string) ($payload['notes'] ?? ''));

        $isIn = in_array($reasonType, ['opening', 'increase'], true);
        $movementType = match ($reasonType) {
            'opening' => 'opening',
            'increase' => 'adjustment_in',
            'damaged' => 'damaged',
            default => 'adjustment_out',
        };

        return Database::transaction(function (PDO $pdo) use (
            $businessId, $warehouseId, $variantId, $unitId, $reasonType, $qty, $unitCost, $notes, $isIn, $movementType
        ): int {
            $adjNumber = 'ADJ/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3)));
            $stmt = $pdo->prepare("
                INSERT INTO stock_adjustments (business_id, warehouse_id, adjustment_number, adjustment_date, reason_type, notes, created_by)
                VALUES (:bid, :wid, :num, CURDATE(), :reason, :notes, :uid)
            ");
            $stmt->execute([
                'bid' => $businessId,
                'wid' => $warehouseId,
                'num' => $adjNumber,
                'reason' => $reasonType,
                'notes' => $notes ?: null,
                'uid' => Auth::id(),
            ]);
            $adjId = (int) $pdo->lastInsertId();

            if ($isIn) {
                $res = $this->receiveStock([
                    'business_id' => $businessId,
                    'warehouse_id' => $warehouseId,
                    'variant_id' => $variantId,
                    'unit_id' => $unitId,
                    'qty' => $qty,
                    'unit_cost' => $unitCost,
                    'movement_type' => $movementType,
                    'reference_type' => 'stock_adjustment',
                    'reference_id' => $adjId,
                    'notes' => $notes ?: "Stock {$reasonType} ({$adjNumber})",
                ]);
                $baseQty = $res['base_qty'];
            } else {
                $res = $this->deductStock([
                    'business_id' => $businessId,
                    'warehouse_id' => $warehouseId,
                    'variant_id' => $variantId,
                    'unit_id' => $unitId,
                    'qty' => $qty,
                    'movement_type' => $movementType,
                    'reference_type' => 'stock_adjustment',
                    'reference_id' => $adjId,
                    'notes' => $notes ?: "Stock {$reasonType} ({$adjNumber})",
                ]);
                $baseQty = $res['base_qty_deducted'];
            }

            $pdo->prepare("
                INSERT INTO stock_adjustment_items (adjustment_id, variant_id, unit_id, direction, input_qty, base_qty, unit_cost)
                VALUES (:aid, :vid, :uid, :dir, :iqty, :bqty, :cost)
            ")->execute([
                'aid' => $adjId,
                'vid' => $variantId,
                'uid' => $unitId,
                'dir' => $isIn ? 'in' : 'out',
                'iqty' => $qty,
                'bqty' => $baseQty,
                'cost' => $unitCost,
            ]);

            AuditService::log('inventory', 'stock_adjustment', "Posted {$adjNumber} ({$reasonType})", 'stock_adjustment', $adjId);
            return $adjId;
        });
    }

    public function transferStock(int $businessId, array $payload): int
    {
        $fromWh = (int) $payload['from_warehouse_id'];
        $toWh = (int) $payload['to_warehouse_id'];
        $variantId = (int) $payload['variant_id'];
        $unitId = (int) $payload['unit_id'];
        $qty = $this->converter->normalizeDecimal($payload['qty'], 4);
        $notes = trim((string) ($payload['notes'] ?? ''));

        if ($fromWh === $toWh) {
            throw new ValidationException(['to_warehouse_id' => 'Source and destination warehouses must be different.']);
        }

        return Database::transaction(function (PDO $pdo) use ($businessId, $fromWh, $toWh, $variantId, $unitId, $qty, $notes): int {
            $transferNumber = 'TRF/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare("
                INSERT INTO stock_transfers (business_id, transfer_number, from_warehouse_id, to_warehouse_id, transfer_date, notes, created_by)
                VALUES (:bid, :num, :fwh, :twh, CURDATE(), :notes, :uid)
            ")->execute([
                'bid' => $businessId,
                'num' => $transferNumber,
                'fwh' => $fromWh,
                'twh' => $toWh,
                'notes' => $notes ?: null,
                'uid' => Auth::id(),
            ]);
            $transferId = (int) $pdo->lastInsertId();

            $deducted = $this->deductStock([
                'business_id' => $businessId,
                'warehouse_id' => $fromWh,
                'variant_id' => $variantId,
                'unit_id' => $unitId,
                'qty' => $qty,
                'movement_type' => 'transfer_out',
                'reference_type' => 'stock_transfer',
                'reference_id' => $transferId,
                'notes' => $notes ?: "Transfer out {$transferNumber}",
            ]);

            $srcBal = $this->lockOrCreateBalance($pdo, $businessId, $fromWh, $variantId);

            $this->receiveStock([
                'business_id' => $businessId,
                'warehouse_id' => $toWh,
                'variant_id' => $variantId,
                'unit_id' => $unitId,
                'qty' => $qty,
                'unit_cost' => $srcBal['avg_cost'],
                'movement_type' => 'transfer_in',
                'reference_type' => 'stock_transfer',
                'reference_id' => $transferId,
                'notes' => $notes ?: "Transfer in {$transferNumber}",
            ]);

            $pdo->prepare("
                INSERT INTO stock_transfer_items (transfer_id, variant_id, unit_id, input_qty, base_qty)
                VALUES (:tid, :vid, :uid, :iqty, :bqty)
            ")->execute([
                'tid' => $transferId,
                'vid' => $variantId,
                'uid' => $unitId,
                'iqty' => $qty,
                'bqty' => $deducted['base_qty_deducted'],
            ]);

            AuditService::log('inventory', 'stock_transfer', "Transferred stock {$transferNumber}", 'stock_transfer', $transferId);
            return $transferId;
        });
    }

    public function recordPhysicalCount(int $businessId, int $warehouseId, int $variantId, string $countedQty, string $notes = ''): int
    {
        $cleanCounted = $this->converter->normalizeDecimal($countedQty, 4);
        if (bccomp($cleanCounted, '0', 4) < 0) {
            throw new ValidationException(['counted_qty' => 'Counted physical stock cannot be negative.']);
        }

        return Database::transaction(function (PDO $pdo) use ($businessId, $warehouseId, $variantId, $cleanCounted, $notes): int {
            $balance = $this->lockOrCreateBalance($pdo, $businessId, $warehouseId, $variantId);
            $systemQty = number_format((float) $balance['quantity'], 4, '.', '');
            $variance = bcsub($cleanCounted, $systemQty, 4);

            $countNum = 'CNT/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare("
                INSERT INTO stock_counts (business_id, warehouse_id, count_number, count_date, notes, created_by)
                VALUES (:bid, :wid, :num, CURDATE(), :notes, :uid)
            ")->execute([
                'bid' => $businessId,
                'wid' => $warehouseId,
                'num' => $countNum,
                'notes' => $notes ?: null,
                'uid' => Auth::id(),
            ]);
            $countId = (int) $pdo->lastInsertId();

            $pdo->prepare("
                INSERT INTO stock_count_items (stock_count_id, variant_id, system_qty, counted_qty, variance_qty)
                VALUES (:cid, :vid, :sys, :cnt, :var)
            ")->execute([
                'cid' => $countId,
                'vid' => $variantId,
                'sys' => $systemQty,
                'cnt' => $cleanCounted,
                'var' => $variance,
            ]);

            $meta = $this->getVariantProductMeta($pdo, $businessId, $variantId);
            if (bccomp($variance, '0', 4) > 0) {
                $this->receiveStock([
                    'business_id' => $businessId,
                    'warehouse_id' => $warehouseId,
                    'variant_id' => $variantId,
                    'unit_id' => (int) $meta['base_unit_id'],
                    'qty' => $variance,
                    'unit_cost' => $balance['avg_cost'],
                    'movement_type' => 'count_variance',
                    'reference_type' => 'stock_count',
                    'reference_id' => $countId,
                    'notes' => "Physical verification surplus ({$countNum})",
                ]);
            } elseif (bccomp($variance, '0', 4) < 0) {
                $absVar = ltrim($variance, '-');
                $this->deductStock([
                    'business_id' => $businessId,
                    'warehouse_id' => $warehouseId,
                    'variant_id' => $variantId,
                    'unit_id' => (int) $meta['base_unit_id'],
                    'qty' => $absVar,
                    'movement_type' => 'count_variance',
                    'reference_type' => 'stock_count',
                    'reference_id' => $countId,
                    'notes' => "Physical verification shortage ({$countNum})",
                ]);
            }

            AuditService::log('inventory', 'physical_count', "Verified stock {$countNum} (variance {$variance})", 'stock_count', $countId);
            return $countId;
        });
    }

    public function getStockOverview(int $businessId, ?int $warehouseId = null, string $search = ''): array
    {
        $pdo = Database::connection();
        $where = ['pv.business_id = :bid', 'p.is_active = 1', 'pv.is_active = 1'];
        $params = ['bid' => $businessId];

        if ($search !== '') {
            $where[] = '(p.name LIKE :q1 OR pv.sku LIKE :q2 OR pv.variant_name LIKE :q3)';
            $like = '%' . $search . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        $whFilter = $warehouseId ? 'AND sb.warehouse_id = :wid' : '';
        if ($warehouseId) {
            $params['wid'] = $warehouseId;
        }

        $sql = "
            SELECT pv.id AS variant_id, pv.sku, pv.variant_name, pv.reorder_level, pv.landed_cost,
                   p.id AS product_id, p.name AS product_name, p.is_cuttable_pipe, p.standard_length,
                   u.id AS base_unit_id, u.code AS base_unit_code,
                   c.name AS category_name,
                   COALESCE(SUM(sb.quantity), 0.0000) AS total_qty,
                   COALESCE(SUM(sb.reserved_qty), 0.0000) AS total_reserved,
                   COALESCE(SUM(sb.quantity * sb.avg_cost), 0.00) AS stock_value,
                   (SELECT COALESCE(SUM(sl.pieces_remaining), 0)
                    FROM stock_lots sl
                    WHERE sl.variant_id = pv.id AND sl.status = 'available' AND sl.lot_type = 'full_pipe'" . ($warehouseId ? " AND sl.warehouse_id = {$warehouseId}" : '') . ") AS whole_pipes,
                   (SELECT COALESCE(SUM(sl.pieces_remaining), 0)
                    FROM stock_lots sl
                    WHERE sl.variant_id = pv.id AND sl.status = 'available' AND sl.lot_type = 'cut_remnant'" . ($warehouseId ? " AND sl.warehouse_id = {$warehouseId}" : '') . ") AS cut_remnants_count
            FROM product_variants pv
            INNER JOIN products p ON p.id = pv.product_id
            INNER JOIN units u ON u.id = p.base_unit_id
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN stock_balances sb ON sb.variant_id = pv.id {$whFilter}
            WHERE " . implode(' AND ', $where) . "
            GROUP BY pv.id
            ORDER BY p.name ASC, pv.id ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getPipeLots(int $businessId, ?int $variantId = null, bool $availableOnly = true): array
    {
        $pdo = Database::connection();
        $sql = "
            SELECT sl.*, w.name AS warehouse_name, w.code AS warehouse_code,
                   pv.sku, pv.variant_name, p.name AS product_name, u.code AS base_unit_code
            FROM stock_lots sl
            INNER JOIN warehouses w ON w.id = sl.warehouse_id
            INNER JOIN product_variants pv ON pv.id = sl.variant_id
            INNER JOIN products p ON p.id = pv.product_id
            INNER JOIN units u ON u.id = p.base_unit_id
            WHERE sl.business_id = :bid
        ";
        $params = ['bid' => $businessId];
        if ($variantId !== null) {
            $sql .= " AND sl.variant_id = :vid";
            $params['vid'] = $variantId;
        }
        if ($availableOnly) {
            $sql .= " AND sl.status = 'available' AND sl.total_length_remaining > 0";
        }
        $sql .= " ORDER BY sl.id DESC LIMIT 200";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getMovements(int $businessId, ?int $variantId = null, int $limit = 100): array
    {
        $pdo = Database::connection();
        $sql = "
            SELECT sm.*, w.code AS warehouse_code, w.name AS warehouse_name,
                   pv.sku, pv.variant_name, p.name AS product_name,
                   iu.code AS input_unit_code, bu.code AS base_unit_code,
                   usr.full_name AS created_by_name
            FROM stock_movements sm
            INNER JOIN warehouses w ON w.id = sm.warehouse_id
            INNER JOIN product_variants pv ON pv.id = sm.variant_id
            INNER JOIN products p ON p.id = pv.product_id
            INNER JOIN units iu ON iu.id = sm.input_unit_id
            INNER JOIN units bu ON bu.id = p.base_unit_id
            LEFT JOIN users usr ON usr.id = sm.created_by
            WHERE sm.business_id = :bid
        ";
        $params = ['bid' => $businessId];
        if ($variantId !== null) {
            $sql .= " AND sm.variant_id = :vid";
            $params['vid'] = $variantId;
        }
        $sql .= " ORDER BY sm.id DESC LIMIT " . max(1, min(300, $limit));
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getLowStockAlerts(int $businessId): array
    {
        $items = $this->getStockOverview($businessId);
        return array_values(array_filter($items, static function (array $row): bool {
            return (float) $row['reorder_level'] > 0 && (float) $row['total_qty'] <= (float) $row['reorder_level'];
        }));
    }

    private function getVariantProductMeta(PDO $pdo, int $businessId, int $variantId): array
    {
        $stmt = $pdo->prepare("
            SELECT pv.id AS variant_id, pv.sku, pv.landed_cost, pv.standard_length AS variant_std_len,
                   p.id AS product_id, p.name AS product_name, p.base_unit_id, p.is_cuttable_pipe,
                   p.standard_length AS product_std_len, u.code AS base_unit_code
            FROM product_variants pv
            INNER JOIN products p ON p.id = pv.product_id
            INNER JOIN units u ON u.id = p.base_unit_id
            WHERE pv.id = :vid AND pv.business_id = :bid
            LIMIT 1
        ");
        $stmt->execute(['vid' => $variantId, 'bid' => $businessId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new ValidationException(['variant_id' => 'Product variant not found.']);
        }
        $row['effective_std_length'] = $row['variant_std_len'] ?: $row['product_std_len'];
        return $row;
    }

    private function lockOrCreateBalance(PDO $pdo, int $businessId, int $warehouseId, int $variantId): array
    {
        $stmt = $pdo->prepare("
            SELECT * FROM stock_balances
            WHERE warehouse_id = :wid AND variant_id = :vid
            FOR UPDATE
        ");
        $stmt->execute(['wid' => $warehouseId, 'vid' => $variantId]);
        $row = $stmt->fetch();
        if ($row) {
            return $row;
        }

        $ins = $pdo->prepare("
            INSERT INTO stock_balances (business_id, warehouse_id, variant_id, quantity, reserved_qty, avg_cost)
            VALUES (:bid, :wid, :vid, 0.0000, 0.0000, 0.00)
        ");
        $ins->execute(['bid' => $businessId, 'wid' => $warehouseId, 'vid' => $variantId]);

        $stmt->execute(['wid' => $warehouseId, 'vid' => $variantId]);
        return $stmt->fetch();
    }

    private function createLotsOnReceive(
        PDO $pdo,
        int $businessId,
        int $warehouseId,
        ?int $locationId,
        array $meta,
        string $baseQty,
        string $unitCost
    ): ?int {
        if ((int) $meta['is_cuttable_pipe'] !== 1) {
            return null;
        }

        $stdLen = $meta['effective_std_length'] ? number_format((float) $meta['effective_std_length'], 4, '.', '') : '0.0000';
        $lastLotId = null;

        if (bccomp($stdLen, '0.0000', 4) > 0 && bccomp($baseQty, $stdLen, 4) >= 0) {
            $wholePieces = (int) bcdiv($baseQty, $stdLen, 0);
            $wholeTotal = bcmul((string) $wholePieces, $stdLen, 4);
            $remnant = bcsub($baseQty, $wholeTotal, 4);

            if ($wholePieces > 0) {
                $lastLotId = $this->insertLot($pdo, [
                    'business_id' => $businessId,
                    'warehouse_id' => $warehouseId,
                    'location_id' => $locationId,
                    'variant_id' => (int) $meta['variant_id'],
                    'lot_type' => 'full_pipe',
                    'standard_length' => $stdLen,
                    'piece_length' => $stdLen,
                    'pieces' => $wholePieces,
                    'total_length' => $wholeTotal,
                    'unit_cost' => $unitCost,
                ]);
            }

            if (bccomp($remnant, '0.0000', 4) > 0) {
                $lastLotId = $this->insertLot($pdo, [
                    'business_id' => $businessId,
                    'warehouse_id' => $warehouseId,
                    'location_id' => $locationId,
                    'variant_id' => (int) $meta['variant_id'],
                    'lot_type' => 'cut_remnant',
                    'standard_length' => $stdLen,
                    'piece_length' => $remnant,
                    'pieces' => 1,
                    'total_length' => $remnant,
                    'unit_cost' => $unitCost,
                ]);
            }
        } else {
            $lastLotId = $this->insertLot($pdo, [
                'business_id' => $businessId,
                'warehouse_id' => $warehouseId,
                'location_id' => $locationId,
                'variant_id' => (int) $meta['variant_id'],
                'lot_type' => 'cut_remnant',
                'standard_length' => $stdLen !== '0.0000' ? $stdLen : null,
                'piece_length' => $baseQty,
                'pieces' => 1,
                'total_length' => $baseQty,
                'unit_cost' => $unitCost,
            ]);
        }

        return $lastLotId;
    }

    private function allocateFromPipeLots(PDO $pdo, int $businessId, int $warehouseId, array $meta, string $neededQty): ?int
    {
        $stmt = $pdo->prepare("
            SELECT * FROM stock_lots
            WHERE warehouse_id = :wid AND variant_id = :vid AND status = 'available' AND total_length_remaining > 0
            ORDER BY (lot_type = 'cut_remnant') DESC, piece_length ASC, id ASC
            FOR UPDATE
        ");
        $stmt->execute(['wid' => $warehouseId, 'vid' => $meta['variant_id']]);
        $lots = $stmt->fetchAll();

        $remaining = $neededQty;
        $primaryLotId = null;

        // Pass 1: Use best-fit cut remnants >= min(remaining, standard_length)
        foreach ($lots as &$lot) {
            if (bccomp($remaining, '0.0000', 4) <= 0) {
                break;
            }
            if ($lot['lot_type'] !== 'cut_remnant' || (int) $lot['pieces_remaining'] <= 0) {
                continue;
            }
            $pieceLen = number_format((float) $lot['piece_length'], 4, '.', '');
            if (bccomp($pieceLen, $remaining, 4) >= 0) {
                $take = $remaining;
                $leftover = bcsub($pieceLen, $take, 4);
                $this->consumeOnePieceFromLot($pdo, $lot, $leftover);
                $primaryLotId ??= (int) $lot['id'];
                $remaining = '0.0000';
                break;
            }
        }
        unset($lot);

        // Pass 2: Deduct full pipe pieces (and cut last partial piece into a remnant)
        foreach ($lots as &$lot) {
            if (bccomp($remaining, '0.0000', 4) <= 0) {
                break;
            }
            if ($lot['lot_type'] !== 'full_pipe' || (int) $lot['pieces_remaining'] <= 0) {
                continue;
            }

            $pieceLen = number_format((float) $lot['piece_length'], 4, '.', '');
            $availPieces = (int) $lot['pieces_remaining'];

            if (bccomp($remaining, $pieceLen, 4) >= 0) {
                $wholeNeeded = (int) bcdiv($remaining, $pieceLen, 0);
                $takePieces = min($availPieces, $wholeNeeded);
                if ($takePieces > 0) {
                    $takenLen = bcmul((string) $takePieces, $pieceLen, 4);
                    $newPieces = $availPieces - $takePieces;
                    $newTotal = bcmul((string) $newPieces, $pieceLen, 4);
                    $pdo->prepare("
                        UPDATE stock_lots
                        SET pieces_remaining = :pr, total_length_remaining = :tlr,
                            status = :st
                        WHERE id = :id
                    ")->execute([
                        'id' => $lot['id'],
                        'pr' => $newPieces,
                        'tlr' => $newTotal,
                        'st' => $newPieces > 0 ? 'available' : 'depleted',
                    ]);
                    $lot['pieces_remaining'] = $newPieces;
                    $lot['total_length_remaining'] = $newTotal;
                    $remaining = bcsub($remaining, $takenLen, 4);
                    $primaryLotId ??= (int) $lot['id'];
                }
            }

            // Cut partial length from 1 full pipe if still needed and pieces remain
            if (bccomp($remaining, '0.0000', 4) > 0 && bccomp($remaining, $pieceLen, 4) < 0 && (int) $lot['pieces_remaining'] > 0) {
                $leftover = bcsub($pieceLen, $remaining, 4);
                $this->consumeOnePieceFromLot($pdo, $lot, $leftover, true, $businessId);
                $primaryLotId ??= (int) $lot['id'];
                $remaining = '0.0000';
            }
        }
        unset($lot);

        // Pass 3: Consume smaller remnants sequentially if still remaining
        foreach ($lots as &$lot) {
            if (bccomp($remaining, '0.0000', 4) <= 0) {
                break;
            }
            if ((int) $lot['pieces_remaining'] <= 0) {
                continue;
            }
            $pieceLen = number_format((float) $lot['piece_length'], 4, '.', '');
            if (bccomp($remaining, $pieceLen, 4) >= 0) {
                $this->consumeOnePieceFromLot($pdo, $lot, '0.0000');
                $remaining = bcsub($remaining, $pieceLen, 4);
                $primaryLotId ??= (int) $lot['id'];
            } else {
                $leftover = bcsub($pieceLen, $remaining, 4);
                $this->consumeOnePieceFromLot($pdo, $lot, $leftover, true, $businessId);
                $primaryLotId ??= (int) $lot['id'];
                $remaining = '0.0000';
            }
        }
        unset($lot);

        return $primaryLotId;
    }

    private function consumeOnePieceFromLot(PDO $pdo, array &$lot, string $leftover, bool $spawnChildOnFull = false, int $businessId = 1): void
    {
        $newPieces = max(0, (int) $lot['pieces_remaining'] - 1);
        $pieceLen = number_format((float) $lot['piece_length'], 4, '.', '');

        if ($lot['lot_type'] === 'cut_remnant' && !$spawnChildOnFull) {
            // Update the remnant lot length directly
            if (bccomp($leftover, '0.0000', 4) > 0) {
                $pdo->prepare("
                    UPDATE stock_lots
                    SET piece_length = :pl, total_length_remaining = :tlr, pieces_remaining = 1, status = 'available'
                    WHERE id = :id
                ")->execute(['id' => $lot['id'], 'pl' => $leftover, 'tlr' => $leftover]);
            } else {
                $pdo->prepare("
                    UPDATE stock_lots SET pieces_remaining = 0, total_length_remaining = 0.0000, status = 'depleted' WHERE id = :id
                ")->execute(['id' => $lot['id']]);
            }
            $lot['pieces_remaining'] = bccomp($leftover, '0.0000', 4) > 0 ? 1 : 0;
            return;
        }

        $newTotal = bcmul((string) $newPieces, $pieceLen, 4);
        $pdo->prepare("
            UPDATE stock_lots
            SET pieces_remaining = :pr, total_length_remaining = :tlr, status = :st
            WHERE id = :id
        ")->execute([
            'id' => $lot['id'],
            'pr' => $newPieces,
            'tlr' => $newTotal,
            'st' => $newPieces > 0 ? 'available' : 'depleted',
        ]);
        $lot['pieces_remaining'] = $newPieces;
        $lot['total_length_remaining'] = $newTotal;

        if (bccomp($leftover, '0.0000', 4) > 0) {
            $this->insertLot($pdo, [
                'business_id' => $businessId,
                'warehouse_id' => (int) $lot['warehouse_id'],
                'location_id' => $lot['location_id'] ? (int) $lot['location_id'] : null,
                'variant_id' => (int) $lot['variant_id'],
                'parent_lot_id' => (int) $lot['id'],
                'lot_type' => 'cut_remnant',
                'standard_length' => $lot['standard_length'],
                'piece_length' => $leftover,
                'pieces' => 1,
                'total_length' => $leftover,
                'unit_cost' => $lot['unit_cost'],
            ]);
        }
    }

    private function insertLot(PDO $pdo, array $d): int
    {
        $lotCode = 'LOT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $pdo->prepare("
            INSERT INTO stock_lots (
                business_id, warehouse_id, location_id, variant_id, parent_lot_id,
                lot_code, lot_type, standard_length, piece_length, pieces_initial,
                pieces_remaining, total_length_remaining, unit_cost, status
            ) VALUES (
                :business_id, :warehouse_id, :location_id, :variant_id, :parent_lot_id,
                :lot_code, :lot_type, :standard_length, :piece_length, :pieces_initial,
                :pieces_remaining, :total_length_remaining, :unit_cost, 'available'
            )
        ");
        $stmt->execute([
            'business_id' => $d['business_id'],
            'warehouse_id' => $d['warehouse_id'],
            'location_id' => $d['location_id'] ?? null,
            'variant_id' => $d['variant_id'],
            'parent_lot_id' => $d['parent_lot_id'] ?? null,
            'lot_code' => $lotCode,
            'lot_type' => $d['lot_type'],
            'standard_length' => $d['standard_length'],
            'piece_length' => $d['piece_length'],
            'pieces_initial' => $d['pieces'],
            'pieces_remaining' => $d['pieces'],
            'total_length_remaining' => $d['total_length'],
            'unit_cost' => $d['unit_cost'],
        ]);
        return (int) $pdo->lastInsertId();
    }
}
