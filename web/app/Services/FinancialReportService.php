<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Real Double-Entry Financial Statements & Accounting Books.
 * Trial Balance, Profit & Loss, Balance Sheet, General Ledger, Daybook, Cash/Bank Book, Cash Flow.
 */
final class FinancialReportService
{
    public function getChartOfAccounts(int $businessId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT a.*, ag.name AS group_name,
                   COALESCE((SELECT SUM(je.debit) FROM journal_entries je WHERE je.account_id = a.id), 0.00) AS total_debit,
                   COALESCE((SELECT SUM(je.credit) FROM journal_entries je WHERE je.account_id = a.id), 0.00) AS total_credit
            FROM accounts a
            INNER JOIN account_groups ag ON ag.id = a.account_group_id
            WHERE a.business_id = :bid AND a.is_active = 1
            ORDER BY a.code ASC
        ");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    public function getDaybook(int $businessId, string $fromDate, string $toDate): array
    {
        $stmt = Database::connection()->prepare("
            SELECT v.*, u.full_name AS created_by_name
            FROM vouchers v
            LEFT JOIN users u ON u.id = v.created_by
            WHERE v.business_id = :bid AND v.voucher_date BETWEEN :f AND :t
            ORDER BY v.voucher_date DESC, v.id DESC
            LIMIT 200
        ");
        $stmt->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);
        return $stmt->fetchAll();
    }

    public function getGeneralLedger(int $businessId, int $accountId, string $fromDate, string $toDate): array
    {
        $pdo = Database::connection();
        $accStmt = $pdo->prepare("SELECT * FROM accounts WHERE id = :id AND business_id = :bid LIMIT 1");
        $accStmt->execute(['id' => $accountId, 'bid' => $businessId]);
        $account = $accStmt->fetch();

        $opStmt = $pdo->prepare("
            SELECT COALESCE(SUM(debit), 0.00) AS dr, COALESCE(SUM(credit), 0.00) AS cr
            FROM journal_entries
            WHERE business_id = :bid AND account_id = :aid AND entry_date < :f
        ");
        $opStmt->execute(['bid' => $businessId, 'aid' => $accountId, 'f' => $fromDate]);
        $op = $opStmt->fetch();

        $stmt = $pdo->prepare("
            SELECT je.*, v.voucher_number, v.voucher_type
            FROM journal_entries je
            INNER JOIN vouchers v ON v.id = je.voucher_id
            WHERE je.business_id = :bid AND je.account_id = :aid AND je.entry_date BETWEEN :f AND :t
            ORDER BY je.entry_date ASC, je.id ASC
        ");
        $stmt->execute(['bid' => $businessId, 'aid' => $accountId, 'f' => $fromDate, 't' => $toDate]);

        return [
            'account' => $account,
            'opening_debit' => $op['dr'] ?? '0.00',
            'opening_credit' => $op['cr'] ?? '0.00',
            'entries' => $stmt->fetchAll(),
        ];
    }

    public function getTrialBalance(int $businessId, ?string $asOfDate = null): array
    {
        $date = $asOfDate ?: date('Y-m-d');
        $stmt = Database::connection()->prepare("
            SELECT a.id, a.code, a.name, a.nature, a.normal_balance,
                   COALESCE(SUM(je.debit), 0.00) AS sum_debit,
                   COALESCE(SUM(je.credit), 0.00) AS sum_credit
            FROM accounts a
            LEFT JOIN journal_entries je ON je.account_id = a.id AND je.entry_date <= :asof
            WHERE a.business_id = :bid AND a.is_active = 1
            GROUP BY a.id
            ORDER BY a.code ASC
        ");
        $stmt->execute(['bid' => $businessId, 'asof' => $date]);
        $rows = $stmt->fetchAll();

        $totalDebit = '0.00';
        $totalCredit = '0.00';
        $lines = [];

        foreach ($rows as $r) {
            $net = bcsub((string) $r['sum_debit'], (string) $r['sum_credit'], 2);
            if (bccomp($net, '0.00', 2) === 0) {
                continue;
            }
            $dr = bccomp($net, '0.00', 2) > 0 ? $net : '0.00';
            $cr = bccomp($net, '0.00', 2) < 0 ? ltrim($net, '-') : '0.00';

            $totalDebit = bcadd($totalDebit, $dr, 2);
            $totalCredit = bcadd($totalCredit, $cr, 2);

            $lines[] = [
                'account_id' => (int) $r['id'],
                'code' => $r['code'],
                'name' => $r['name'],
                'nature' => $r['nature'],
                'debit' => $dr,
                'credit' => $cr,
            ];
        }

        return [
            'as_of' => $date,
            'lines' => $lines,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'is_balanced' => bccomp($totalDebit, $totalCredit, 2) === 0,
        ];
    }

    public function getProfitAndLoss(int $businessId, string $fromDate, string $toDate): array
    {
        $stmt = Database::connection()->prepare("
            SELECT a.id, a.code, a.name, a.nature,
                   COALESCE(SUM(je.debit), 0.00) AS sum_debit,
                   COALESCE(SUM(je.credit), 0.00) AS sum_credit
            FROM accounts a
            LEFT JOIN journal_entries je ON je.account_id = a.id AND je.entry_date BETWEEN :f AND :t
            WHERE a.business_id = :bid AND a.nature IN ('income', 'expense')
            GROUP BY a.id
            ORDER BY a.code ASC
        ");
        $stmt->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);

        $incomeLines = [];
        $cogsAmount = '0.00';
        $expenseLines = [];
        $totalIncome = '0.00';
        $totalOperatingExpenses = '0.00';

        foreach ($stmt->fetchAll() as $r) {
            if ($r['nature'] === 'income') {
                $amt = bcsub((string) $r['sum_credit'], (string) $r['sum_debit'], 2);
                if (bccomp($amt, '0.00', 2) !== 0) {
                    $incomeLines[] = ['code' => $r['code'], 'name' => $r['name'], 'amount' => $amt];
                    $totalIncome = bcadd($totalIncome, $amt, 2);
                }
            } else {
                $amt = bcsub((string) $r['sum_debit'], (string) $r['sum_credit'], 2);
                if (bccomp($amt, '0.00', 2) !== 0) {
                    if ($r['code'] === AccountingService::ACC_COGS) {
                        $cogsAmount = $amt;
                    } else {
                        $expenseLines[] = ['code' => $r['code'], 'name' => $r['name'], 'amount' => $amt];
                        $totalOperatingExpenses = bcadd($totalOperatingExpenses, $amt, 2);
                    }
                }
            }
        }

        $grossProfit = bcsub($totalIncome, $cogsAmount, 2);
        $netProfit = bcsub($grossProfit, $totalOperatingExpenses, 2);

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'income_lines' => $incomeLines,
            'total_income' => $totalIncome,
            'cogs' => $cogsAmount,
            'gross_profit' => $grossProfit,
            'expense_lines' => $expenseLines,
            'total_operating_expenses' => $totalOperatingExpenses,
            'net_profit' => $netProfit,
        ];
    }

    public function getBalanceSheet(int $businessId, ?string $asOfDate = null): array
    {
        $date = $asOfDate ?: date('Y-m-d');
        $tb = $this->getTrialBalance($businessId, $date);
        $pnl = $this->getProfitAndLoss($businessId, '2000-01-01', $date);

        $assets = [];
        $liabilities = [];
        $equity = [];
        $totalAssets = '0.00';
        $totalLiabilities = '0.00';
        $totalEquity = '0.00';

        foreach ($tb['lines'] as $l) {
            if ($l['nature'] === 'asset') {
                $amt = bcsub($l['debit'], $l['credit'], 2);
                $assets[] = ['code' => $l['code'], 'name' => $l['name'], 'amount' => $amt];
                $totalAssets = bcadd($totalAssets, $amt, 2);
            } elseif ($l['nature'] === 'liability') {
                $amt = bcsub($l['credit'], $l['debit'], 2);
                $liabilities[] = ['code' => $l['code'], 'name' => $l['name'], 'amount' => $amt];
                $totalLiabilities = bcadd($totalLiabilities, $amt, 2);
            } elseif ($l['nature'] === 'equity') {
                $amt = bcsub($l['credit'], $l['debit'], 2);
                $equity[] = ['code' => $l['code'], 'name' => $l['name'], 'amount' => $amt];
                $totalEquity = bcadd($totalEquity, $amt, 2);
            }
        }

        $netProfit = $pnl['net_profit'];
        $equity[] = ['code' => '3999', 'name' => 'Current Period Net Profit / (Loss)', 'amount' => $netProfit];
        $totalEquity = bcadd($totalEquity, $netProfit, 2);
        $totalLiabilitiesAndEquity = bcadd($totalLiabilities, $totalEquity, 2);

        return [
            'as_of' => $date,
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'total_liabilities_and_equity' => $totalLiabilitiesAndEquity,
            'is_balanced' => bccomp($totalAssets, $totalLiabilitiesAndEquity, 2) === 0,
        ];
    }

    public function getCashFlowSummary(int $businessId, string $fromDate, string $toDate): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            SELECT a.code, a.name, COALESCE(SUM(je.debit), 0.00) AS inflow, COALESCE(SUM(je.credit), 0.00) AS outflow
            FROM accounts a
            LEFT JOIN journal_entries je ON je.account_id = a.id AND je.entry_date BETWEEN :f AND :t
            WHERE a.business_id = :bid AND a.code IN ('1010', '1020')
            GROUP BY a.id
            ORDER BY a.code ASC
        ");
        $stmt->execute(['bid' => $businessId, 'f' => $fromDate, 't' => $toDate]);
        $rows = $stmt->fetchAll();

        $totalIn = '0.00';
        $totalOut = '0.00';
        foreach ($rows as &$r) {
            $r['net_change'] = bcsub((string) $r['inflow'], (string) $r['outflow'], 2);
            $totalIn = bcadd($totalIn, (string) $r['inflow'], 2);
            $totalOut = bcadd($totalOut, (string) $r['outflow'], 2);
        }
        unset($r);

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'accounts' => $rows,
            'total_inflow' => $totalIn,
            'total_outflow' => $totalOut,
            'net_cash_flow' => bcsub($totalIn, $totalOut, 2),
        ];
    }
}
