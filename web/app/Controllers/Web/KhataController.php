<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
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
        $bizId = Auth::businessId();
        $search = trim((string) $request->query('q', ''));
        $list = $this->customers->listWithBalances($bizId, $search);

        $totalReceivable = 0.0;
        $totalAdvance = 0.0;
        foreach ($list as $row) {
            $bal = (float) $row['outstanding_balance'];
            if ($bal > 0) {
                $totalReceivable += $bal;
            } elseif ($bal < 0) {
                $totalAdvance += abs($bal);
            }
        }

        $overdue = $this->khata->getOverdueInvoices($bizId);

        $this->view('khata/index', [
            'title' => 'Customer Khata & Receivables',
            'currentPath' => '/khata',
            'customers' => $list,
            'search' => $search,
            'totalReceivable' => $totalReceivable,
            'totalAdvance' => $totalAdvance,
            'overdueCount' => count($overdue),
        ]);
    }

    public function show(Request $request, array $params): never
    {
        $customerId = (int) ($params['id'] ?? 0);
        $statement = $this->khata->getKhataStatement(Auth::businessId(), $customerId);

        $this->view('khata/show', [
            'title' => 'Khata: ' . $statement['customer']['name'],
            'currentPath' => '/khata',
            'statement' => $statement,
        ]);
    }

    public function storeReceipt(Request $request, array $params): never
    {
        $customerId = (int) ($params['id'] ?? 0);
        $data = Validator::make($request->all(), [
            'receipt_date' => 'required|min:10|max:10',
            'payment_mode' => 'required|in:cash,upi,bank,cheque,neft,card',
            'amount' => 'required|numeric',
            'sale_id' => 'nullable|integer',
            'reference_no' => 'nullable|max:80',
            'notes' => 'nullable|max:255',
        ]);

        $this->khata->recordReceipt(Auth::businessId(), $customerId, $data);
        Session::flash('success', 'Payment receipt posted and allocated to customer Khata.');
        $this->redirect('/khata/customers/' . $customerId);
    }

    public function reverseReceipt(Request $request, array $params): never
    {
        $receiptId = (int) ($params['id'] ?? 0);
        $customerId = (int) $request->input('customer_id', 0);
        $reason = trim((string) $request->input('reason', 'Reversed by authorized user'));

        $this->khata->reverseReceipt(Auth::businessId(), $receiptId, $reason);
        Session::flash('warning', 'Payment receipt reversed and invoice balances restored.');
        $this->redirect($customerId > 0 ? '/khata/customers/' . $customerId : '/khata');
    }

    public function storeAdjustment(Request $request, array $params): never
    {
        $customerId = (int) ($params['id'] ?? 0);
        $data = Validator::make($request->all(), [
            'adjustment_date' => 'required|min:10|max:10',
            'adjustment_type' => 'required|in:debit,credit',
            'amount' => 'required|numeric',
            'reason' => 'required|min:2|max:255',
        ]);

        $this->khata->recordAdjustment(Auth::businessId(), $customerId, $data);
        Session::flash('success', 'Customer Khata adjustment posted.');
        $this->redirect('/khata/customers/' . $customerId);
    }

    public function updateCreditPolicy(Request $request, array $params): never
    {
        $customerId = (int) ($params['id'] ?? 0);
        $data = Validator::make($request->all(), [
            'credit_limit' => 'required|numeric',
            'credit_days' => 'required|integer',
        ]);

        $this->khata->updateCreditPolicy(
            Auth::businessId(),
            $customerId,
            (string) $data['credit_limit'],
            (int) $data['credit_days']
        );
        Session::flash('success', 'Credit limit and payment terms updated.');
        $this->redirect('/khata/customers/' . $customerId);
    }

    public function overdue(Request $request): never
    {
        $overdue = $this->khata->getOverdueInvoices(Auth::businessId());
        $this->view('khata/overdue', [
            'title' => 'Overdue Invoices & Aging',
            'currentPath' => '/khata/overdue',
            'overdue' => $overdue,
        ]);
    }
}
