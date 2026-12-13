<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    public function index(Request $request): never
    {
        $service = new DashboardService();
        $overview = $service->getOverview(Auth::businessId());

        $this->view('dashboard/index', [
            'title' => 'Executive Dashboard',
            'currentPath' => '/dashboard',
            'overview' => $overview,
        ]);
    }
}
