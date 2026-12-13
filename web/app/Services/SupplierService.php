<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;
use App\Models\Supplier;
use PDO;

final class SupplierService
{
    private Supplier $suppliers;

    public function __construct()
    {
        $this->suppliers = new Supplier();
    }

    public function recordPayment(int $businessId, int $supplierId, array $payload): int
    {
        $supplier = $this->suppliers->find($supplierId);
        if ($supplier === null || (int) $supplier['business_id'] !== $businessId) {
            throw new ValidationException(['supplier_id' => 'Supplier not found.']);
        }

        $amount = number_format((float) $payload['amount'], 2, '.', '');
        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new ValidationException(['amount' => 'Payment amount must be greater than zero.']);
        }

        $purchaseId = !empty($payload['purchase_id']) ? (int) $payload['purchase_id'] : null;

        return Database::transaction(function (PDO $pdo) use ($businessId, $supplierId, $purchaseId, $amount, $payload, $supplier): int {
            $seq = SequenceService::nextNumber($businessId, 'payment');

            $stmt = $pdo->prepare("
                INSERT INTO purchase_payments (
                    business_id, supplier_id, purchase_id, payment_number, payment_date,
                    payment_mode, reference_no, amount, notes, status, created_by
                ) VALUES (
                    :bid, :sid, :pid, :pnum, :pdate, :pmode, :ref, :amt, :notes, 'posted', :uid
                )
            ");
            $stmt->execute([
                'bid' => $businessId,
                'sid' => $supplierId,
                'pid' => $purchaseId,
                'pnum' => $seq['number'],
                'pdate' => $payload['payment_date'] ?? date('Y-m-d'),
                'pmode' => $payload['payment_mode'] ?? 'cash',
                'ref' => $payload['reference_no'] ?? null,
                'amt' => $amount,
                'notes' => $payload['notes'] ?? null,
                'uid' => Auth::id(),
            ]);
            $paymentId = (int) $pdo->lastInsertId();

            if ($purchaseId !== null) {
                $pStmt = $pdo->prepare("SELECT * FROM purchases WHERE id = :id AND supplier_id = :sid FOR UPDATE");
                $pStmt->execute(['id' => $purchaseId, 'sid' => $supplierId]);
                $pur = $pStmt->fetch();
                if ($pur) {
                    $newPaid = bcadd(number_format((float) $pur['paid_amount'], 2, '.', ''), $amount, 2);
                    $netBill = bcsub(number_format((float) $pur['grand_total'], 2, '.', ''), number_format((float) $pur['returned_amount'], 2, '.', ''), 2);
                    $newDue = bcsub($netBill, $newPaid, 2);
                    if (bccomp($newDue, '0.00', 2) < 0) {
                        $newDue = '0.00';
                    }
                    $payStatus = bccomp($newDue, '0.00', 2) === 0 ? 'paid' : 'partial';

                    $pdo->prepare("UPDATE purchases SET paid_amount = :paid, balance_due = :due, payment_status = :pst WHERE id = :id")
                        ->execute(['id' => $purchaseId, 'paid' => $newPaid, 'due' => $newDue, 'pst' => $payStatus]);
                }
            }

            $acc = new AccountingService();
            $payCode = $acc->paymentAccountCode((string) ($payload['payment_mode'] ?? 'cash'));
            $acc->postVoucher($businessId, [
                'voucher_type' => 'payment',
                'voucher_date' => $payload['payment_date'] ?? date('Y-m-d'),
                'reference_type' => 'purchase_payment',
                'reference_id' => $paymentId,
                'reference_no' => $payload['reference_no'] ?? null,
                'narration' => "Supplier Payment {$seq['number']} to {$supplier['name']}",
                'lines' => [
                    ['account_id' => $acc->accountIdByCode($businessId, AccountingService::ACC_AP), 'debit' => $amount, 'credit' => '0.00', 'party_type' => 'supplier', 'party_id' => $supplierId],
                    ['account_id' => $acc->accountIdByCode($businessId, $payCode), 'debit' => '0.00', 'credit' => $amount, 'party_type' => 'supplier', 'party_id' => $supplierId],
                ],
            ]);

            AuditService::log(
                'purchases',
                'supplier_payment_posted',
                "Paid ₹{$amount} to {$supplier['name']} ({$seq['number']})",
                'purchase_payment',
                $paymentId
            );

            return $paymentId;
        });
    }
}
