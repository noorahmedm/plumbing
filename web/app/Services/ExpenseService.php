<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;
use PDO;

final class ExpenseService
{
    private AccountingService $accounting;

    public function __construct()
    {
        $this->accounting = new AccountingService();
    }

    public function listCategories(int $businessId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT ec.*, a.name AS account_name, a.code AS account_code
            FROM expense_categories ec
            INNER JOIN accounts a ON a.id = ec.account_id
            WHERE ec.business_id = :bid AND ec.is_active = 1
            ORDER BY ec.name ASC
        ");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    public function listExpenses(int $businessId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT e.*, ec.name AS category_name, v.voucher_number
            FROM expenses e
            INNER JOIN expense_categories ec ON ec.id = e.expense_category_id
            LEFT JOIN vouchers v ON v.id = e.voucher_id
            WHERE e.business_id = :bid
            ORDER BY e.expense_date DESC, e.id DESC
            LIMIT 100
        ");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    public function recordExpense(int $businessId, array $payload): int
    {
        $catId = (int) ($payload['expense_category_id'] ?? 0);
        $amount = number_format((float) ($payload['amount'] ?? 0), 2, '.', '');
        $taxAmount = number_format(max(0, (float) ($payload['tax_amount'] ?? 0)), 2, '.', '');
        $total = bcadd($amount, $taxAmount, 2);

        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new ValidationException(['amount' => 'Expense amount must be greater than zero.']);
        }

        $pdo = Database::connection();
        $catStmt = $pdo->prepare("SELECT * FROM expense_categories WHERE id = :id AND business_id = :bid LIMIT 1");
        $catStmt->execute(['id' => $catId, 'bid' => $businessId]);
        $cat = $catStmt->fetch();
        if (!$cat) {
            throw new ValidationException(['expense_category_id' => 'Expense category not found.']);
        }

        $paymentMode = $payload['payment_mode'] ?? 'cash';
        $payAccCode = $this->accounting->paymentAccountCode($paymentMode);
        $payAccId = $this->accounting->accountIdByCode($businessId, $payAccCode);
        $expenseDate = $payload['expense_date'] ?? date('Y-m-d');
        $payee = trim((string) ($payload['payee_name'] ?? 'Expense Payee'));

        return Database::transaction(function (PDO $pdo) use ($businessId, $catId, $cat, $amount, $taxAmount, $total, $paymentMode, $payAccId, $expenseDate, $payee, $payload): int {
            $seq = SequenceService::nextNumber($businessId, 'expense');

            $pdo->prepare("
                INSERT INTO expenses (
                    business_id, financial_year_id, expense_category_id, expense_number, expense_date,
                    payee_name, payment_mode, amount, tax_amount, total_amount, is_recurring, recurrence_interval,
                    notes, status, created_by
                ) VALUES (
                    :bid, :fyid, :ecid, :enum, :edate, :payee, :pmode, :amt, :tax, :tot, :rec, :rint, :notes, 'posted', :uid
                )
            ")->execute([
                'bid' => $businessId,
                'fyid' => $seq['financial_year_id'],
                'ecid' => $catId,
                'enum' => $seq['number'],
                'edate' => $expenseDate,
                'payee' => $payee,
                'pmode' => $paymentMode,
                'amt' => $amount,
                'tax' => $taxAmount,
                'tot' => $total,
                'rec' => !empty($payload['is_recurring']) ? 1 : 0,
                'rint' => !empty($payload['is_recurring']) ? ($payload['recurrence_interval'] ?? 'monthly') : null,
                'notes' => $payload['notes'] ?? null,
                'uid' => Auth::id(),
            ]);
            $expenseId = (int) $pdo->lastInsertId();

            $lines = [
                ['account_id' => (int) $cat['account_id'], 'debit' => $amount, 'credit' => '0.00', 'line_narration' => "{$cat['name']} - {$payee}"],
            ];
            if (bccomp($taxAmount, '0.00', 2) > 0) {
                $halfTax = bcdiv($taxAmount, '2', 2);
                $otherHalf = bcsub($taxAmount, $halfTax, 2);
                $lines[] = ['account_id' => $this->accounting->accountIdByCode($businessId, AccountingService::ACC_INPUT_CGST), 'debit' => $halfTax, 'credit' => '0.00', 'line_narration' => "Input GST on {$seq['number']}"];
                $lines[] = ['account_id' => $this->accounting->accountIdByCode($businessId, AccountingService::ACC_INPUT_SGST), 'debit' => $otherHalf, 'credit' => '0.00', 'line_narration' => "Input GST on {$seq['number']}"];
            }
            $lines[] = ['account_id' => $payAccId, 'debit' => '0.00', 'credit' => $total, 'line_narration' => "Paid to {$payee} ({$seq['number']})"];

            $voucherId = $this->accounting->postVoucher($businessId, [
                'voucher_type' => 'payment',
                'voucher_date' => $expenseDate,
                'reference_type' => 'expense',
                'reference_id' => $expenseId,
                'narration' => "Expense {$seq['number']}: {$cat['name']} ({$payee})",
                'lines' => $lines,
            ]);

            $pdo->prepare("UPDATE expenses SET voucher_id = :vid WHERE id = :id")->execute(['vid' => $voucherId, 'id' => $expenseId]);
            AuditService::log('accounting', 'expense_posted', "Recorded expense {$seq['number']} of ₹{$total}", 'expense', $expenseId);

            return $expenseId;
        });
    }
}
