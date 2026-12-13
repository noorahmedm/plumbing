<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

final class HealthController extends Controller
{
    public function index(Request $request): never
    {
        $dbStatus = 'connected';
        try {
            Database::connection()->query('SELECT 1');
        } catch (\Throwable) {
            $dbStatus = 'error';
        }

        $this->json([
            'status' => $dbStatus === 'connected' ? 'healthy' : 'degraded',
            'database' => $dbStatus,
            'api_version' => 'v1',
            'phase' => 1,
            'timezone' => date_default_timezone_get(),
            'server_time' => date('d-m-Y H:i:s'),
        ], 'Plumbing ERP API v1 is running');
    }
}
