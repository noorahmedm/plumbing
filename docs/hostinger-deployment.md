# Hostinger Production Deployment Guide

## 1. Hosting Prerequisites
- Hostinger Shared/Business Web Hosting with **PHP 8.2 or 8.3**.
- Extensions enabled in Hostinger hPanel: `pdo_mysql`, `bcmath`, `mbstring`, `openssl`, `fileinfo`, `json`.
- MySQL database created in Hostinger hPanel (e.g., `u123456_plumbing_erp`).

## 2. Directory Layout on Hostinger
Upload the repository contents above or inside `public_html/` (or configure the domain root to `web/public/`):
- **Recommended**: Keep `.env`, `web/app/`, `web/config/`, `web/storage/`, and `database/` protected by `.htaccess` (included at repository root and in `web/storage/.htaccess`, `web/app/.htaccess`, `web/config/.htaccess`, `database/.htaccess`).
- Set `APP_ENV=production` and `APP_DEBUG=false` in `.env` on Hostinger.
- Set `SESSION_SECURE=true` and `APP_URL=https://yourdomain.com`.

## 3. Environment Configuration (`.env`)
Create `.env` on the server (never commit `.env` to Git):
```ini
APP_NAME="Shree Ganesh Plumbing ERP"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://erp.yourdomain.com
APP_TIMEZONE=Asia/Kolkata
APP_KEY=<generate-64-char-random-hex>

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u123456_plumbing_erp
DB_USERNAME=u123456_admin
DB_PASSWORD=<strong-db-password>
DB_CHARSET=utf8mb4

SESSION_LIFETIME=480
SESSION_SECURE=true
```

## 4. Database Migration
If SSH is enabled on Hostinger:
```bash
php database/migrate.php
```
If SSH is unavailable, import `database/migrations/001` through `009` and `database/seeds/001` through `008` in order using **phpMyAdmin**, then immediately change the default Owner password (`owner@plumbing.local` / `Owner@12345`).

## 5. HTTPS Enforcement
Enable Force HTTPS in Hostinger hPanel (SSL/TLS) or add at the top of root `.htaccess`:
```apache
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

## 6. File Permissions & Protected Storage
- Directories: `755` (writable `755` or `775` for `web/storage/logs/`, `web/storage/backups/`, `web/storage/uploads/`, `web/storage/cache/`).
- Files: `644`.
- Confirm visiting `https://yourdomain.com/.env` and `https://yourdomain.com/web/storage/backups/` returns **403 Forbidden**.

## 7. Scheduled Backup Cron Job (Hostinger hPanel -> Cron Jobs)
Add a daily cron job (e.g., at 02:00 AM IST):
```bash
/usr/bin/php /home/u123456/domains/yourdomain.com/public_html/scripts/backup_cron.php
```

## 8. Deployment Checklist
- [ ] `APP_ENV=production` and `APP_DEBUG=false`
- [ ] `SESSION_SECURE=true` with valid SSL certificate
- [ ] Owner default password changed
- [ ] `.env` and `web/storage/backups/` verified returning HTTP 403
- [ ] All 9 SQL migrations applied cleanly
- [ ] Daily `backup_cron.php` scheduled and verified
