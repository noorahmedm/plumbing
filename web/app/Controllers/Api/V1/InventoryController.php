<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Warehouse;
use App\Services\InventoryService;

final class InventoryController extends Controller
{
    private InventoryService $inventory;

    public function __construct()
    {
        $this->inventory = new InventoryService();
    }

    public function index(Request $request): never
    {
        $bizId = Auth::businessId();
        $whId = $request->query('warehouse_id') ? (int) $request->query('warehouse_id') : null;
        $search = trim((string) $request->query('q', ''));
        $items = $this->inventory->getStockOverview($bizId, $whId, $search);
        $warehouses = (new Warehouse())->listByBusiness($bizId, true);

        $this->json([
            'items' => $items,
            'warehouses' => $warehouses,
        ], 'Inventory stock balances fetched.');
    }

    public function lots(Request $request): never
    {
        $variantId = $request->query('variant_id') ? (int) $request->query('variant_id') : null;
        $lots = $this->inventory->getPipeLots(Auth::businessId(), $variantId, true);
        $this->json($lots, 'Pipe lots fetched.');
    }

    public function movements(Request $request): never
    {
        $variantId = $request->query('variant_id') ? (int) $request->query('variant_id') : null;
        $movements = $this->inventory->getMovements(Auth::businessId(), $variantId, 100);
        $this->json($movements, 'Stock movements fetched.');
    }

    public function lowStock(Request $request): never
    {
        $alerts = $this->inventory->getLowStockAlerts(Auth::businessId());
        $this->json($alerts, 'Low stock alerts fetched.');
    }

    public function adjust(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'warehouse_id' => 'required|integer',
            'variant_id' => 'required|integer',
            'unit_id' => 'required|integer',
            'reason_type' => 'required|in:opening,increase,decrease,damaged',
            'qty' => 'required|numeric',
            'unit_cost' => 'nullable|numeric',
            'notes' => 'nullable|max:500',
        ]);

        $id = $this->inventory->recordAdjustment(Auth::businessId(), $data);
        $this->json(['adjustment_id' => $id], 'Stock adjustment recorded.', 201);
    }

    public function transfer(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'from_warehouse_id' => 'required|integer',
            'to_warehouse_id' => 'required|integer',
            'variant_id' => 'required|integer',
            'unit_id' => 'required|integer',
            'qty' => 'required|numeric',
            'notes' => 'nullable|max:500',
        ]);

        $id = $this->inventory->transferStock(Auth::businessId(), $data);
        $this->json(['transfer_id' => $id], 'Stock transfer completed.', 201);
    }
}
