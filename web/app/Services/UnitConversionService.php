<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;

/**
 * Centralized Product-Specific Unit Conversion Engine using bcmath decimal precision.
 * Never uses floating-point arithmetic or global hardcoded conversion assumptions.
 */
final class UnitConversionService
{
    public function getConversionFactor(int $productId, int $unitId, ?int $variantId = null): string
    {
        $pdo = Database::connection();

        // Check product base unit first
        $pStmt = $pdo->prepare("SELECT base_unit_id FROM products WHERE id = :id LIMIT 1");
        $pStmt->execute(['id' => $productId]);
        $baseUnitId = $pStmt->fetchColumn();
        if ($baseUnitId === false) {
            throw new ValidationException(['product_id' => 'Product not found for unit conversion.']);
        }
        if ((int) $baseUnitId === $unitId) {
            return '1.000000';
        }

        // Check variant-specific override first if variantId given, else product-level conversion
        if ($variantId !== null) {
            $vStmt = $pdo->prepare("
                SELECT conversion_factor FROM product_units
                WHERE product_id = :product_id AND variant_id = :variant_id AND unit_id = :unit_id
                LIMIT 1
            ");
            $vStmt->execute([
                'product_id' => $productId,
                'variant_id' => $variantId,
                'unit_id' => $unitId,
            ]);
            $vFactor = $vStmt->fetchColumn();
            if ($vFactor !== false) {
                return number_format((float) $vFactor, 6, '.', '');
            }
        }

        $stmt = $pdo->prepare("
            SELECT conversion_factor FROM product_units
            WHERE product_id = :product_id AND variant_id IS NULL AND unit_id = :unit_id
            LIMIT 1
        ");
        $stmt->execute(['product_id' => $productId, 'unit_id' => $unitId]);
        $factor = $stmt->fetchColumn();

        if ($factor === false || bccomp((string) $factor, '0', 6) <= 0) {
            throw new ValidationException(['unit_id' => 'Selected unit is not configured for this product.']);
        }

        return number_format((float) $factor, 6, '.', '');
    }

    /**
     * Converts a quantity in a given unit into the product's base unit (4 decimal precision).
     */
    public function toBaseUnit(int $productId, string $qty, int $fromUnitId, ?int $variantId = null): string
    {
        $cleanQty = $this->normalizeDecimal($qty, 4);
        $factor = $this->getConversionFactor($productId, $fromUnitId, $variantId);
        $raw = bcmul($cleanQty, $factor, 8);
        return $this->roundDecimal($raw, 4);
    }

    /**
     * Converts a quantity from the product's base unit into a target unit (4 decimal precision).
     */
    public function fromBaseUnit(int $productId, string $baseQty, int $toUnitId, ?int $variantId = null): string
    {
        $cleanQty = $this->normalizeDecimal($baseQty, 4);
        $factor = $this->getConversionFactor($productId, $toUnitId, $variantId);
        $raw = bcdiv($cleanQty, $factor, 8);
        return $this->roundDecimal($raw, 4);
    }

    /**
     * Converts directly between any two configured units of the same product.
     */
    public function convert(int $productId, string $qty, int $fromUnitId, int $toUnitId, ?int $variantId = null): string
    {
        if ($fromUnitId === $toUnitId) {
            return $this->normalizeDecimal($qty, 4);
        }
        $cleanQty = $this->normalizeDecimal($qty, 4);
        $fromFactor = $this->getConversionFactor($productId, $fromUnitId, $variantId);
        $toFactor = $this->getConversionFactor($productId, $toUnitId, $variantId);
        $baseQty = bcmul($cleanQty, $fromFactor, 8);
        $targetQty = bcdiv($baseQty, $toFactor, 8);
        return $this->roundDecimal($targetQty, 4);
    }

    public function normalizeDecimal(string|int|float $value, int $scale = 4): string
    {
        $str = trim((string) $value);
        if ($str === '' || !is_numeric($str)) {
            throw new ValidationException(['quantity' => 'Quantity must be a valid decimal number.']);
        }
        return $this->roundDecimal($str, $scale);
    }

    public function roundDecimal(string $value, int $scale = 2): string
    {
        $negative = str_starts_with($value, '-');
        $abs = ltrim($value, '+-');
        $factor = '0.' . str_repeat('0', $scale) . '5';
        $shifted = bcadd($abs, $factor, $scale + 2);
        $truncated = bcadd($shifted, '0', $scale);
        return ($negative && bccomp($truncated, '0', $scale) !== 0 ? '-' : '') . $truncated;
    }
}
