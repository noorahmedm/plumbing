<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;
use App\Core\View;
use App\Models\Business;
use App\Models\Customer;
use PDO;

/**
 * Customer Khata, Payment Receipts, Invoice Allocations, Credit Limits & Overdue Service.
 */
final class KhataService
{
    private Customer $customers;

    public function __construct()
    {
        $this->customers = new Customer();
    }

    public function recordReceipt(int $businessId, int $customerId, array $payload): int
    {
        $clientUuid = !empty($payload['client_uuid']) ? trim((string) $payload['client_uuid']) : null;
        if ($clientUuid !== null) {
            $pdo = Database::connection();
            $dup = $pdo->prepare("SELECT id FROM payment_receipts WHERE business_id = :bid AND client_uuid = :cuuid LIMIT 1");
            $dup->execute(['bid' => $businessId, 'cuuid' => $clientUuid]);
            $existing = $dup->fetchColumn();
            if ($existing !== false) {
                return (int) $existing;
            }
        }

        $customer = $this->customers->find($customerId);
        if ($customer === null || (int) $customer['business_id'] !== $businessId) {
            throw new ValidationException(['customer_id' => 'Customer not found.']);
        }

        $amount = number_format((float) ($payload['amount'] ?? 0), 2, '.', '');
        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new ValidationException(['amount' => 'Receipt amount must be greater than zero.']);
        }

