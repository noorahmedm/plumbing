<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\AuditService;
use App\Services\InventoryService;

final class InventoryController extends Controller
{
    private InventoryService $inventory;
    private Warehouse $warehouses;

    public function __construct()
    {
        $this->inventory = new InventoryService();
        $this->warehouses = new Warehouse();
    }

    public function index(Request $request): never
    {
        $bizId = Auth::businessId();
        $warehouseId = $request->query('warehouse_id') ? (int) $request->query('warehouse_id') : null;
        $search = trim((string) $request->query('q', ''));

        $items = $this->inventory->getStockOverview($bizId, $warehouseId, $search);
        $lowStock = $this->inventory->getLowStockAlerts($bizId);
        $warehouses = $this->warehouses->listByBusiness($bizId, true);

        $totalValuation = array_reduce($items, static fn(float $c, array $r) => $c + (float) $r['stock_value'], 0.0);

        $this->view('inventory/index', [
            'title' => 'Inventory & Stock Balances',
            'currentPath' => '/inventory',
            'items' => $items,
            'lowStockCount' => count($lowStock),
            'totalValuation' => $totalValuation,
            'warehouses' => $warehouses,
            'units' => (new Unit())->listByBusiness($bizId, true),
            'selectedWarehouseId' => $warehouseId,
            'search' => $search,
        ]);
    }

    public function lots(Request $request): never
    {
        $bizId = Auth::businessId();
        $variantId = $request->query('variant_id') ? (int) $request->query('variant_id') : null;
        $showAll = $request->query('show') === 'all';
        $lots = $this->inventory->getPipeLots($bizId, $variantId, !$showAll);

        $this->view('inventory/lots', [
            'title' => 'Cut-Length Pipe Lots & Remnants',
            'currentPath' => '/inventory/lots',
            'lots' => $lots,
            'showAll' => $showAll,
        ]);
    }

    public function movements(Request $request): never
    {
        $bizId = Auth::businessId();
        $variantId = $request->query('variant_id') ? (int) $request->query('variant_id') : null;
        $movements = $this->inventory->getMovements($bizId, $variantId, 150);

        $this->view('inventory/movements', [
            'title' => 'Stock Movement Ledger',
            'currentPath' => '/inventory/movements',
            'movements' => $movements,
        ]);
    }

    public function adjustments(Request $request): never
    {
        $bizId = Auth::businessId();
        $this->view('inventory/adjustments', [
            'title' => 'Opening Stock & Adjustments',
            'currentPath' => '/inventory/adjustments',
            'warehouses' => $this->warehouses->listByBusiness($bizId, true),
            'variants' => $this->inventory->getStockOverview($bizId),
            'units' => (new Unit())->listByBusiness($bizId, true),
        ]);
    }

    public function storeAdjustment(Request $request): never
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

        $this->inventory->recordAdjustment(Auth::businessId(), $data);
        Session::flash('success', 'Stock adjustment posted and movement logged.');
        $this->redirect('/inventory');
    }

    public function storeTransfer(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'from_warehouse_id' => 'required|integer',
            'to_warehouse_id' => 'required|integer',
            'variant_id' => 'required|integer',
            'unit_id' => 'required|integer',
            'qty' => 'required|numeric',
            'notes' => 'nullable|max:500',
        ]);

        $this->inventory->transferStock(Auth::businessId(), $data);
        Session::flash('success', 'Stock transferred between warehouses.');
        $this->redirect('/inventory');
    }

    public function storePhysicalCount(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'warehouse_id' => 'required|integer',
            'variant_id' => 'required|integer',
            'counted_qty' => 'required|numeric',
            'notes' => 'nullable|max:500',
        ]);

        $this->inventory->recordPhysicalCount(
            Auth::businessId(),
            (int) $data['warehouse_id'],
            (int) $data['variant_id'],
            (string) $data['counted_qty'],
            (string) ($data['notes'] ?? '')
        );

        Session::flash('success', 'Physical stock verification recorded and variance posted.');
        $this->redirect('/inventory');
    }

    public function warehouses(Request $request): never
    {
        $bizId = Auth::businessId();
        $list = $this->warehouses->listByBusiness($bizId);
        foreach ($list as &$w) {
            $w['locations'] = $this->warehouses->listLocations((int) $w['id']);
        }
        unset($w);

        $this->view('inventory/warehouses', [
            'title' => 'Warehouses & Storage Locations',
            'currentPath' => '/inventory/warehouses',
            'warehouses' => $list,
        ]);
    }

    public function storeWarehouse(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'code' => 'required|alpha_dash|min:2|max:30',
            'name' => 'required|min:2|max:120',
            'address' => 'nullable|max:255',
        ]);
        $data['business_id'] = Auth::businessId();
        $id = $this->warehouses->create($data);
        AuditService::log('inventory', 'warehouse_created', "Created warehouse {$data['name']}", 'warehouse', $id);
        Session::flash('success', "Warehouse '{$data['name']}' created.");
        $this->redirect('/inventory/warehouses');
    }

    public function storeLocation(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'warehouse_id' => 'required|integer',
            'code' => 'required|alpha_dash|min:2|max:40',
            'name' => 'required|min:2|max:100',
        ]);
        $pdo = Database::connection();
        $pdo->prepare("INSERT INTO warehouse_locations (warehouse_id, code, name) VALUES (:wid, :code, :name)")
            ->execute([
                'wid' => (int) $data['warehouse_id'],
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
            ]);
        Session::flash('success', "Location '{$data['name']}' added.");
        $this->redirect('/inventory/warehouses');
    }
}
