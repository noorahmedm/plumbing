<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Supplier;
use App\Services\AuditService;
use App\Services\SupplierService;

final class SupplierController extends Controller
{
    private Supplier $suppliers;
    private SupplierService $service;

    public function __construct()
    {
        $this->suppliers = new Supplier();
        $this->service = new SupplierService();
    }

    public function index(Request $request): never
    {
        $constants = require dirname(__DIR__, 3) . '/config/constants.php';
        $search = trim((string) $request->query('q', ''));
        $list = $this->suppliers->listWithBalances(Auth::businessId(), $search);

        $this->view('suppliers/index', [
            'title' => 'Suppliers & Payables',
            'currentPath' => '/suppliers',
            'suppliers' => $list,
            'search' => $search,
            'states' => $constants['indian_states'],
        ]);
    }

    public function store(Request $request): never
    {
        $constants = require dirname(__DIR__, 3) . '/config/constants.php';
        $states = $constants['indian_states'];

        $data = Validator::make($request->all(), [
            'name' => 'required|min:2|max:150',
            'company_name' => 'nullable|max:180',
            'gstin' => 'nullable|gstin',
            'pan' => 'nullable|pan',
            'state_code' => 'required|in:' . implode(',', array_keys($states)),
            'phone' => 'nullable|max:20',
            'email' => 'nullable|email|max:150',
            'billing_address' => 'nullable|max:255',
            'city' => 'nullable|max:100',
            'pincode' => 'nullable|pincode',
            'opening_balance' => 'nullable|numeric',
            'credit_days' => 'nullable|integer',
            'notes' => 'nullable|max:1000',
        ]);
        $data['business_id'] = Auth::businessId();
        $data['state_name'] = $states[$data['state_code']];

        $id = $this->suppliers->create($data);
        AuditService::log('purchases', 'supplier_created', "Created supplier {$data['name']}", 'supplier', $id);
        Session::flash('success', "Supplier '{$data['name']}' created.");
        $this->redirect('/suppliers');
    }

    public function ledger(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $supplier = $this->suppliers->find($id);
        if ($supplier === null || (int) $supplier['business_id'] !== Auth::businessId()) {
            throw new NotFoundException('Supplier not found.');
        }

        $entries = $this->suppliers->getLedgerStatement($id);
        $outstanding = $this->suppliers->getOutstandingBalance($id);

        $this->view('suppliers/ledger', [
            'title' => 'Supplier Ledger: ' . $supplier['name'],
            'currentPath' => '/suppliers',
            'supplier' => $supplier,
            'entries' => $entries,
            'outstanding' => $outstanding,
        ]);
    }

    public function recordPayment(Request $request, array $params): never
    {
        $supplierId = (int) ($params['id'] ?? 0);
        $data = Validator::make($request->all(), [
            'purchase_id' => 'nullable|integer',
            'payment_date' => 'required|min:10|max:10',
            'payment_mode' => 'required|in:cash,bank,upi,cheque,neft',
            'reference_no' => 'nullable|max:80',
            'amount' => 'required|numeric',
            'notes' => 'nullable|max:255',
        ]);

        $this->service->recordPayment(Auth::businessId(), $supplierId, $data);
        Session::flash('success', 'Supplier payment recorded.');
        $this->redirect('/suppliers/' . $supplierId . '/ledger');
    }
}
