# Plumbing Materials Dealer Management & Accounting System

Production-ready ERP, piece + cut-length pipe inventory engine, Indian GST billing, double-entry accounting system, and installable **Progressive Web App (PWA)** mobile application for Indian plumbing materials dealers.

## Tech Stack
- **Web ERP & PWA Mobile App**: Core PHP 8.x (custom Modular MVC + Service Layer), MariaDB/MySQL (InnoDB, `utf8mb4`), Bootstrap 5.3 + Stitch Design System (`Inter` + `Source Code Pro`), Vanilla JS, Chart.js 4, Service Worker + IndexedDB offline POS sync, Web `BarcodeDetector` camera scan, pure-PHP `%PDF-1.4` & SQL backup engine.
- **REST API v1**: JSON endpoints (`/api/v1/*`) with Bearer token auth, rate limiting, permission checks, and server-authoritative conflict resolution.
- **CI/CD**: GitHub Actions (`.github/workflows/`).

## Documentation
- [System Architecture](docs/architecture.md)
- [Database ER Diagram](docs/database-er-diagram.md) & [Data Dictionary](docs/data-dictionary.md)
- [REST API v1 Documentation](docs/api-documentation.md)
- [XAMPP Local Setup Guide](docs/xampp-setup.md)
- [Hostinger Production Deployment Guide](docs/hostinger-deployment.md)
- [Backup & Recovery Guide](docs/backup-recovery-guide.md)
- [PWA Mobile App & Offline Sync Guide](docs/pwa-mobile-guide.md)
- [QA & Security Checklist](docs/qa-security-checklist.md)

## Quick Start (Local XAMPP)
1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Run database migrations & seeds:
   ```powershell
   C:\xampp\php\php.exe database\migrate.php
   ```
3. Open `http://localhost/plumbing/` (or `http://192.168.29.197/plumbing/` on mobile Wi-Fi) and sign in (`owner` / `Owner@12345`). Change password immediately.
4. Run full end-to-end verification suite:
   ```powershell
   C:\xampp\php\php.exe scripts\test_all.php
   ```