        return Database::transaction(function (PDO $pdo) use ($businessId, $customerId, $customer, $payload, $amount, $clientUuid): int {
            $seq = SequenceService::nextNumber($businessId, 'receipt');

            $pdo->prepare("
                INSERT INTO payment_receipts (
                    business_id, financial_year_id, customer_id, receipt_number, client_uuid,
                    receipt_date, payment_mode, reference_no, amount, allocated_amount, unallocated_advance,
                    notes, status, created_by
                ) VALUES (
                    :bid, :fyid, :cid, :rnum, :cuuid,
                    :rdate, :pmode, :ref, :amt, 0.00, :adv, :notes, 'posted', :uid
                )
            ")->execute([
                'bid' => $businessId,
                'fyid' => $seq['financial_year_id'],
                'cid' => $customerId,
                'rnum' => $seq['number'],
                'cuuid' => $clientUuid,
                'rdate' => $payload['receipt_date'] ?? date('Y-m-d'),
                'pmode' => $payload['payment_mode'] ?? 'cash',
                'ref' => $payload['reference_no'] ?? null,
                'amt' => $amount,
                'adv' => $amount,
                'notes' => $payload['notes'] ?? null,
                'uid' => Auth::id(),
            ]);
            $receiptId = (int) $pdo->lastInsertId();

            $remainingToAllocate = $amount;
            $allocatedTotal = '0.00';

            // Explicit invoice allocation if sale_id provided, otherwise FIFO across open invoices
            $targetSaleId = !empty($payload['sale_id']) ? (int) $payload['sale_id'] : null;
            if ($targetSaleId !== null) {
                $stmt = $pdo->prepare("
                    SELECT * FROM sales
                    WHERE id = :sid AND business_id = :bid AND customer_id = :cid AND status = 'posted' AND balance_due > 0
                    FOR UPDATE
                ");
                $stmt->execute(['sid' => $targetSaleId, 'bid' => $businessId, 'cid' => $customerId]);
                $openInvoices = $stmt->fetchAll();
            } else {
                $stmt = $pdo->prepare("
                    SELECT * FROM sales
                    WHERE business_id = :bid AND customer_id = :cid AND status = 'posted' AND balance_due > 0
                    ORDER BY invoice_date ASC, id ASC
                    FOR UPDATE
                ");
                $stmt->execute(['bid' => $businessId, 'cid' => $customerId]);
                $openInvoices = $stmt->fetchAll();
            }

            $insAlloc = $pdo->prepare("INSERT INTO receipt_allocations (receipt_id, sale_id, allocated_amount) VALUES (:rid, :sid, :amt)");
            $updSale = $pdo->prepare("UPDATE sales SET paid_amount = :paid, balance_due = :due, payment_status = :pst WHERE id = :id");

            foreach ($openInvoices as $inv) {
                if (bccomp($remainingToAllocate, '0.00', 2) <= 0) {
                    break;
                }
                $invDue = number_format((float) $inv['balance_due'], 2, '.', '');
                $alloc = bccomp($remainingToAllocate, $invDue, 2) >= 0 ? $invDue : $remainingToAllocate;

                if (bccomp($alloc, '0.00', 2) > 0) {
                    $insAlloc->execute(['rid' => $receiptId, 'sid' => $inv['id'], 'amt' => $alloc]);
                    $newPaid = bcadd(number_format((float) $inv['paid_amount'], 2, '.', ''), $alloc, 2);
                    $newDue = bcsub($invDue, $alloc, 2);
                    $payStatus = bccomp($newDue, '0.00', 2) === 0 ? 'paid' : 'partial';

                    $updSale->execute(['id' => $inv['id'], 'paid' => $newPaid, 'due' => $newDue, 'pst' => $payStatus]);

                    $remainingToAllocate = bcsub($remainingToAllocate, $alloc, 2);
                    $allocatedTotal = bcadd($allocatedTotal, $alloc, 2);
                }
            }

            $pdo->prepare("UPDATE payment_receipts SET allocated_amount = :alloc, unallocated_advance = :adv WHERE id = :id")
                ->execute(['id' => $receiptId, 'alloc' => $allocatedTotal, 'adv' => $remainingToAllocate]);

            $acc = new AccountingService();
            $payCode = $acc->paymentAccountCode((string) ($payload['payment_mode'] ?? 'cash'));
            $acc->postVoucher($businessId, [
                'voucher_type' => 'receipt',
                'voucher_date' => $payload['receipt_date'] ?? date('Y-m-d'),
                'reference_type' => 'payment_receipt',
                'reference_id' => $receiptId,
                'reference_no' => $payload['reference_no'] ?? null,
                'narration' => "Khata Receipt {$seq['number']} from {$customer['name']}",
                'lines' => [
                    ['account_id' => $acc->accountIdByCode($businessId, $payCode), 'debit' => $amount, 'credit' => '0.00', 'party_type' => 'customer', 'party_id' => $customerId],
                    ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_AR), 'debit' => '0.00', 'credit' => $amount, 'party_type' => 'customer', 'party_id' => $customerId],
                ],
            ]);

            AuditService::log(
                'khata',
                'receipt_posted',
                "Collected ₹{$amount} from {$customer['name']} ({$seq['number']})",
                'payment_receipt',
                $receiptId
            );

            return $receiptId;
        });
    }

    public function reverseReceipt(int $businessId, int $receiptId, string $reason = 'Reversed by user'): void
    {
        Database::transaction(function (PDO $pdo) use ($businessId, $receiptId, $reason): void {
            $stmt = $pdo->prepare("SELECT * FROM payment_receipts WHERE id = :id AND business_id = :bid FOR UPDATE");
            $stmt->execute(['id' => $receiptId, 'bid' => $businessId]);
            $rct = $stmt->fetch();
            if (!$rct) {
                throw new ValidationException(['receipt' => 'Receipt not found.']);
            }
            if ($rct['status'] === 'reversed') {
                throw new ValidationException(['receipt' => 'Receipt is already reversed.']);
            }

            $allocs = $pdo->prepare("SELECT * FROM receipt_allocations WHERE receipt_id = :rid");
            $allocs->execute(['rid' => $receiptId]);
            foreach ($allocs->fetchAll() as $a) {
                $sStmt = $pdo->prepare("SELECT * FROM sales WHERE id = :sid FOR UPDATE");
                $sStmt->execute(['sid' => $a['sale_id']]);
                $sale = $sStmt->fetch();
                if ($sale) {
                    $newPaid = bcsub(number_format((float) $sale['paid_amount'], 2, '.', ''), number_format((float) $a['allocated_amount'], 2, '.', ''), 2);
                    if (bccomp($newPaid, '0.00', 2) < 0) {
                        $newPaid = '0.00';
                    }
                    $netInv = bcsub(number_format((float) $sale['grand_total'], 2, '.', ''), number_format((float) $sale['returned_amount'], 2, '.', ''), 2);
                    $newDue = bcsub($netInv, $newPaid, 2);
                    $pst = bccomp($newDue, '0.00', 2) === 0 ? 'paid' : (bccomp($newPaid, '0.00', 2) > 0 ? 'partial' : 'unpaid');
                    $pdo->prepare("UPDATE sales SET paid_amount = :paid, balance_due = :due, payment_status = :pst WHERE id = :id")
                        ->execute(['id' => $sale['id'], 'paid' => $newPaid, 'due' => $newDue, 'pst' => $pst]);
                }
            }

            $pdo->prepare("UPDATE payment_receipts SET status = 'reversed', reversed_at = NOW(), reversed_by = :uid, notes = CONCAT(COALESCE(notes,''), ' | REVERSED: ', :reason) WHERE id = :id")
                ->execute(['id' => $receiptId, 'uid' => Auth::id(), 'reason' => $reason]);

            (new AccountingService())->reverseBySource($businessId, 'payment_receipt', $receiptId, $reason);

            AuditService::log('khata', 'receipt_reversed', "Reversed receipt {$rct['receipt_number']}: {$reason}", 'payment_receipt', $receiptId);
        });
    }

    public function recordAdjustment(int $businessId, int $customerId, array $payload): int
    {
        $customer = $this->customers->find($customerId);
        if ($customer === null || (int) $customer['business_id'] !== $businessId) {
            throw new ValidationException(['customer_id' => 'Customer not found.']);
        }

        $type = ($payload['adjustment_type'] ?? '') === 'credit' ? 'credit' : 'debit';
        $amount = number_format((float) ($payload['amount'] ?? 0), 2, '.', '');
        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new ValidationException(['amount' => 'Adjustment amount must be greater than zero.']);
        }

        $num = 'ADJ-C/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3)));
        return Database::transaction(function (PDO $pdo) use ($businessId, $customerId, $customer, $type, $amount, $num, $payload): int {
            $pdo->prepare("
                INSERT INTO customer_adjustments (business_id, customer_id, adjustment_number, adjustment_date, adjustment_type, amount, reason, status, created_by)
                VALUES (:bid, :cid, :num, :adate, :atype, :amt, :reason, 'posted', :uid)
            ")->execute([
                'bid' => $businessId,
                'cid' => $customerId,
                'num' => $num,
                'adate' => $payload['adjustment_date'] ?? date('Y-m-d'),
                'atype' => $type,
                'amt' => $amount,
                'reason' => trim((string) ($payload['reason'] ?? 'Khata adjustment')),
                'uid' => Auth::id(),
            ]);
            $id = (int) $pdo->lastInsertId();

            $acc = new AccountingService();
            $arId = $acc->accountIdByCode($businessId, AccountingService::ACC_AR);
            $lines = $type === 'debit'
                ? [
                    ['account_id' => $arId, 'debit' => $amount, 'credit' => '0.00', 'party_type' => 'customer', 'party_id' => $customerId],
                    ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_OTHER_INCOME), 'debit' => '0.00', 'credit' => $amount],
                ]
                : [
                    ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_DISCOUNTS), 'debit' => $amount, 'credit' => '0.00'],
                    ['account_id' => $arId, 'debit' => '0.00', 'credit' => $amount, 'party_type' => 'customer', 'party_id' => $customerId],
                ];
            $acc->postVoucher($businessId, [
                'voucher_type' => 'journal',
                'voucher_date' => $payload['adjustment_date'] ?? date('Y-m-d'),
                'reference_type' => 'customer_adjustment',
                'reference_id' => $id,
                'narration' => "Customer {$type} adjustment {$num} ({$customer['name']})",
                'lines' => $lines,
            ]);

            AuditService::log('khata', 'customer_adjustment', "Posted {$type} adjustment {$num} of ₹{$amount} for {$customer['name']}", 'customer_adjustment', $id);
            return $id;
        });
    }

    public function updateCreditPolicy(int $businessId, int $customerId, string $creditLimit, int $creditDays): void
    {
        $customer = $this->customers->find($customerId);
        if ($customer === null || (int) $customer['business_id'] !== $businessId) {
            throw new ValidationException(['customer_id' => 'Customer not found.']);
        }
        $limit = number_format(max(0, (float) $creditLimit), 2, '.', '');
        $days = max(0, $creditDays);

        $pdo = Database::connection();
        $pdo->prepare("UPDATE customers SET credit_limit = :cl, credit_days = :cd WHERE id = :id AND business_id = :bid")
            ->execute(['id' => $customerId, 'bid' => $businessId, 'cl' => $limit, 'cd' => $days]);

        AuditService::log('khata', 'credit_policy_updated', "Updated credit limit ₹{$limit} / {$days}d for {$customer['name']}", 'customer', $customerId);
    }

    public function getKhataStatement(int $businessId, int $customerId): array
    {
        $customer = $this->customers->find($customerId);
        if ($customer === null || (int) $customer['business_id'] !== $businessId) {
            throw new ValidationException(['customer_id' => 'Customer not found.']);
        }

        $pdo = Database::connection();
        $sql = "
            SELECT 'sale' AS entry_type, s.id AS doc_id, s.invoice_date AS txn_date,
                   s.invoice_number AS doc_number, CONCAT(UPPER(s.price_tier), ' Invoice') AS ref_note,
                   s.grand_total AS debit, 0.00 AS credit, s.created_at
            FROM sales s
            WHERE s.customer_id = :cid1 AND s.status = 'posted'
            UNION ALL
            SELECT 'pos_payment' AS entry_type, sp.sale_id AS doc_id, sp.payment_date AS txn_date,
                   s.invoice_number AS doc_number, CONCAT('POS ', UPPER(sp.payment_mode)) AS ref_note,
                   0.00 AS debit, sp.amount AS credit, sp.created_at
            FROM sale_payments sp
            INNER JOIN sales s ON s.id = sp.sale_id
            WHERE sp.customer_id = :cid2 AND sp.status = 'posted' AND s.status = 'posted'
            UNION ALL
            SELECT 'receipt' AS entry_type, pr.id AS doc_id, pr.receipt_date AS txn_date,
                   pr.receipt_number AS doc_number, COALESCE(pr.reference_no, UPPER(pr.payment_mode)) AS ref_note,
                   0.00 AS debit, pr.amount AS credit, pr.created_at
            FROM payment_receipts pr
            WHERE pr.customer_id = :cid3 AND pr.status = 'posted'
            UNION ALL
            SELECT 'credit_note' AS entry_type, sr.id AS doc_id, sr.return_date AS txn_date,
                   sr.return_number AS doc_number, COALESCE(sr.reason, 'Sales Return') AS ref_note,
                   0.00 AS debit, sr.grand_total AS credit, sr.created_at
            FROM sales_returns sr
            WHERE sr.customer_id = :cid4 AND sr.status = 'posted'
            UNION ALL
            SELECT CONCAT('adj_', ca.adjustment_type) AS entry_type, ca.id AS doc_id, ca.adjustment_date AS txn_date,
                   ca.adjustment_number AS doc_number, ca.reason AS ref_note,
                   CASE WHEN ca.adjustment_type = 'debit' THEN ca.amount ELSE 0.00 END AS debit,
                   CASE WHEN ca.adjustment_type = 'credit' THEN ca.amount ELSE 0.00 END AS credit,
                   ca.created_at
            FROM customer_adjustments ca
            WHERE ca.customer_id = :cid5 AND ca.status = 'posted'
            ORDER BY txn_date ASC, created_at ASC, doc_id ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'cid1' => $customerId,
            'cid2' => $customerId,
            'cid3' => $customerId,
            'cid4' => $customerId,
            'cid5' => $customerId,
        ]);
        $entries = $stmt->fetchAll();

        $running = number_format((float) $customer['opening_balance'], 2, '.', '');
        foreach ($entries as &$e) {
            $running = bcsub(bcadd($running, number_format((float) $e['debit'], 2, '.', ''), 2), number_format((float) $e['credit'], 2, '.', ''), 2);
            $e['running_balance'] = $running;
        }
        unset($e);

        $openInvStmt = $pdo->prepare("
            SELECT id, invoice_number, invoice_date, due_date, grand_total, paid_amount, balance_due,
                   GREATEST(0, DATEDIFF(CURDATE(), COALESCE(due_date, invoice_date))) AS overdue_days
            FROM sales
            WHERE business_id = :bid AND customer_id = :cid AND status = 'posted' AND balance_due > 0
            ORDER BY invoice_date ASC, id ASC
        ");
        $openInvStmt->execute(['bid' => $businessId, 'cid' => $customerId]);

        $rctStmt = $pdo->prepare("
            SELECT * FROM payment_receipts
            WHERE business_id = :bid AND customer_id = :cid
            ORDER BY id DESC LIMIT 30
        ");
        $rctStmt->execute(['bid' => $businessId, 'cid' => $customerId]);

        $outstanding = $this->customers->getOutstandingBalance($customerId);
        $business = (new Business())->find($businessId);

        return [
            'customer' => $customer,
            'outstanding_balance' => $outstanding,
            'entries' => $entries,
            'open_invoices' => $openInvStmt->fetchAll(),
            'receipts' => $rctStmt->fetchAll(),
            'whatsapp_reminder_url' => $this->buildWhatsappReminderUrl($business['name'] ?? 'Plumbing Store', $customer, $outstanding),
        ];
    }

    public function getOverdueInvoices(int $businessId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            SELECT s.id, s.invoice_number, s.invoice_date, s.due_date, s.grand_total, s.balance_due,
                   c.id AS customer_id, c.name AS customer_name, c.phone AS customer_phone,
                   DATEDIFF(CURDATE(), COALESCE(s.due_date, s.invoice_date)) AS overdue_days
            FROM sales s
            INNER JOIN customers c ON c.id = s.customer_id
            WHERE s.business_id = :bid AND s.status = 'posted' AND s.balance_due > 0
              AND COALESCE(s.due_date, s.invoice_date) < CURDATE()
            ORDER BY overdue_days DESC, s.balance_due DESC
        ");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    private function buildWhatsappReminderUrl(string $businessName, array $customer, string $outstanding): ?string
    {
        if (bccomp($outstanding, '0.00', 2) <= 0 || empty($customer['phone'])) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', (string) $customer['phone']);
        if ($digits === null || strlen($digits) < 10) {
            return null;
        }
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }
        $msg = "Namaste {$customer['name']}, friendly payment reminder from {$businessName}. Your current Khata balance due is " . View::formatInr($outstanding) . ". Thank you!";
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($msg);
    }
}
