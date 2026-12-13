<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\FinancialYear;
use PDO;

/**
 * Thread-safe sequential document numbering service using row-level locking.
 */
final class SequenceService
{
    public static function nextNumber(int $businessId, string $documentType, ?int $financialYearId = null): array
    {
        $pdo = Database::connection();

        if ($financialYearId === null) {
            $fy = (new FinancialYear())->getCurrent($businessId);
            if ($fy === null) {
                throw new \RuntimeException('No active financial year configured.');
            }
            $financialYearId = (int) $fy['id'];
        }

        $stmt = $pdo->prepare("
            SELECT * FROM invoice_sequences
            WHERE business_id = :bid AND financial_year_id = :fyid AND document_type = :dtype
            FOR UPDATE
        ");
        $stmt->execute([
            'bid' => $businessId,
            'fyid' => $financialYearId,
            'dtype' => $documentType,
        ]);
        $seq = $stmt->fetch();

        if (!$seq) {
            $defaultPrefix = strtoupper(substr($documentType, 0, 3)) . '/' . date('y') . '-' . date('y', strtotime('+1 year')) . '/';
            $pdo->prepare("
                INSERT INTO invoice_sequences (business_id, financial_year_id, document_type, prefix, next_number, padding)
                VALUES (:bid, :fyid, :dtype, :prefix, 1, 4)
            ")->execute([
                'bid' => $businessId,
                'fyid' => $financialYearId,
                'dtype' => $documentType,
                'prefix' => $defaultPrefix,
            ]);
            $stmt->execute(['bid' => $businessId, 'fyid' => $financialYearId, 'dtype' => $documentType]);
            $seq = $stmt->fetch();
        }

        $num = (int) $seq['next_number'];
        $formatted = $seq['prefix'] . str_pad((string) $num, (int) $seq['padding'], '0', STR_PAD_LEFT);

        $pdo->prepare("UPDATE invoice_sequences SET next_number = next_number + 1 WHERE id = :id")
            ->execute(['id' => $seq['id']]);

        return [
            'financial_year_id' => $financialYearId,
            'number' => $formatted,
        ];
    }
}
