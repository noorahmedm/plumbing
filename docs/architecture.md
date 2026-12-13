# System Architecture

## Overview
Two integrated applications backed by a single authoritative Core PHP 8.x + MySQL/MariaDB server:
1. **Web Application (`web/`)**: Core PHP 8.x custom Modular MVC + Bootstrap 5 + Vanilla JS + Chart.js.
2. **REST API (`/api/v1/*`)**: Stateless JSON API with Bearer token authentication, device binding (for Android owner app), rate limiting, and server-side validation/recalculation.
3. **Native Android App (`android/`, Phase 9)**: Kotlin + Jetpack Compose + MVVM + Room + Retrofit + WorkManager.

## Core Architectural Principles
- **No Framework Bloat**: Lightweight Core PHP 8.x MVC with strict `declare(strict_types=1)` and PSR-style class autoloading.
- **Database Integrity**: InnoDB, `utf8mb4`, foreign keys, `DECIMAL(15,2)` for currency, `DECIMAL(15,4)` for fractional/cut-length quantities, `DECIMAL(12,6)` for unit conversion factors.
- **Centralized Service Layer**: Controllers stay thin; business logic resides in `web/app/Services/`.
- **Security by Default**:
  - `password_hash(..., PASSWORD_DEFAULT)` and `password_verify()`
  - PDO prepared statements with `EMULATE_PREPARES = false`
  - CSRF tokens on every state-changing web form and AJAX POST
  - Login rate limiting (`login_attempts` table)
  - Granular RBAC (`roles`, `permissions`, `role_permissions`) enforced by server middleware
  - Immutable `audit_logs` recording user, action, entity, old/new values, IP, and user agent
  - Public root isolation (`web/public/`) with `.htaccess` protection on `app/`, `config/`, `storage/`, `database/`, `.env`
