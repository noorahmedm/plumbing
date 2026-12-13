<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;
use App\Models\Product;
use App\Models\ProductVariant;
use PDO;

final class ProductService
{
    private Product $products;
    private ProductVariant $variants;

    public function __construct()
    {
        $this->products = new Product();
        $this->variants = new ProductVariant();
    }

    public function createProduct(int $businessId, array $payload, ?array $imageFile = null): int
    {
        $variants = $payload['variants'] ?? [];
        if (empty($variants) || !is_array($variants)) {
            throw new ValidationException(['variants' => 'At least one product variant (SKU & pricing) is required.']);
        }

        return Database::transaction(function (PDO $pdo) use ($businessId, $payload, $variants, $imageFile): int {
            $slug = $this->uniqueProductSlug($pdo, $businessId, $payload['name']);
            $baseUnitId = (int) $payload['base_unit_id'];

            $stmt = $pdo->prepare("
                INSERT INTO products (
                    business_id, category_id, brand_id, base_unit_id, tax_rate_id,
                    name, slug, hsn_code, model, material, grade, pressure_rating,
                    standard_length, is_cuttable_pipe, tax_inclusive, track_inventory,
                    description, is_active, created_by
                ) VALUES (
                    :business_id, :category_id, :brand_id, :base_unit_id, :tax_rate_id,
                    :name, :slug, :hsn_code, :model, :material, :grade, :pressure_rating,
                    :standard_length, :is_cuttable_pipe, :tax_inclusive, :track_inventory,
                    :description, :is_active, :created_by
                )
            ");
            $stmt->execute([
                'business_id' => $businessId,
                'category_id' => (int) $payload['category_id'],
                'brand_id' => !empty($payload['brand_id']) ? (int) $payload['brand_id'] : null,
                'base_unit_id' => $baseUnitId,
                'tax_rate_id' => (int) $payload['tax_rate_id'],
                'name' => trim($payload['name']),
                'slug' => $slug,
                'hsn_code' => ($payload['hsn_code'] ?? '') !== '' ? (string) $payload['hsn_code'] : null,
                'model' => ($payload['model'] ?? '') !== '' ? (string) $payload['model'] : null,
                'material' => ($payload['material'] ?? '') !== '' ? (string) $payload['material'] : null,
                'grade' => ($payload['grade'] ?? '') !== '' ? (string) $payload['grade'] : null,
                'pressure_rating' => ($payload['pressure_rating'] ?? '') !== '' ? (string) $payload['pressure_rating'] : null,
                'standard_length' => $this->nullableDecimal($payload['standard_length'] ?? null, 4),
                'is_cuttable_pipe' => !empty($payload['is_cuttable_pipe']) ? 1 : 0,
                'tax_inclusive' => !empty($payload['tax_inclusive']) ? 1 : 0,
                'track_inventory' => !isset($payload['track_inventory']) || !empty($payload['track_inventory']) ? 1 : 0,
                'description' => ($payload['description'] ?? '') !== '' ? (string) $payload['description'] : null,
                'is_active' => !isset($payload['is_active']) || !empty($payload['is_active']) ? 1 : 0,
                'created_by' => Auth::id(),
            ]);

            $productId = (int) $pdo->lastInsertId();

            // Always ensure base unit conversion = 1.000000
            $this->syncProductUnits($pdo, $productId, $baseUnitId, $payload['unit_conversions'] ?? []);
            $this->saveVariants($pdo, $businessId, $productId, $variants);

            if ($imageFile !== null) {
                $path = $this->storeProductImage($imageFile);
                $iStmt = $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_primary) VALUES (:pid, :path, 1)");
                $iStmt->execute(['pid' => $productId, 'path' => $path]);
            }

            AuditService::log(
                'catalog',
                'product_created',
                "Created product {$payload['name']}",
                'product',
                $productId,
                null,
                ['variants_count' => count($variants)]
            );

            return $productId;
        });
    }

