<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Models\FinancialYear;
use App\Services\ExpenseService;
use App\Services\FinancialReportService;

final class AccountingController extends Controller
{
    private FinancialReportService $reports;
    private ExpenseService $expenses;

    public function __construct()
    {
        $this->reports = new FinancialReportService();
        $this->expenses = new ExpenseService();
    }

    public function trialBalance(Request $request): never
    {
        $asOf = (string) $request->query('as_of', date('Y-m-d'));
        $this->json($this->reports->getTrialBalance(Auth::businessId(), $asOf), 'Trial Balance generated.');
    }

    public function pnl(Request $request): never
    {
        $bizId = Auth::businessId();
        $fy = (new FinancialYear())->getCurrent($bizId);
        $from = (string) $request->query('from', $fy['start_date'] ?? date('Y-04-01'));
        $to = (string) $request->query('to', date('Y-m-d'));
        $this->json($this->reports->getProfitAndLoss($bizId, $from, $to), 'Profit & Loss generated.');
    }

    public function balanceSheet(Request $request): never
    {
        $asOf = (string) $request->query('as_of', date('Y-m-d'));
        $this->json($this->reports->getBalanceSheet(Auth::businessId(), $asOf), 'Balance Sheet generated.');
    }

    public function daybook(Request $request): never
    {
        $from = (string) $request->query('from', date('Y-m-01'));
        $to = (string) $request->query('to', date('Y-m-d'));
        $this->json($this->reports->getDaybook(Auth::businessId(), $from, $to), 'Daybook fetched.');
    }

    public function expenses(Request $request): never
    {
        $this->json($this->expenses->listExpenses(Auth::businessId()), 'Expenses fetched.');
    }

    public function storeExpense(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'expense_category_id' => 'required|integer',
            'expense_date' => 'required|min:10|max:10',
            'payee_name' => 'required|min:2|max:150',
            'payment_mode' => 'required|in:cash,bank,upi,cheque,card',
            'amount' => 'required|numeric',
        ]);
        $payload = array_merge($request->all(), $data);
        $id = $this->expenses->recordExpense(Auth::businessId(), $payload);
        $this->json(['expense_id' => $id], 'Expense posted.', 201);
    }
}
