<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\AuditService;
use App\Services\SalesService;

final class SalesController extends Controller
{
    private Customer $customers;
    private Sale $sales;
    private SalesService $service;

    public function __construct()
    {
        $this->customers = new Customer();
        $this->sales = new Sale();
        $this->service = new SalesService();
    }

    public function customers(Request $request): never
    {
        $list = $this->customers->listWithBalances(
            Auth::businessId(),
            trim((string) $request->query('q', '')),
            trim((string) $request->query('type', ''))
        );
        $this->json($list, 'Customers fetched.');
    }

    public function storeCustomer(Request $request): never
    {
        $constants = require dirname(__DIR__, 4) . '/config/constants.php';
        $states = $constants['indian_states'];

        $data = Validator::make($request->all(), [
            'name' => 'required|min:2|max:150',
            'customer_type' => 'required|in:retail,wholesale,plumber,contractor,builder,business',
            'state_code' => 'required|in:' . implode(',', array_keys($states)),
            'phone' => 'nullable|max:20',
            'email' => 'nullable|email|max:150',
            'gstin' => 'nullable|gstin',
            'credit_limit' => 'nullable|numeric',
        ]);
        $data = array_merge($request->all(), $data);
        $data['business_id'] = Auth::businessId();
        $data['state_name'] = $states[$data['state_code']];

        $id = $this->customers->create($data);
        AuditService::log('sales', 'customer_created', "Created customer {$data['name']} via API", 'customer', $id);
        $this->json($this->customers->find($id), 'Customer created.', 201);
    }

    public function index(Request $request): never
    {
        $list = $this->sales->listByBusiness(Auth::businessId(), [
            'q' => $request->query('q', ''),
            'status' => $request->query('status', ''),
            'customer_id' => $request->query('customer_id', ''),
        ]);
        $this->json($list, 'Sales invoices fetched.');
    }

    public function show(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $sale = $this->sales->findFull(Auth::businessId(), $id);
        if ($sale === null) {
            throw new NotFoundException('Invoice not found.');
        }
        $this->json($sale, 'Invoice details fetched.');
    }

    public function store(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'warehouse_id' => 'required|integer',
            'invoice_date' => 'required|min:10|max:10',
            'price_tier' => 'required|in:retail,wholesale',
        ]);
        $payload = array_merge($request->all(), $data);
        $id = $this->service->createSale(Auth::businessId(), $payload);
        $this->json($this->sales->findFull(Auth::businessId(), $id), 'Invoice posted.', 201);
    }

    public function cancel(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $reason = trim((string) $request->input('reason', 'Cancelled via API'));
        $this->service->cancelSale(Auth::businessId(), $id, $reason);
        $this->json($this->sales->findFull(Auth::businessId(), $id), 'Invoice cancelled and stock restored.');
    }

    public function storeReturn(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'sale_id' => 'required|integer',
            'return_date' => 'required|min:10|max:10',
        ]);
        $payload = array_merge($request->all(), $data);
        $id = $this->service->createSalesReturn(Auth::businessId(), $payload);
        $this->json(['sales_return_id' => $id], 'Sales return posted.', 201);
    }

    public function quotations(Request $request): never
    {
        $this->json($this->sales->listQuotations(Auth::businessId()), 'Quotations fetched.');
    }

    public function storeQuotation(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'quotation_date' => 'required|min:10|max:10',
        ]);
        $payload = array_merge($request->all(), $data);
        $id = $this->service->createQuotation(Auth::businessId(), $payload);
        $this->json(['quotation_id' => $id], 'Quotation created.', 201);
    }
}
