<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Customer;
use App\Models\PriceList;
use App\Services\AuditService;

final class CustomerController extends Controller
{
    private Customer $customers;

    public function __construct()
    {
        $this->customers = new Customer();
    }

    public function index(Request $request): never
    {
        $bizId = Auth::businessId();
        $constants = require dirname(__DIR__, 3) . '/config/constants.php';
        $search = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('type', ''));

        $this->view('customers/index', [
            'title' => 'Customers & Price Tiers',
            'currentPath' => '/customers',
            'customers' => $this->customers->listWithBalances($bizId, $search, $type),
            'priceLists' => (new PriceList())->listByBusiness($bizId),
            'states' => $constants['indian_states'],
            'search' => $search,
            'selectedType' => $type,
        ]);
    }

    public function store(Request $request): never
    {
        $constants = require dirname(__DIR__, 3) . '/config/constants.php';
        $states = $constants['indian_states'];

        $data = Validator::make($request->all(), [
            'name' => 'required|min:2|max:150',
            'customer_type' => 'required|in:retail,wholesale,plumber,contractor,builder,business',
            'price_list_id' => 'nullable|integer',
            'company_name' => 'nullable|max:180',
            'phone' => 'nullable|max:20',
            'email' => 'nullable|email|max:150',
            'gstin' => 'nullable|gstin',
            'pan' => 'nullable|pan',
            'state_code' => 'required|in:' . implode(',', array_keys($states)),
            'billing_address' => 'nullable|max:255',
            'delivery_address' => 'nullable|max:255',
            'city' => 'nullable|max:100',
            'pincode' => 'nullable|pincode',
            'credit_limit' => 'nullable|numeric',
            'opening_balance' => 'nullable|numeric',
            'credit_days' => 'nullable|integer',
            'notes' => 'nullable|max:1000',
        ]);
        $data['business_id'] = Auth::businessId();
        $data['state_name'] = $states[$data['state_code']];

        $id = $this->customers->create($data);
        AuditService::log('sales', 'customer_created', "Created customer {$data['name']} ({$data['customer_type']})", 'customer', $id);
        Session::flash('success', "Customer '{$data['name']}' added.");
        $this->redirect('/customers');
    }
}
