<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Services\BankingService;

final class BankingController extends Controller
{
    private BankingService $banking;

    public function __construct()
    {
        $this->banking = new BankingService();
    }

    public function index(Request $request): never
    {
        $bizId = Auth::businessId();
        $this->view('accounting/banking', [
            'title' => 'Cash & Bank Management',
            'currentPath' => '/banking',
            'cashAccounts' => $this->banking->listCashAccounts($bizId),
            'bankAccounts' => $this->banking->listBankAccounts($bizId),
            'bankTransactions' => $this->banking->listBankTransactions($bizId),
            'dailyCash' => $this->banking->getDailyCashSummary($bizId, date('Y-m-d')),
        ]);
    }

    public function storeContra(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'contra_type' => 'required|in:deposit,withdrawal',
            'txn_date' => 'required|min:10|max:10',
            'amount' => 'required|numeric',
            'bank_account_id' => 'nullable|integer',
            'reference_no' => 'nullable|max:80',
            'description' => 'nullable|max:255',
        ]);
        $this->banking->postContra(Auth::businessId(), $data);
        Session::flash('success', 'Cash/Bank contra voucher posted.');
        $this->redirect('/banking');
    }

    public function storeBankCharge(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'bank_account_id' => 'required|integer',
            'txn_date' => 'required|min:10|max:10',
            'amount' => 'required|numeric',
            'description' => 'required|min:2|max:255',
        ]);
        $this->banking->postBankCharge(
            Auth::businessId(),
            (int) $data['bank_account_id'],
            (string) $data['amount'],
            (string) $data['txn_date'],
            (string) $data['description']
        );
        Session::flash('success', 'Bank charge voucher posted.');
        $this->redirect('/banking');
    }

    public function toggleReconcile(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $this->banking->toggleReconcile(Auth::businessId(), $id);
        Session::flash('info', 'Bank reconciliation status updated.');
        $this->redirect('/banking');
    }
}
