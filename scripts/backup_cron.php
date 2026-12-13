<?php
declare(strict_types=1);

/**
 * Scheduled CLI Database Backup Runner (XAMPP Task Scheduler / Hostinger Cron)
 * Usage: php scripts/backup_cron.php
 */

require_once dirname(__DIR__) . '/web/app/Core/App.php';

use App\Core\App;
use App\Services\BackupService;

$app = new App();
$app->boot();

try {
    $res = (new BackupService())->createBackup(1, 'scheduled');
    echo "[OK] Scheduled backup created: {$res['backup_name']} ({$res['file_size_bytes']} bytes, sha256={$res['sha256_checksum']})\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . "\n");
    exit(1);
}
