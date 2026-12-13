<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;
use PDO;

/**
 * Pure-PHP MySQL/MariaDB Backup & Integrity-Verified Restore Service.
 * Stores backups strictly inside protected web/storage/backups/ (never public web root).
 */
final class BackupService
{
    public function listBackups(int $businessId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT b.*, u.full_name AS created_by_name
            FROM backups b
            LEFT JOIN users u ON u.id = b.created_by
            WHERE b.business_id = :bid
            ORDER BY b.id DESC
            LIMIT 50
        ");
        $stmt->execute(['bid' => $businessId]);
        return $stmt->fetchAll();
    }

    public function createBackup(int $businessId, string $type = 'manual'): array
    {
        $pdo = Database::connection();
        $dir = $this->backupDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        $filename = 'plumbing_erp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.sql';
        $fullPath = $dir . '/' . $filename;

        $fp = fopen($fullPath, 'wb');
        if ($fp === false) {
            throw new \RuntimeException('Unable to write backup file to protected storage.');
        }

        fwrite($fp, "-- Plumbing ERP SQL Backup\n");
        fwrite($fp, "-- Generated: " . date('Y-m-d H:i:s') . " IST\n");
        fwrite($fp, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
            $createSql = $createRow[1] ?? '';
            fwrite($fp, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");

            $rows = $pdo->query("SELECT * FROM `{$table}`");
            while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                $cols = array_map(static fn(string $c) => "`{$c}`", array_keys($row));
                $vals = array_map(static function (mixed $v) use ($pdo): string {
                    if ($v === null) {
                        return 'NULL';
                    }
                    return $pdo->quote((string) $v);
                }, array_values($row));
                fwrite($fp, "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n");
            }
            fwrite($fp, "\n");
        }

        fwrite($fp, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($fp);

        $size = (int) filesize($fullPath);
        $checksum = hash_file('sha256', $fullPath) ?: '';

        $stmt = $pdo->prepare("
            INSERT INTO backups (business_id, backup_name, file_path, file_size_bytes, sha256_checksum, backup_type, status, created_by)
            VALUES (:bid, :bname, :fpath, :fsize, :sha, :btype, 'completed', :uid)
        ");
        $stmt->execute([
            'bid' => $businessId,
            'bname' => $filename,
            'fpath' => 'web/storage/backups/' . $filename,
            'fsize' => $size,
            'sha' => $checksum,
            'btype' => $type === 'scheduled' ? 'scheduled' : 'manual',
            'uid' => Auth::id(),
        ]);
        $backupId = (int) $pdo->lastInsertId();

        AuditService::log('system', 'backup_created', "Created database backup {$filename} ({$size} bytes)", 'backup', $backupId);

        return [
            'id' => $backupId,
            'backup_name' => $filename,
            'full_path' => $fullPath,
            'file_size_bytes' => $size,
            'sha256_checksum' => $checksum,
        ];
    }

    public function verifyAndGetPath(int $businessId, int $backupId): array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM backups WHERE id = :id AND business_id = :bid LIMIT 1");
        $stmt->execute(['id' => $backupId, 'bid' => $businessId]);
        $backup = $stmt->fetch();
        if (!$backup) {
            throw new ValidationException(['backup' => 'Backup record not found.']);
        }

        $fullPath = $this->backupDir() . '/' . basename((string) $backup['backup_name']);
        if (!is_file($fullPath)) {
            throw new ValidationException(['backup' => 'Backup file is missing on disk.']);
        }

        $actualHash = hash_file('sha256', $fullPath) ?: '';
        if (!hash_equals((string) $backup['sha256_checksum'], $actualHash)) {
            throw new ValidationException(['backup' => 'Backup integrity check (SHA-256) failed! File may be corrupted.']);
        }

        return ['record' => $backup, 'full_path' => $fullPath];
    }

    public function restoreBackup(int $businessId, int $backupId): void
    {
        $verified = $this->verifyAndGetPath($businessId, $backupId);
        $sql = file_get_contents($verified['full_path']);
        if ($sql === false || trim($sql) === '') {
            throw new ValidationException(['backup' => 'Backup file is empty.']);
        }

        $pdo = Database::connection();
        $this->executeSqlDump($pdo, $sql);

        $pdo->prepare("UPDATE backups SET status = 'restored' WHERE id = :id")->execute(['id' => $backupId]);
        AuditService::log('system', 'backup_restored', "Restored database from {$verified['record']['backup_name']}", 'backup', $backupId);
    }

    private function backupDir(): string
    {
        return dirname(__DIR__, 2) . '/storage/backups';
    }

    private function executeSqlDump(PDO $pdo, string $sql): void
    {
        $lines = preg_split("/\r\n|\n|\r/", $sql) ?: [];
        $buffer = '';
        $inSingle = false;

        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if (!$inSingle && ($trimmed === '' || str_starts_with($trimmed, '--'))) {
                continue;
            }
            $len = strlen($line);
            for ($i = 0; $i < $len; $i++) {
                $ch = $line[$i];
                $prev = $i > 0 ? $line[$i - 1] : '';
                if ($ch === "'" && $prev !== '\\') {
                    $inSingle = !$inSingle;
                } elseif ($ch === ';' && !$inSingle) {
                    $stmt = trim($buffer);
                    if ($stmt !== '') {
                        $pdo->exec($stmt);
                    }
                    $buffer = '';
                    continue;
                }
                $buffer .= $ch;
            }
            $buffer .= "\n";
        }
    }
}
