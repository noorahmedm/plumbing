<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Customer;
use App\Services\KhataService;

final class KhataController extends Controller
{
    private KhataService $khata;
    private Customer $customers;

    public function __construct()
    {
        $this->khata = new KhataService();
        $this->customers = new Customer();
    }

    public function index(Request $request): never
    {
        $search = trim((string) $request->query('q', ''));
        $list = $this->customers->listWithBalances(Auth::businessId(), $search);
        $this->json($list, 'Customer Khata balances fetched.');
    }

    public function overdue(Request $request): never
    {
        $list = $this->khata->getOverdueInvoices(Auth::businessId());
        $this->json($list, 'Overdue invoices fetched.');
    }

    public function show(Request $request, array $params): never
    {
        $customerId = (int) ($params['id'] ?? 0);
        $statement = $this->khata->getKhataStatement(Auth::businessId(), $customerId);
        $this->json($statement, 'Customer Khata statement fetched.');
    }

    public function storeReceipt(Request $request, array $params): never
    {
        $customerId = (int) ($params['id'] ?? 0);
        $data = Validator::make($request->all(), [
            'amount' => 'required|numeric',
            'payment_mode' => 'required|in:cash,upi,bank,cheque,neft,card',
            'receipt_date' => 'nullable|min:10|max:10',
            'sale_id' => 'nullable|integer',
            'reference_no' => 'nullable|max:80',
            'client_uuid' => 'nullable|max:64',
            'notes' => 'nullable|max:255',
        ]);
        $payload = array_merge($request->all(), $data);
        $receiptId = $this->khata->recordReceipt(Auth::businessId(), $customerId, $payload);

        $this->json([
            'receipt_id' => $receiptId,
            'outstanding_balance' => $this->customers->getOutstandingBalance($customerId),
        ], 'Payment receipt recorded.', 201);
    }

    public function storeAdjustment(Request $request, array $params): never
    {
        $customerId = (int) ($params['id'] ?? 0);
        $data = Validator::make($request->all(), [
            'adjustment_type' => 'required|in:debit,credit',
            'amount' => 'required|numeric',
            'reason' => 'required|min:2|max:255',
            'adjustment_date' => 'nullable|min:10|max:10',
        ]);
        $id = $this->khata->recordAdjustment(Auth::businessId(), $customerId, $data);
        $this->json(['adjustment_id' => $id], 'Khata adjustment posted.', 201);
    }
}
