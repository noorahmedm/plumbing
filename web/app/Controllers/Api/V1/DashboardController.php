<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    public function index(Request $request): never
    {
        $overview = (new DashboardService())->getOverview(Auth::businessId());
        $this->json($overview, 'Dashboard overview fetched.');
    }
}
