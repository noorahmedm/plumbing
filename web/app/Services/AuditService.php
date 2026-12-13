<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Request;
use App\Models\AuditLog;

final class AuditService
{
    public static function log(
        string $module,
        string $action,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
        ?int $businessId = null
    ): void {
        $req = new Request();
        $model = new AuditLog();
        $model->create([
            'business_id' => $businessId ?? Auth::businessId(),
            'user_id' => $userId ?? Auth::id(),
            'module' => $module,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $req->ip(),
            'user_agent' => $req->userAgent(),
        ]);
    }
}
