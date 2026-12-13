# XAMPP Local Development Setup Guide

## 1. Prerequisites
- Windows 10/11
- XAMPP with PHP 8.1+ (verified on PHP 8.3.37) and MariaDB/MySQL (verified on MariaDB 10.11.19)

## 2. Start Services
1. Open **XAMPP Control Panel**.
2. Click **Start** next to **Apache** and **MySQL**.
3. Verify `mod_rewrite` is enabled in `C:\xampp\apache\conf\httpd.conf` (`LoadModule rewrite_module modules/mod_rewrite.so`).

## 3. Project Location
Place the project in `C:\xampp\htdocs\plumbing` (or `C:\xampp\htdocs\plumbing-erp`).
The local URL will be:
- `http://localhost/plumbing/` (or `http://localhost/plumbing-erp/` if renamed and `APP_URL` updated in `.env`).

## 4. Environment Configuration
1. Copy `.env.example` to `.env`.
2. Verify database settings:
   ```ini
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=plumbing_erp
   DB_USERNAME=root
   DB_PASSWORD=
   ```

## 5. Create Database & Run Migrations + Seeds
Run the automated migration script from PowerShell or Command Prompt:
```powershell
cd C:\xampp\htdocs\plumbing
C:\xampp\php\php.exe database\migrate.php
```
This automatically:
- Creates database `plumbing_erp` with `utf8mb4_unicode_ci` if it does not exist.
- Applies all pending SQL migrations in `database/migrations/`.
- Runs initial seed data (`database/seeds/001_phase1_seed.sql`).

## 6. Writable Directories
Ensure PHP/Apache can write to:
- `web/storage/logs/`
- `web/storage/backups/`
- `web/storage/uploads/`
- `web/storage/cache/`

## 7. First Login
Open `http://localhost/plumbing/` and sign in with the seeded Owner credentials:
- **Username or Email**: `owner@plumbing.local` (or `owner`)
- **Password**: `Owner@12345`

Change the password immediately after logging in.

## 8. Android API Testing (Emulator & Physical Device over Wi-Fi)
- **Android Emulator**: Use `http://10.0.2.2/plumbing/api/v1/` (never `localhost`).
- **Physical Android Phone on same Wi-Fi**:
  1. Run `ipconfig` on Windows and note your IPv4 address (e.g. `192.168.1.25`).
  2. Ensure Windows Defender Firewall allows inbound TCP port `80` (Apache HTTP) on Private networks.
  3. Set base URL in Android debug build to `http://192.168.1.25/plumbing/api/v1/`.
