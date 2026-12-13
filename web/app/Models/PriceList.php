<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class PriceList extends Model
{
    protected string $table = 'price_lists';

    public function listByBusiness(int $businessId): array
    {
        $stmt = $this->db()->prepare("
            SELECT * FROM price_lists
            WHERE business_id = :business_id AND is_active = 1
            ORDER BY is_default DESC, id ASC
        ");
        $stmt->execute(['business_id' => $businessId]);
        return $stmt->fetchAll();
    }
}
