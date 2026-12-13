<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class ProductVariant extends Model
{
    protected string $table = 'product_variants';

    public function skuExists(int $businessId, string $sku, ?int $ignoreVariantId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM product_variants WHERE business_id = :business_id AND sku = :sku";
        $params = ['business_id' => $businessId, 'sku' => trim($sku)];
        if ($ignoreVariantId !== null) {
            $sql .= " AND id != :ignore_id";
            $params['ignore_id'] = $ignoreVariantId;
        }
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function barcodeExists(int $businessId, string $barcode, ?int $ignoreVariantId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM product_barcodes WHERE business_id = :business_id AND barcode = :barcode";
        $params = ['business_id' => $businessId, 'barcode' => trim($barcode)];
        if ($ignoreVariantId !== null) {
            $sql .= " AND variant_id != :ignore_id";
            $params['ignore_id'] = $ignoreVariantId;
        }
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }
}