    public function updateProduct(int $businessId, int $productId, array $payload, ?array $imageFile = null): void
    {
        $existing = $this->products->findFull($businessId, $productId);
        if ($existing === null) {
            throw new ValidationException(['product' => 'Product not found.']);
        }

        $variants = $payload['variants'] ?? [];
        if (empty($variants) || !is_array($variants)) {
            throw new ValidationException(['variants' => 'At least one variant is required.']);
        }

        Database::transaction(function (PDO $pdo) use ($businessId, $productId, $payload, $variants, $imageFile, $existing): void {
            $baseUnitId = (int) $payload['base_unit_id'];

            $stmt = $pdo->prepare("
                UPDATE products
                SET category_id = :category_id,
                    brand_id = :brand_id,
                    base_unit_id = :base_unit_id,
                    tax_rate_id = :tax_rate_id,
                    name = :name,
                    hsn_code = :hsn_code,
                    model = :model,
                    material = :material,
                    grade = :grade,
                    pressure_rating = :pressure_rating,
                    standard_length = :standard_length,
                    is_cuttable_pipe = :is_cuttable_pipe,
                    tax_inclusive = :tax_inclusive,
                    track_inventory = :track_inventory,
                    description = :description,
                    is_active = :is_active
                WHERE id = :id AND business_id = :business_id
            ");
            $stmt->execute([
                'id' => $productId,
                'business_id' => $businessId,
                'category_id' => (int) $payload['category_id'],
                'brand_id' => !empty($payload['brand_id']) ? (int) $payload['brand_id'] : null,
                'base_unit_id' => $baseUnitId,
                'tax_rate_id' => (int) $payload['tax_rate_id'],
                'name' => trim($payload['name']),
                'hsn_code' => ($payload['hsn_code'] ?? '') !== '' ? (string) $payload['hsn_code'] : null,
                'model' => ($payload['model'] ?? '') !== '' ? (string) $payload['model'] : null,
                'material' => ($payload['material'] ?? '') !== '' ? (string) $payload['material'] : null,
                'grade' => ($payload['grade'] ?? '') !== '' ? (string) $payload['grade'] : null,
                'pressure_rating' => ($payload['pressure_rating'] ?? '') !== '' ? (string) $payload['pressure_rating'] : null,
                'standard_length' => $this->nullableDecimal($payload['standard_length'] ?? null, 4),
                'is_cuttable_pipe' => !empty($payload['is_cuttable_pipe']) ? 1 : 0,
                'tax_inclusive' => !empty($payload['tax_inclusive']) ? 1 : 0,
                'track_inventory' => !empty($payload['track_inventory']) ? 1 : 0,
                'description' => ($payload['description'] ?? '') !== '' ? (string) $payload['description'] : null,
                'is_active' => !empty($payload['is_active']) ? 1 : 0,
            ]);

            $this->syncProductUnits($pdo, $productId, $baseUnitId, $payload['unit_conversions'] ?? []);
            $this->saveVariants($pdo, $businessId, $productId, $variants);

            if ($imageFile !== null) {
                $path = $this->storeProductImage($imageFile);
                $pdo->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = :pid")->execute(['pid' => $productId]);
                $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_primary) VALUES (:pid, :path, 1)")
                    ->execute(['pid' => $productId, 'path' => $path]);
            }

            AuditService::log(
                'catalog',
                'product_updated',
                "Updated product {$payload['name']}",
                'product',
                $productId,
                ['name' => $existing['name']],
                ['name' => $payload['name']]
            );
        });
    }

