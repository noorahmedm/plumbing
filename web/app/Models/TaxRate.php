<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class TaxRate extends Model
{
    protected string $table = 'tax_rates';

    public function listByBusiness(int $businessId, bool $activeOnly = false): array
    {
        $sql = "SELECT * FROM tax_rates WHERE business_id = :business_id";
        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " ORDER BY rate_percent ASC, effective_from DESC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $rate = number_format((float) $data['rate_percent'], 2, '.', '');
        $half = bcdiv($rate, '2', 2);

        $stmt = $this->db()->prepare("
            INSERT INTO tax_rates (business_id, name, rate_percent, cgst_percent, sgst_percent, igst_percent, effective_from, is_active)
            VALUES (:business_id, :name, :rate_percent, :cgst_percent, :sgst_percent, :igst_percent, :effective_from, 1)
        ");
        $stmt->execute([
            'business_id' => $data['business_id'],
            'name' => $data['name'],
            'rate_percent' => $rate,
            'cgst_percent' => $half,
            'sgst_percent' => $half,
            'igst_percent' => $rate,
            'effective_from' => $data['effective_from'],
        ]);
        return (int) $this->db()->lastInsertId();
    }
}
