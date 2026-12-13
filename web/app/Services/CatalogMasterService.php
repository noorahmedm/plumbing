<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;
use App\Models\Brand;
use App\Models\Category;
use App\Models\PriceList;
use App\Models\TaxRate;
use App\Models\Unit;

final class CatalogMasterService
{
    private Category $categories;
    private Brand $brands;
    private Unit $units;
    private TaxRate $taxRates;
    private PriceList $priceLists;

    public function __construct()
    {
        $this->categories = new Category();
        $this->brands = new Brand();
        $this->units = new Unit();
        $this->taxRates = new TaxRate();
        $this->priceLists = new PriceList();
    }

    public function getAllMasters(int $businessId): array
    {
        return [
            'categories' => $this->categories->listByBusiness($businessId),
            'brands' => $this->brands->listByBusiness($businessId),
            'units' => $this->units->listByBusiness($businessId),
            'tax_rates' => $this->taxRates->listByBusiness($businessId),
            'price_lists' => $this->priceLists->listByBusiness($businessId),
        ];
    }

    public function createCategory(int $businessId, array $data): int
    {
        $slug = $this->uniqueSlug('categories', $businessId, $data['name']);
        $id = $this->categories->create([
            'business_id' => $businessId,
            'parent_id' => !empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            'name' => $data['name'],
            'slug' => $slug,
            'code' => $data['code'] ?? null,
            'description' => $data['description'] ?? null,
        ]);
        AuditService::log('catalog', 'category_created', "Created category {$data['name']}", 'category', $id);
        return $id;
    }

    public function createBrand(int $businessId, array $data): int
    {
        $slug = $this->uniqueSlug('brands', $businessId, $data['name']);
        $id = $this->brands->create([
            'business_id' => $businessId,
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
        ]);
        AuditService::log('catalog', 'brand_created', "Created brand {$data['name']}", 'brand', $id);
        return $id;
    }

    public function createUnit(int $businessId, array $data): int
    {
        $code = strtoupper(trim($data['code']));
        if ($this->units->findByCode($businessId, $code) !== null) {
            throw new ValidationException(['code' => "Unit code '{$code}' already exists."]);
        }
        $id = $this->units->create([
            'business_id' => $businessId,
            'code' => $code,
            'name' => $data['name'],
            'allow_decimal' => !empty($data['allow_decimal']),
        ]);
        AuditService::log('catalog', 'unit_created', "Created unit {$code} ({$data['name']})", 'unit', $id);
        return $id;
    }

    public function createTaxRate(int $businessId, array $data): int
    {
        $id = $this->taxRates->create([
            'business_id' => $businessId,
            'name' => $data['name'],
            'rate_percent' => $data['rate_percent'],
            'effective_from' => $data['effective_from'],
        ]);
        AuditService::log('catalog', 'tax_rate_created', "Created GST rate {$data['name']}", 'tax_rate', $id);
        return $id;
    }

    private function uniqueSlug(string $table, int $businessId, string $name): string
    {
        $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        $base = $base !== '' ? $base : 'item';
        $slug = $base;
        $i = 1;
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE business_id = :bid AND slug = :slug");
        while (true) {
            $stmt->execute(['bid' => $businessId, 'slug' => $slug]);
            if ((int) $stmt->fetchColumn() === 0) {
                return $slug;
            }
            $slug = $base . '-' . (++$i);
        }
    }
}
