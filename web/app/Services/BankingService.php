<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;
use PDO;

final class BankingService
{
    private AccountingService $accounting;

    public function __construct()
    {
        $this->accounting = new AccountingService();
    }

    public function listCashAccounts(int $businessId): array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM cash_accounts WHERE business_id = :bid ORDER BY is_default DESC, id ASC");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    public function listBankAccounts(int $businessId): array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM bank_accounts WHERE business_id = :bid ORDER BY is_default DESC, id ASC");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    public function listBankTransactions(int $businessId, ?int $bankAccountId = null): array
    {
        $sql = "
            SELECT bt.*, ba.bank_name, ba.account_number, v.voucher_number
            FROM bank_transactions bt
            INNER JOIN bank_accounts ba ON ba.id = bt.bank_account_id
            LEFT JOIN vouchers v ON v.id = bt.voucher_id
            WHERE bt.business_id = :bid
        ";
        $params = ['bid' => $businessId];
        if ($bankAccountId !== null) {
            $sql .= " AND bt.bank_account_id = :baid";
            $params['baid'] = $bankAccountId;
        }
        $sql .= " ORDER BY bt.txn_date DESC, bt.id DESC LIMIT 100";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function createBankAccount(int $businessId, array $data): int
    {
        $bankGlId = $this->accounting->accountIdByCode($businessId, AccountingService::ACC_BANK);
        $stmt = Database::connection()->prepare("
            INSERT INTO bank_accounts (business_id, account_id, bank_name, account_name, account_number, ifsc_code, branch, opening_balance, current_balance)
            VALUES (:bid, :aid, :bname, :aname, :anum, :ifsc, :branch, 0.00, 0.00)
        ");
        $stmt->execute([
            'bid' => $businessId,
            'aid' => $bankGlId,
            'bname' => trim($data['bank_name']),
            'aname' => trim($data['account_name']),
            'anum' => trim($data['account_number']),
            'ifsc' => strtoupper(trim((string) ($data['ifsc_code'] ?? ''))),
            'branch' => trim((string) ($data['branch'] ?? '')),
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function postContra(int $businessId, array $payload): int
    {
        $type = $payload['contra_type'] ?? 'deposit'; // deposit (Cash->Bank) or withdrawal (Bank->Cash)
        $amount = number_format((float) ($payload['amount'] ?? 0), 2, '.', '');
        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new ValidationException(['amount' => 'Transfer amount must be greater than zero.']);
        }

        $cashGl = $this->accounting->accountIdByCode($businessId, AccountingService::ACC_CASH);
        $bankGl = $this->accounting->accountIdByCode($businessId, AccountingService::ACC_BANK);
        $date = $payload['txn_date'] ?? date('Y-m-d');
        $note = trim((string) ($payload['description'] ?? ($type === 'deposit' ? 'Cash deposited to Bank' : 'Cash withdrawn from Bank')));

        $lines = $type === 'deposit'
            ? [
                ['account_id' => $bankGl, 'debit' => $amount, 'credit' => '0.00', 'line_narration' => $note],
                ['account_id' => $cashGl, 'debit' => '0.00', 'credit' => $amount, 'line_narration' => $note],
            ]
            : [
                ['account_id' => $cashGl, 'debit' => $amount, 'credit' => '0.00', 'line_narration' => $note],
                ['account_id' => $bankGl, 'debit' => '0.00', 'credit' => $amount, 'line_narration' => $note],
            ];

        $voucherId = $this->accounting->postVoucher($businessId, [
            'voucher_type' => 'contra',
            'voucher_date' => $date,
            'reference_type' => 'contra',
            'narration' => $note,
            'cash_account_id' => !empty($payload['cash_account_id']) ? (int) $payload['cash_account_id'] : null,
            'bank_account_id' => !empty($payload['bank_account_id']) ? (int) $payload['bank_account_id'] : null,
            'bank_txn_type' => $type === 'deposit' ? 'deposit' : 'withdrawal',
            'reference_no' => $payload['reference_no'] ?? null,
            'lines' => $lines,
        ]);

        AuditService::log('banking', 'contra_posted', "{$note} (₹{$amount})", 'voucher', $voucherId);
        return $voucherId;
    }

    public function postBankCharge(int $businessId, int $bankAccountId, string $amount, string $date, string $description): int
    {
        $amt = number_format((float) $amount, 2, '.', '');
        if (bccomp($amt, '0.00', 2) <= 0) {
            throw new ValidationException(['amount' => 'Bank charge amount must be greater than zero.']);
        }

        $chargesGl = $this->accounting->accountIdByCode($businessId, AccountingService::ACC_BANK_CHARGES);
        $bankGl = $this->accounting->accountIdByCode($businessId, AccountingService::ACC_BANK);

        return $this->accounting->postVoucher($businessId, [
            'voucher_type' => 'payment',
            'voucher_date' => $date,
            'reference_type' => 'bank_charge',
            'narration' => $description ?: 'Bank service charges',
            'bank_account_id' => $bankAccountId,
            'bank_txn_type' => 'charge',
            'lines' => [
                ['account_id' => $chargesGl, 'debit' => $amt, 'credit' => '0.00', 'line_narration' => $description],
                ['account_id' => $bankGl, 'debit' => '0.00', 'credit' => $amt, 'line_narration' => $description],
            ],
        ]);
    }

    public function toggleReconcile(int $businessId, int $txnId): void
    {
        $pdo = Database::connection();
        $pdo->prepare("
            UPDATE bank_transactions
            SET is_reconciled = IF(is_reconciled = 1, 0, 1),
                reconciled_at = IF(is_reconciled = 0, NOW(), NULL)
            WHERE id = :id AND business_id = :bid
        ")->execute(['id' => $txnId, 'bid' => $businessId]);
    }

    public function getDailyCashSummary(int $businessId, string $date): array
    {
        $pdo = Database::connection();
        $cashGl = $this->accounting->accountIdByCode($businessId, AccountingService::ACC_CASH);
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(debit), 0.00) AS total_in, COALESCE(SUM(credit), 0.00) AS total_out
            FROM journal_entries
            WHERE business_id = :bid AND account_id = :aid AND entry_date = :d
        ");
        $stmt->execute(['bid' => $businessId, 'aid' => $cashGl, 'd' => $date]);
        $today = $stmt->fetch();

        $balStmt = $pdo->prepare("SELECT COALESCE(SUM(current_balance), 0.00) FROM cash_accounts WHERE business_id = :bid AND is_active = 1");
        $balStmt->execute(['bid' => $businessId]);
        $closing = (string) $balStmt->fetchColumn();

        return [
            'date' => $date,
            'today_in' => $today['total_in'] ?? '0.00',
            'today_out' => $today['total_out'] ?? '0.00',
            'closing_balance' => $closing,
        ];
    }
}
