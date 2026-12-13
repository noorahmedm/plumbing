<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\PurchaseService;

final class PurchaseController extends Controller
{
    private Purchase $purchases;
    private PurchaseService $service;

    public function __construct()
    {
        $this->purchases = new Purchase();
        $this->service = new PurchaseService();
    }

    public function index(Request $request): never
    {
        $bizId = Auth::businessId();
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'supplier_id' => $request->query('supplier_id', ''),
        ];
        $list = $this->purchases->listByBusiness($bizId, $filters);

        $this->view('purchases/index', [
            'title' => 'Purchase Bills',
            'currentPath' => '/purchases',
            'purchases' => $list,
            'suppliers' => (new Supplier())->listWithBalances($bizId),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): never
    {
        $bizId = Auth::businessId();
        $this->view('purchases/create', [
            'title' => 'New Purchase Bill',
            'currentPath' => '/purchases',
            'suppliers' => (new Supplier())->listWithBalances($bizId),
            'warehouses' => (new Warehouse())->listByBusiness($bizId, true),
            'variants' => (new InventoryService())->getStockOverview($bizId),
            'units' => (new Unit())->listByBusiness($bizId, true),
        ]);
    }

    public function store(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'supplier_id' => 'required|integer',
            'warehouse_id' => 'required|integer',
            'supplier_invoice_no' => 'nullable|max:80',
            'purchase_date' => 'required|min:10|max:10',
            'freight_charges' => 'nullable|numeric',
            'other_charges' => 'nullable|numeric',
            'paid_amount' => 'nullable|numeric',
            'payment_mode' => 'nullable|in:cash,bank,upi,cheque,neft',
            'payment_reference' => 'nullable|max:80',
            'notes' => 'nullable|max:1000',
        ]);

        $payload = array_merge($request->all(), $data);
        $payload['is_gst'] = $request->input('is_gst', '1') ? 1 : 0;
        $purchaseId = $this->service->createPurchase(Auth::businessId(), $payload);

        Session::flash('success', 'Purchase posted! Inventory, landed cost, and supplier ledger updated.');
        $this->redirect('/purchases/' . $purchaseId);
    }

    public function show(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $purchase = $this->purchases->findFull(Auth::businessId(), $id);
        if ($purchase === null) {
            throw new NotFoundException('Purchase bill not found.');
        }

        $this->view('purchases/show', [
            'title' => 'Purchase: ' . $purchase['purchase_number'],
            'currentPath' => '/purchases',
            'purchase' => $purchase,
        ]);
    }

    public function orders(Request $request): never
    {
        $bizId = Auth::businessId();
        $this->view('purchases/orders', [
            'title' => 'Purchase Orders',
            'currentPath' => '/purchases/orders',
            'orders' => $this->purchases->listPurchaseOrders($bizId),
            'suppliers' => (new Supplier())->listWithBalances($bizId),
            'warehouses' => (new Warehouse())->listByBusiness($bizId, true),
            'variants' => (new InventoryService())->getStockOverview($bizId),
            'units' => (new Unit())->listByBusiness($bizId, true),
        ]);
    }

    public function storeOrder(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'supplier_id' => 'required|integer',
            'warehouse_id' => 'required|integer',
            'po_date' => 'required|min:10|max:10',
            'expected_date' => 'nullable|min:10|max:10',
            'notes' => 'nullable|max:1000',
        ]);
        $payload = array_merge($request->all(), $data);
        $this->service->createPurchaseOrder(Auth::businessId(), $payload);
        Session::flash('success', 'Purchase Order created.');
        $this->redirect('/purchases/orders');
    }

    public function returns(Request $request): never
    {
        $bizId = Auth::businessId();
        $this->view('purchases/returns', [
            'title' => 'Purchase Returns & Debit Notes',
            'currentPath' => '/purchases/returns',
            'returns' => $this->purchases->listReturns($bizId),
            'suppliers' => (new Supplier())->listWithBalances($bizId),
            'warehouses' => (new Warehouse())->listByBusiness($bizId, true),
            'variants' => (new InventoryService())->getStockOverview($bizId),
            'units' => (new Unit())->listByBusiness($bizId, true),
        ]);
    }

    public function storeReturn(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'supplier_id' => 'required|integer',
            'warehouse_id' => 'required|integer',
            'purchase_id' => 'nullable|integer',
            'return_date' => 'required|min:10|max:10',
            'reason' => 'nullable|max:255',
        ]);
        $payload = array_merge($request->all(), $data);
        $this->service->createPurchaseReturn(Auth::businessId(), $payload);
        Session::flash('success', 'Purchase return / Debit Note posted.');
        $this->redirect('/purchases/returns');
    }
}