    private function syncProductUnits(PDO $pdo, int $productId, int $baseUnitId, array $conversions): void
    {
        $pdo->prepare("DELETE FROM product_units WHERE product_id = :pid AND variant_id IS NULL")
            ->execute(['pid' => $productId]);

        $ins = $pdo->prepare("
            INSERT INTO product_units (product_id, variant_id, unit_id, conversion_factor, is_purchase_unit, is_sales_unit)
            VALUES (:product_id, NULL, :unit_id, :conversion_factor, :is_purchase_unit, :is_sales_unit)
            ON DUPLICATE KEY UPDATE
                conversion_factor = VALUES(conversion_factor),
                is_purchase_unit = VALUES(is_purchase_unit),
                is_sales_unit = VALUES(is_sales_unit)
        ");

        $ins->execute([
            'product_id' => $productId,
            'unit_id' => $baseUnitId,
            'conversion_factor' => '1.000000',
            'is_purchase_unit' => 1,
            'is_sales_unit' => 1,
        ]);

        foreach ($conversions as $row) {
            $unitId = (int) ($row['unit_id'] ?? 0);
            $factor = (float) ($row['conversion_factor'] ?? 0);
            if ($unitId <= 0 || $unitId === $baseUnitId || $factor <= 0) {
                continue;
            }
            $ins->execute([
                'product_id' => $productId,
                'unit_id' => $unitId,
                'conversion_factor' => number_format($factor, 6, '.', ''),
                'is_purchase_unit' => !empty($row['is_purchase_unit']) ? 1 : 0,
                'is_sales_unit' => !isset($row['is_sales_unit']) || !empty($row['is_sales_unit']) ? 1 : 0,
            ]);
        }
    }

    private function saveVariants(PDO $pdo, int $businessId, int $productId, array $variants): void
    {
        $insVar = $pdo->prepare("
            INSERT INTO product_variants (
                business_id, product_id, sku, variant_name, size, diameter, color, standard_length,
                purchase_price, landed_cost, mrp, retail_price, wholesale_price, min_selling_price,
                reorder_level, is_default, is_active
            ) VALUES (
                :business_id, :product_id, :sku, :variant_name, :size, :diameter, :color, :standard_length,
                :purchase_price, :landed_cost, :mrp, :retail_price, :wholesale_price, :min_selling_price,
                :reorder_level, :is_default, 1
            )
        ");

        $updVar = $pdo->prepare("
            UPDATE product_variants
            SET sku = :sku, variant_name = :variant_name, size = :size, diameter = :diameter, color = :color,
                standard_length = :standard_length, purchase_price = :purchase_price, landed_cost = :landed_cost,
                mrp = :mrp, retail_price = :retail_price, wholesale_price = :wholesale_price,
                min_selling_price = :min_selling_price, reorder_level = :reorder_level, is_default = :is_default
            WHERE id = :id AND product_id = :product_id
        ");

        foreach ($variants as $idx => $v) {
            $variantId = !empty($v['id']) ? (int) $v['id'] : null;
            $sku = strtoupper(trim((string) ($v['sku'] ?? '')));
            $variantName = trim((string) ($v['variant_name'] ?? 'Standard'));
            if ($sku === '') {
                throw new ValidationException(['sku' => 'Every product variant must have a unique SKU.']);
            }
            if ($this->variants->skuExists($businessId, $sku, $variantId)) {
                throw new ValidationException(['sku' => "SKU '{$sku}' is already used by another item."]);
            }

            $purchase = $this->decimal2($v['purchase_price'] ?? 0);
            $landed = $this->decimal2(($v['landed_cost'] ?? '') !== '' ? $v['landed_cost'] : $purchase);
            $mrp = $this->decimal2($v['mrp'] ?? 0);
            $retail = $this->decimal2($v['retail_price'] ?? 0);
            $wholesale = $this->decimal2(($v['wholesale_price'] ?? '') !== '' ? $v['wholesale_price'] : $retail);
            $minSell = $this->decimal2(($v['min_selling_price'] ?? '') !== '' ? $v['min_selling_price'] : $wholesale);

            $common = [
                'sku' => $sku,
                'variant_name' => $variantName,
                'size' => ($v['size'] ?? '') !== '' ? trim((string) $v['size']) : null,
                'diameter' => ($v['diameter'] ?? '') !== '' ? trim((string) $v['diameter']) : null,
                'color' => ($v['color'] ?? '') !== '' ? trim((string) $v['color']) : null,
                'standard_length' => $this->nullableDecimal($v['standard_length'] ?? null, 4),
                'purchase_price' => $purchase,
                'landed_cost' => $landed,
                'mrp' => $mrp,
                'retail_price' => $retail,
                'wholesale_price' => $wholesale,
                'min_selling_price' => $minSell,
                'reorder_level' => number_format((float) ($v['reorder_level'] ?? 0), 4, '.', ''),
                'is_default' => $idx === 0 ? 1 : 0,
            ];

            if ($variantId !== null) {
                $updVar->execute($common + ['id' => $variantId, 'product_id' => $productId]);
            } else {
                $insVar->execute($common + ['business_id' => $businessId, 'product_id' => $productId]);
                $variantId = (int) $pdo->lastInsertId();
            }

            // Primary barcode handling
            $barcode = trim((string) ($v['barcode'] ?? ''));
            if ($barcode !== '') {
                if ($this->variants->barcodeExists($businessId, $barcode, $variantId)) {
                    throw new ValidationException(['barcode' => "Barcode '{$barcode}' is already assigned to another item."]);
                }
                $pdo->prepare("DELETE FROM product_barcodes WHERE variant_id = :vid AND is_primary = 1")
                    ->execute(['vid' => $variantId]);
                $pdo->prepare("
                    INSERT INTO product_barcodes (business_id, variant_id, barcode, is_primary)
                    VALUES (:bid, :vid, :barcode, 1)
                ")->execute(['bid' => $businessId, 'vid' => $variantId, 'barcode' => $barcode]);
            }
        }
    }

    private function uniqueProductSlug(PDO $pdo, int $businessId, string $name): string
    {
        $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        $base = $base !== '' ? $base : 'product';
        $slug = $base;
        $i = 1;
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE business_id = :bid AND slug = :slug");
        while (true) {
            $stmt->execute(['bid' => $businessId, 'slug' => $slug]);
            if ((int) $stmt->fetchColumn() === 0) {
                return $slug;
            }
            $slug = $base . '-' . (++$i);
        }
    }

    private function decimal2(mixed $value): string
    {
        return number_format(max(0, (float) $value), 2, '.', '');
    }

    private function nullableDecimal(mixed $value, int $scale): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        return number_format((float) $value, $scale, '.', '');
    }

    private function storeProductImage(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new ValidationException(['image' => 'Product image upload failed.']);
        }
        if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
            throw new ValidationException(['image' => 'Product image must be 3 MB or smaller.']);
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            throw new ValidationException(['image' => 'Product image must be PNG, JPG, or WEBP.']);
        }
        $dir = dirname(__DIR__, 2) . '/public/assets/uploads/products';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = 'prod_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new ValidationException(['image' => 'Unable to store product image.']);
        }
        return 'assets/uploads/products/' . $name;
    }
}
