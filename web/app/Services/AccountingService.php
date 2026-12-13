<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;
use PDO;

/**
 * Genuine Double-Entry Accounting Engine.
 * Enforces Total Debit === Total Credit on every voucher, immutable journal entries,
 * reversal entries for corrections, and automatic cash/bank & tax ledger updates.
 */
final class AccountingService
{
    public const ACC_CASH = '1010';
    public const ACC_BANK = '1020';
    public const ACC_AR = '1100';
    public const ACC_INVENTORY = '1200';
    public const ACC_FIXED_ASSETS = '1300';
    public const ACC_INPUT_CGST = '1410';
    public const ACC_INPUT_SGST = '1420';
    public const ACC_INPUT_IGST = '1430';
    public const ACC_AP = '2010';
    public const ACC_OUTPUT_CGST = '2110';
    public const ACC_OUTPUT_SGST = '2120';
    public const ACC_OUTPUT_IGST = '2130';
    public const ACC_CAPITAL = '3010';
    public const ACC_SALES_REVENUE = '4010';
    public const ACC_OTHER_INCOME = '4020';
    public const ACC_COGS = '5010';
    public const ACC_BANK_CHARGES = '5100';
    public const ACC_DISCOUNTS = '5110';

    public function postVoucher(int $businessId, array $payload): int
    {
        $lines = $payload['lines'] ?? [];
        if (empty($lines) || !is_array($lines)) {
            throw new ValidationException(['lines' => 'At least two accounting lines are required to post a voucher.']);
        }

        $voucherType = (string) ($payload['voucher_type'] ?? 'journal');
        $voucherDate = (string) ($payload['voucher_date'] ?? date('Y-m-d'));
        $narration = trim((string) ($payload['narration'] ?? 'Accounting entry'));
        $refType = $payload['reference_type'] ?? null;
        $refId = isset($payload['reference_id']) ? (int) $payload['reference_id'] : null;

        $totalDebit = '0.00';
        $totalCredit = '0.00';
        $cleanLines = [];

        foreach ($lines as $line) {
            $accId = (int) ($line['account_id'] ?? 0);
            $debit = number_format(max(0, (float) ($line['debit'] ?? 0)), 2, '.', '');
            $credit = number_format(max(0, (float) ($line['credit'] ?? 0)), 2, '.', '');

            if ($accId <= 0 || (bccomp($debit, '0.00', 2) === 0 && bccomp($credit, '0.00', 2) === 0)) {
                continue;
            }
            if (bccomp($debit, '0.00', 2) > 0 && bccomp($credit, '0.00', 2) > 0) {
                throw new ValidationException(['lines' => 'A single voucher line cannot have both Debit and Credit greater than zero.']);
            }

            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);
            $cleanLines[] = [
                'account_id' => $accId,
                'debit' => $debit,
                'credit' => $credit,
                'party_type' => $line['party_type'] ?? null,
                'party_id' => isset($line['party_id']) ? (int) $line['party_id'] : null,
                'line_narration' => $line['line_narration'] ?? $narration,
            ];
        }

        if (count($cleanLines) < 2) {
            throw new ValidationException(['lines' => 'A double-entry voucher requires at least 2 valid lines.']);
        }
        if (bccomp($totalDebit, '0.00', 2) <= 0 || bccomp($totalDebit, $totalCredit, 2) !== 0) {
            throw new ValidationException([
                'balance' => "Unbalanced voucher rejected: Total Debit (₹{$totalDebit}) must equal Total Credit (₹{$totalCredit}).",
            ]);
        }

