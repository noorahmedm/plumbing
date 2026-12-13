<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\ValidationException;
use App\Services\SyncService;

final class SyncController extends Controller
{
    private SyncService $sync;

    public function __construct()
    {
        $this->sync = new SyncService();
    }

    public function batch(Request $request): never
    {
        $operations = $request->input('operations', []);
        if (!is_array($operations)) {
            throw new ValidationException(['operations' => 'Operations must be a JSON array.']);
        }

        $results = $this->sync->processBatch(Auth::businessId(), Auth::deviceId(), $operations);
        $this->json([
            'results' => $results,
            'server_time' => date('Y-m-d H:i:s'),
        ], 'Sync batch processed.');
    }

    public function status(Request $request): never
    {
        $summary = $this->sync->getStatusSummary(Auth::businessId());
        $this->json($summary, 'Sync status fetched.');
    }

    public function pull(Request $request): never
    {
        $delta = $this->sync->pullDelta(Auth::businessId());
        $this->json($delta, 'Authoritative server snapshot fetched.');
    }
}
