<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\FinancialYear;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\FinancialReportService;

final class AccountingController extends Controller
{
    private FinancialReportService $reports;
    private AccountingService $accounting;

    public function __construct()
    {
        $this->reports = new FinancialReportService();
        $this->accounting = new AccountingService();
    }

    public function accounts(Request $request): never
    {
        $bizId = Auth::businessId();
        $this->view('accounting/accounts', [
            'title' => 'Chart of Accounts',
            'currentPath' => '/accounting/accounts',
            'accounts' => $this->reports->getChartOfAccounts($bizId),
        ]);
    }

    public function vouchers(Request $request): never
    {
        $bizId = Auth::businessId();
        $from = (string) $request->query('from', date('Y-m-01'));
        $to = (string) $request->query('to', date('Y-m-d'));

        $this->view('accounting/vouchers', [
            'title' => 'Daybook & Accounting Vouchers',
            'currentPath' => '/accounting/vouchers',
            'vouchers' => $this->reports->getDaybook($bizId, $from, $to),
            'accounts' => $this->reports->getChartOfAccounts($bizId),
            'fromDate' => $from,
            'toDate' => $to,
        ]);
    }

    public function storeVoucher(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'voucher_type' => 'required|in:journal,contra,receipt,payment',
            'voucher_date' => 'required|min:10|max:10',
            'narration' => 'required|min:2|max:255',
        ]);
        $payload = array_merge($request->all(), $data);

        $voucherId = $this->accounting->postVoucher(Auth::businessId(), $payload);
        AuditService::log('accounting', 'manual_voucher_posted', "Posted {$data['voucher_type']} voucher", 'voucher', $voucherId);
        Session::flash('success', 'Double-entry voucher posted cleanly (Debit = Credit verified).');
        $this->redirect('/accounting/vouchers');
    }

    public function reverseVoucher(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $reason = trim((string) $request->input('reason', 'Authorized reversal'));
        $this->accounting->reverseVoucher(Auth::businessId(), $id, $reason);
        AuditService::log('accounting', 'voucher_reversed', "Reversed voucher #{$id}: {$reason}", 'voucher', $id);
        Session::flash('warning', 'Reversal voucher posted.');
        $this->redirect('/accounting/vouchers');
    }

    public function ledger(Request $request): never
    {
        $bizId = Auth::businessId();
        $accounts = $this->reports->getChartOfAccounts($bizId);
        $accountId = (int) $request->query('account_id', $accounts[0]['id'] ?? 1);
        $from = (string) $request->query('from', date('Y-m-01'));
        $to = (string) $request->query('to', date('Y-m-d'));

        $ledger = $this->reports->getGeneralLedger($bizId, $accountId, $from, $to);

        $this->view('accounting/ledger', [
            'title' => 'General Ledger / Cash & Bank Book',
            'currentPath' => '/accounting/ledger',
            'accounts' => $accounts,
            'selectedAccountId' => $accountId,
            'ledger' => $ledger,
            'fromDate' => $from,
            'toDate' => $to,
        ]);
    }

    public function statements(Request $request): never
    {
        $bizId = Auth::businessId();
        $fy = (new FinancialYear())->getCurrent($bizId);
        $from = (string) $request->query('from', $fy['start_date'] ?? date('Y-04-01'));
        $to = (string) $request->query('to', date('Y-m-d'));

        $this->view('accounting/statements', [
            'title' => 'Financial Statements',
            'currentPath' => '/accounting/statements',
            'fromDate' => $from,
            'toDate' => $to,
            'trialBalance' => $this->reports->getTrialBalance($bizId, $to),
            'pnl' => $this->reports->getProfitAndLoss($bizId, $from, $to),
            'balanceSheet' => $this->reports->getBalanceSheet($bizId, $to),
            'cashFlow' => $this->reports->getCashFlowSummary($bizId, $from, $to),
        ]);
    }
}
