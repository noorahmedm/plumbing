<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\AuditService;
use App\Services\PurchaseService;
use App\Services\SupplierService;

final class PurchaseController extends Controller
{
    private Supplier $suppliers;
    private Purchase $purchases;
    private PurchaseService $service;

    public function __construct()
    {
        $this->suppliers = new Supplier();
        $this->purchases = new Purchase();
        $this->service = new PurchaseService();
    }

    public function suppliers(Request $request): never
    {
        $search = trim((string) $request->query('q', ''));
        $list = $this->suppliers->listWithBalances(Auth::businessId(), $search);
        $this->json($list, 'Suppliers fetched.');
    }

    public function storeSupplier(Request $request): never
    {
        $constants = require dirname(__DIR__, 4) . '/config/constants.php';
        $states = $constants['indian_states'];

        $data = Validator::make($request->all(), [
            'name' => 'required|min:2|max:150',
            'company_name' => 'nullable|max:180',
            'gstin' => 'nullable|gstin',
            'state_code' => 'required|in:' . implode(',', array_keys($states)),
            'phone' => 'nullable|max:20',
            'email' => 'nullable|email|max:150',
            'opening_balance' => 'nullable|numeric',
        ]);
        $data['business_id'] = Auth::businessId();
        $data['state_name'] = $states[$data['state_code']];
        $data['pan'] = $request->input('pan');
        $data['billing_address'] = $request->input('billing_address');
        $data['city'] = $request->input('city');
        $data['pincode'] = $request->input('pincode');
        $data['notes'] = $request->input('notes');

        $id = $this->suppliers->create($data);
        AuditService::log('purchases', 'supplier_created', "Created supplier {$data['name']} via API", 'supplier', $id);
        $this->json($this->suppliers->find($id), 'Supplier created.', 201);
    }

    public function supplierLedger(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $supplier = $this->suppliers->find($id);
        if ($supplier === null || (int) $supplier['business_id'] !== Auth::businessId()) {
            throw new NotFoundException('Supplier not found.');
        }

        $this->json([
            'supplier' => $supplier,
            'outstanding_balance' => $this->suppliers->getOutstandingBalance($id),
            'entries' => $this->suppliers->getLedgerStatement($id),
        ], 'Supplier ledger fetched.');
    }

    public function index(Request $request): never
    {
        $list = $this->purchases->listByBusiness(Auth::businessId(), [
            'q' => $request->query('q', ''),
            'supplier_id' => $request->query('supplier_id', ''),
        ]);
        $this->json($list, 'Purchases fetched.');
    }

    public function show(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $purchase = $this->purchases->findFull(Auth::businessId(), $id);
        if ($purchase === null) {
            throw new NotFoundException('Purchase not found.');
        }
        $this->json($purchase, 'Purchase details fetched.');
    }

    public function store(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'supplier_id' => 'required|integer',
            'warehouse_id' => 'required|integer',
            'purchase_date' => 'required|min:10|max:10',
        ]);
        $payload = array_merge($request->all(), $data);
        $id = $this->service->createPurchase(Auth::businessId(), $payload);
        $this->json($this->purchases->findFull(Auth::businessId(), $id), 'Purchase posted.', 201);
    }

    public function recordPayment(Request $request, array $params): never
    {
        $purchaseId = (int) ($params['id'] ?? 0);
        $purchase = $this->purchases->find($purchaseId);
        if ($purchase === null || (int) $purchase['business_id'] !== Auth::businessId()) {
            throw new NotFoundException('Purchase not found.');
        }

        $data = Validator::make($request->all(), [
            'amount' => 'required|numeric',
            'payment_mode' => 'required|in:cash,bank,upi,cheque,neft',
            'payment_date' => 'nullable|min:10|max:10',
            'reference_no' => 'nullable|max:80',
        ]);
        $data['purchase_id'] = $purchaseId;

        $paymentId = (new SupplierService())->recordPayment(Auth::businessId(), (int) $purchase['supplier_id'], $data);
        $this->json(['payment_id' => $paymentId], 'Supplier payment recorded.', 201);
    }

    public function storeReturn(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'supplier_id' => 'required|integer',
            'warehouse_id' => 'required|integer',
            'return_date' => 'required|min:10|max:10',
        ]);
        $payload = array_merge($request->all(), $data);
        $id = $this->service->createPurchaseReturn(Auth::businessId(), $payload);
        $this->json(['purchase_return_id' => $id], 'Purchase return posted.', 201);
    }
}