        return Database::transaction(function (PDO $pdo) use (
            $businessId, $voucherType, $voucherDate, $narration, $refType, $refId, $totalDebit, $totalCredit, $cleanLines, $payload
        ): int {
            $seqType = match ($voucherType) {
                'sales' => 'sales_voucher',
                'purchase' => 'purchase_voucher',
                'receipt' => 'receipt',
                'payment' => 'payment',
                'contra' => 'contra',
                'debit_note' => 'debit_note',
                'credit_note' => 'credit_note',
                default => 'journal',
            };
            $seq = SequenceService::nextNumber($businessId, $seqType);
            $voucherNum = $payload['voucher_number'] ?? ($seqType === 'sales_voucher' || $seqType === 'purchase_voucher' || $seqType === 'journal' || $seqType === 'contra'
                ? $seq['number']
                : 'VCH-' . strtoupper(substr($voucherType, 0, 2)) . '/' . strtoupper(bin2hex(random_bytes(3))) . '-' . substr($seq['number'], -4));

            $pdo->prepare("
                INSERT INTO vouchers (
                    business_id, financial_year_id, voucher_type, voucher_number, voucher_date,
                    reference_type, reference_id, narration, total_debit, total_credit, status, created_by
                ) VALUES (
                    :bid, :fyid, :vtype, :vnum, :vdate, :rtype, :rid, :narr, :tdr, :tcr, 'posted', :uid
                )
            ")->execute([
                'bid' => $businessId,
                'fyid' => $seq['financial_year_id'],
                'vtype' => $voucherType,
                'vnum' => $voucherNum,
                'vdate' => $voucherDate,
                'rtype' => $refType,
                'rid' => $refId,
                'narr' => $narration,
                'tdr' => $totalDebit,
                'tcr' => $totalCredit,
                'uid' => Auth::id(),
            ]);
            $voucherId = (int) $pdo->lastInsertId();

            $insVl = $pdo->prepare("
                INSERT INTO voucher_lines (voucher_id, account_id, debit, credit, party_type, party_id, line_narration)
                VALUES (:vid, :aid, :dr, :cr, :ptype, :pid, :narr)
            ");
            $insJe = $pdo->prepare("
                INSERT INTO journal_entries (business_id, financial_year_id, voucher_id, account_id, entry_date, debit, credit, party_type, party_id, description)
                VALUES (:bid, :fyid, :vid, :aid, :edate, :dr, :cr, :ptype, :pid, :desc)
            ");

            $cashAccId = $this->accountIdByCode($businessId, self::ACC_CASH);
            $bankAccId = $this->accountIdByCode($businessId, self::ACC_BANK);

            foreach ($cleanLines as $cl) {
                $insVl->execute([
                    'vid' => $voucherId,
                    'aid' => $cl['account_id'],
                    'dr' => $cl['debit'],
                    'cr' => $cl['credit'],
                    'ptype' => $cl['party_type'],
                    'pid' => $cl['party_id'],
                    'narr' => $cl['line_narration'],
                ]);
                $insJe->execute([
                    'bid' => $businessId,
                    'fyid' => $seq['financial_year_id'],
                    'vid' => $voucherId,
                    'aid' => $cl['account_id'],
                    'edate' => $voucherDate,
                    'dr' => $cl['debit'],
                    'cr' => $cl['credit'],
                    'ptype' => $cl['party_type'],
                    'pid' => $cl['party_id'],
                    'desc' => $cl['line_narration'],
                ]);

                // Sync cash_accounts & bank_accounts balances atomically
                $netDelta = bcsub($cl['debit'], $cl['credit'], 2);
                if ($cl['account_id'] === $cashAccId && bccomp($netDelta, '0.00', 2) !== 0) {
                    $cashAccountId = !empty($payload['cash_account_id']) ? (int) $payload['cash_account_id'] : null;
                    $this->adjustCashAccount($pdo, $businessId, $cashAccountId, $netDelta);
                }
                if ($cl['account_id'] === $bankAccId && bccomp($netDelta, '0.00', 2) !== 0) {
                    $bankAccountId = !empty($payload['bank_account_id']) ? (int) $payload['bank_account_id'] : null;
                    $this->adjustBankAccount($pdo, $businessId, $bankAccountId, $voucherId, $voucherDate, $netDelta, $cl['line_narration'], $payload['bank_txn_type'] ?? null, $payload['reference_no'] ?? null);
                }
            }

            return $voucherId;
        });
    }

    public function reverseVoucher(int $businessId, int $voucherId, string $reason = 'Reversal entry'): int
    {
        return Database::transaction(function (PDO $pdo) use ($businessId, $voucherId, $reason): int {
            $stmt = $pdo->prepare("SELECT * FROM vouchers WHERE id = :id AND business_id = :bid FOR UPDATE");
            $stmt->execute(['id' => $voucherId, 'bid' => $businessId]);
            $v = $stmt->fetch();
            if (!$v) {
                throw new ValidationException(['voucher' => 'Voucher not found.']);
            }
            if ($v['status'] === 'reversed') {
                throw new ValidationException(['voucher' => 'Voucher is already reversed.']);
            }

            $lStmt = $pdo->prepare("SELECT * FROM voucher_lines WHERE voucher_id = :vid");
            $lStmt->execute(['vid' => $voucherId]);
            $revLines = [];
            foreach ($lStmt->fetchAll() as $line) {
                $revLines[] = [
                    'account_id' => (int) $line['account_id'],
                    'debit' => $line['credit'],
                    'credit' => $line['debit'],
                    'party_type' => $line['party_type'],
                    'party_id' => $line['party_id'],
                    'line_narration' => "REVERSAL of {$v['voucher_number']}: {$reason}",
                ];
            }

            $revId = $this->postVoucher($businessId, [
                'voucher_type' => $v['voucher_type'],
                'voucher_date' => date('Y-m-d'),
                'reference_type' => $v['reference_type'] ? $v['reference_type'] . '_reversal' : 'voucher_reversal',
                'reference_id' => $voucherId,
                'narration' => "Reversal of {$v['voucher_number']}: {$reason}",
                'lines' => $revLines,
            ]);

            $pdo->prepare("UPDATE vouchers SET status = 'reversed', reversed_voucher_id = :rev WHERE id = :id")
                ->execute(['id' => $voucherId, 'rev' => $revId]);

            return $revId;
        });
    }

