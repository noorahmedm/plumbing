<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;
use PDO;
use Throwable;

/**
 * Authoritative Offline Sync & Conflict Resolution Engine.
 * Enforces idempotency per client_uuid and never silently overwrites server stock.
 */
final class SyncService
{
    public function processBatch(int $businessId, ?int $deviceId, array $operations): array
    {
        $pdo = Database::connection();
        $results = [];

        foreach ($operations as $op) {
            $clientUuid = trim((string) ($op['client_uuid'] ?? ''));
            $opType = ($op['operation_type'] ?? '') === 'receipt' ? 'receipt' : 'sale';
            $payload = is_array($op['payload'] ?? null) ? $op['payload'] : [];

            if ($clientUuid === '') {
                continue;
            }

            // 1. Check if already synchronized idempotently
            $chk = $pdo->prepare("SELECT * FROM sync_operations WHERE business_id = :bid AND client_uuid = :cuuid LIMIT 1");
            $chk->execute(['bid' => $businessId, 'cuuid' => $clientUuid]);
            $existing = $chk->fetch();

            if ($existing && $existing['status'] === 'synchronized') {
                $results[] = [
                    'client_uuid' => $clientUuid,
                    'status' => 'synchronized',
                    'server_entity_id' => (int) $existing['server_entity_id'],
                    'message' => 'Already synchronized (idempotent)',
                ];
                continue;
            }

            if (!$existing) {
                $pdo->prepare("
                    INSERT INTO sync_operations (business_id, device_id, user_id, client_uuid, operation_type, payload_json, status)
                    VALUES (:bid, :did, :uid, :cuuid, :otype, :pjson, 'synchronizing')
                ")->execute([
                    'bid' => $businessId,
                    'did' => $deviceId,
                    'uid' => Auth::id(),
                    'cuuid' => $clientUuid,
                    'otype' => $opType,
                    'pjson' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                ]);
                $syncOpId = (int) $pdo->lastInsertId();
            } else {
                $syncOpId = (int) $existing['id'];
                $pdo->prepare("UPDATE sync_operations SET status = 'synchronizing' WHERE id = :id")->execute(['id' => $syncOpId]);
            }

            try {
                if ($opType === 'sale') {
                    $payload['client_uuid'] = $clientUuid;
                    $entityId = (new SalesService())->createSale($businessId, $payload);
                    $entityType = 'sale';
                } else {
                    $customerId = (int) ($payload['customer_id'] ?? 0);
                    $payload['client_uuid'] = $clientUuid;
                    $entityId = (new KhataService())->recordReceipt($businessId, $customerId, $payload);
                    $entityType = 'payment_receipt';
                }

                $pdo->prepare("
                    UPDATE sync_operations
                    SET status = 'synchronized', server_entity_type = :etype, server_entity_id = :eid,
                        error_message = NULL, synced_at = NOW()
                    WHERE id = :id
                ")->execute(['id' => $syncOpId, 'etype' => $entityType, 'eid' => $entityId]);

                $results[] = [
                    'client_uuid' => $clientUuid,
                    'status' => 'synchronized',
                    'server_entity_type' => $entityType,
                    'server_entity_id' => $entityId,
                ];
            } catch (ValidationException $ve) {
                $reason = implode('; ', $ve->errors) ?: $ve->getMessage();
                $pdo->prepare("
                    UPDATE sync_operations SET status = 'conflict', error_message = :err WHERE id = :id
                ")->execute(['id' => $syncOpId, 'err' => substr($reason, 0, 500)]);

                $pdo->prepare("
                    INSERT INTO sync_conflicts (business_id, sync_operation_id, device_id, client_uuid, conflict_reason, server_snapshot_json)
                    VALUES (:bid, :soid, :did, :cuuid, :reason, :snap)
                ")->execute([
                    'bid' => $businessId,
                    'soid' => $syncOpId,
                    'did' => $deviceId,
                    'cuuid' => $clientUuid,
                    'reason' => substr($reason, 0, 500),
                    'snap' => json_encode(['error_fields' => $ve->errors, 'captured_at' => date('Y-m-d H:i:s')]),
                ]);

                $pdo->prepare("
                    INSERT INTO notifications (business_id, notification_type, dedupe_key, title, message, link_url)
                    VALUES (:bid, 'sync_alert', :dkey, 'Android Sync Conflict', :msg, '/sync-conflicts')
                    ON DUPLICATE KEY UPDATE message = VALUES(message)
                ")->execute([
                    'bid' => $businessId,
                    'dkey' => 'sync_conflict_' . $clientUuid,
                    'msg' => substr($reason, 0, 500),
                ]);

                $results[] = [
                    'client_uuid' => $clientUuid,
                    'status' => 'conflict',
                    'message' => $reason,
                ];
            } catch (Throwable $e) {
                $pdo->prepare("UPDATE sync_operations SET status = 'failed', error_message = :err WHERE id = :id")
                    ->execute(['id' => $syncOpId, 'err' => substr($e->getMessage(), 0, 500)]);
                $results[] = [
                    'client_uuid' => $clientUuid,
                    'status' => 'failed',
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    public function getStatusSummary(int $businessId): array
    {
        $pdo = Database::connection();
        $counts = $pdo->prepare("
            SELECT status, COUNT(*) AS cnt
            FROM sync_operations
            WHERE business_id = :bid
            GROUP BY status
        ");
        $counts->execute(['bid' => $businessId]);
        $byStatus = [];
        foreach ($counts->fetchAll() as $r) {
            $byStatus[$r['status']] = (int) $r['cnt'];
        }

        $conflicts = $pdo->prepare("
            SELECT sc.*, d.device_name, so.operation_type
            FROM sync_conflicts sc
            INNER JOIN sync_operations so ON so.id = sc.sync_operation_id
            LEFT JOIN sync_devices d ON d.id = sc.device_id
            WHERE sc.business_id = :bid
            ORDER BY (sc.resolution_status = 'unresolved') DESC, sc.id DESC
            LIMIT 50
        ");
        $conflicts->execute(['bid' => $businessId]);

        return [
            'counts' => $byStatus,
            'conflicts' => $conflicts->fetchAll(),
            'server_time' => date('Y-m-d H:i:s'),
        ];
    }

    public function resolveConflict(int $businessId, int $conflictId, string $action): void
    {
        $status = $action === 'retry' ? 'resolved_retried' : 'resolved_server_kept';
        $pdo = Database::connection();
        $pdo->prepare("
            UPDATE sync_conflicts
            SET resolution_status = :st, resolved_by = :uid, resolved_at = NOW()
            WHERE id = :id AND business_id = :bid
        ")->execute([
            'id' => $conflictId,
            'bid' => $businessId,
            'st' => $status,
            'uid' => Auth::id(),
        ]);
        AuditService::log('sync', 'conflict_resolved', "Marked sync conflict #{$conflictId} as {$status}", 'sync_conflict', $conflictId);
    }

    public function pullDelta(int $businessId): array
    {
        return [
            'server_time' => date('Y-m-d H:i:s'),
            'inventory' => (new InventoryService())->getStockOverview($businessId),
            'customers' => (new \App\Models\Customer())->listWithBalances($businessId),
        ];
    }
}
