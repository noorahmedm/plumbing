# Database Backup & Recovery Guide

## 1. Storage Security
All SQL backups are written strictly inside `web/storage/backups/`, which is protected by `web/storage/.htaccess` (`Require all denied`) and root `.htaccess`. Backup files cannot be downloaded directly via URL; they are streamed only through `/backups/{id}/download` after verifying `backups.manage` permission and SHA-256 checksum.

## 2. Creating a Manual Backup
1. Log in as Owner → **Administration → Database Backups** (`/backups`).
2. Click **Create Manual Backup Now**.
3. The system streams every table schema and row into `plumbing_erp_YYYYMMDD_HHMMSS_*.sql`, records its byte size and `sha256_checksum` in `backups`, and logs the action in `audit_logs`.

## 3. Automated Scheduled Backups
- **Windows XAMPP Task Scheduler**:
  - Program: `C:\xampp\php\php.exe`
  - Arguments: `C:\xampp\htdocs\plumbing\scripts\backup_cron.php`
  - Schedule: Daily at 11:00 PM.
- **Hostinger Cron Job**:
  - `/usr/bin/php /path/to/scripts/backup_cron.php` daily.

## 4. Integrity Check & Restore Procedure
1. Before restoring, `BackupService::verifyAndGetPath()` recomputes `hash_file('sha256', ...)` and compares it with `backups.sha256_checksum` using `hash_equals()`. Corrupted or tampered files are rejected.
2. Click **Restore** in `/backups` (Owner only) or import the downloaded `.sql` file via MySQL CLI / phpMyAdmin.
3. Verify `/api/v1/health` and Trial Balance (`/accounting/statements`) after restore.