    public function reverseBySource(int $businessId, string $referenceType, int $referenceId, string $reason): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            SELECT id FROM vouchers
            WHERE business_id = :bid AND reference_type = :rtype AND reference_id = :rid AND status = 'posted'
        ");
        $stmt->execute(['bid' => $businessId, 'rtype' => $referenceType, 'rid' => $referenceId]);
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $vid) {
            $this->reverseVoucher($businessId, (int) $vid, $reason);
        }
    }

    public function recordTaxTransaction(int $businessId, ?int $voucherId, string $sourceType, int $sourceId, string $txnDate, string $direction, string $cgst, string $sgst, string $igst, string $taxable): void
    {
        $pdo = Database::connection();
        $ins = $pdo->prepare("
            INSERT INTO tax_transactions (business_id, voucher_id, source_type, source_id, txn_date, tax_direction, tax_component, taxable_amount, tax_amount)
            VALUES (:bid, :vid, :stype, :sid, :tdate, :dir, :comp, :taxable, :tax)
        ");

        foreach (['cgst' => $cgst, 'sgst' => $sgst, 'igst' => $igst] as $comp => $amt) {
            if (bccomp($amt, '0.00', 2) > 0) {
                $ins->execute([
                    'bid' => $businessId,
                    'vid' => $voucherId,
                    'stype' => $sourceType,
                    'sid' => $sourceId,
                    'tdate' => $txnDate,
                    'dir' => $direction,
                    'comp' => $comp,
                    'taxable' => $taxable,
                    'tax' => $amt,
                ]);
            }
        }
    }

    public function accountIdByCode(int $businessId, string $code): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT id FROM accounts WHERE business_id = :bid AND code = :code LIMIT 1");
        $stmt->execute(['bid' => $businessId, 'code' => $code]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new \RuntimeException("System GL Account code {$code} not found.");
        }
        return (int) $id;
    }

    public function paymentAccountCode(string $mode): string
    {
        return strtolower($mode) === 'cash' ? self::ACC_CASH : self::ACC_BANK;
    }

    private function adjustCashAccount(PDO $pdo, int $businessId, ?int $cashAccountId, string $delta): void
    {
        if ($cashAccountId === null) {
            $stmt = $pdo->prepare("SELECT id FROM cash_accounts WHERE business_id = :bid AND is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1");
            $stmt->execute(['bid' => $businessId]);
            $cashAccountId = (int) $stmt->fetchColumn();
        }
        if ($cashAccountId > 0) {
            $pdo->prepare("UPDATE cash_accounts SET current_balance = current_balance + :delta WHERE id = :id")
                ->execute(['id' => $cashAccountId, 'delta' => $delta]);
        }
    }

    private function adjustBankAccount(PDO $pdo, int $businessId, ?int $bankAccountId, int $voucherId, string $date, string $delta, string $desc, ?string $txnType = null, ?string $refNo = null): void
    {
        if ($bankAccountId === null) {
            $stmt = $pdo->prepare("SELECT id FROM bank_accounts WHERE business_id = :bid AND is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1");
            $stmt->execute(['bid' => $businessId]);
            $bankAccountId = (int) $stmt->fetchColumn();
        }
        if ($bankAccountId > 0) {
            $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance + :delta WHERE id = :id")
                ->execute(['id' => $bankAccountId, 'delta' => $delta]);

            $isIn = bccomp($delta, '0.00', 2) > 0;
            $type = $txnType ?? ($isIn ? 'receipt' : 'payment');
            $absAmt = ltrim($delta, '+-');
            $pdo->prepare("
                INSERT INTO bank_transactions (business_id, bank_account_id, voucher_id, txn_date, txn_type, amount, reference_no, description)
                VALUES (:bid, :baid, :vid, :tdate, :ttype, :amt, :ref, :descr)
            ")->execute([
                'bid' => $businessId,
                'baid' => $bankAccountId,
                'vid' => $voucherId,
                'tdate' => $date,
                'ttype' => $type,
                'amt' => $absAmt,
                'ref' => $refNo,
                'descr' => $desc,
            ]);
        }
    }
}
