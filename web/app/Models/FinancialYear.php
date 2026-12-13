<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class FinancialYear extends Model
{
    protected string $table = 'financial_years';

    public function getCurrent(int $businessId): ?array
    {
        $stmt = $this->db()->prepare("
            SELECT * FROM financial_years
            WHERE business_id = :business_id AND is_current = 1
            LIMIT 1
        ");
        $stmt->execute(['business_id' => $businessId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listByBusiness(int $businessId): array
    {
        $stmt = $this->db()->prepare("
            SELECT * FROM financial_years
            WHERE business_id = :business_id
            ORDER BY start_date DESC
        ");
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }
}
