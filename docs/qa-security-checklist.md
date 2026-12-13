# Security, QA & Production Readiness Checklist

## Security Checklist
- [x] Password hashing with `password_hash(..., PASSWORD_DEFAULT)` and `password_verify()`.
- [x] PDO prepared statements everywhere with `PDO::ATTR_EMULATE_PREPARES => false`.
- [x] CSRF token verification (`CsrfMiddleware` + `hash_equals()`) on all state-changing Web routes.
- [x] XSS output escaping (`View::e()`) across all views and print templates.
- [x] Hardened PHP sessions (`httponly`, `samesite=Lax`, `use_strict_mode=1`, `Session::regenerate()` on login, idle timeout).
- [x] Login rate limiting (`RateLimiter` via `login_attempts`, 5 attempts / 15 min lockout).
- [x] Role-based granular permissions enforced by server `PermissionMiddleware`.
- [x] Owner-only Android API login (`is_owner = 1`), SHA-256 hashed Bearer tokens (`api_tokens`), and instant device revocation (`sync_devices`).
- [x] Server-side recalculation of unit conversions, prices, GST splits, credit limits, and stock availability (never trusts client calculations).
- [x] Sensitive directories (`.env`, `database/`, `web/app/`, `web/config/`, `web/storage/`, `web/storage/backups/`) blocked from HTTP via `.htaccess`.
- [x] Immutable `audit_logs` and immutable `journal_entries` / `stock_movements`.

## QA Verification Matrix (Local XAMPP PHP 8.3.37 + MariaDB 10.11.19)
| Phase | Test Suite | Result | Key Assertions Verified |
|---|---|---|---|
| Phase 1 | `scripts/test_phase1.php` | **22/22 Passed** | 16 tables, InnoDB, `.env` 403 block, API login/me/dashboard/logout, Web CSRF 403, Auth flow |
| Phase 2 | `scripts/test_phase2.php` | **27/27 Passed** | 24 categories, 8 units, per-product conversions (`3m` vs `6m`, `FT`), GST excl/incl, Barcode API |
| Phase 3 | `scripts/test_phase3.php` | **19/19 Passed** | `10×3m=30m` → sell `2m` → `28m` (`9` full + `1` remnant `1m`), remnant reuse, negative stock block, transfer |
| Phase 4 | `scripts/test_phase4.php` | **19/19 Passed** | Intra/inter-state GST purchases, freight landed cost, partial supplier payment, debit note return |
| Phase 5 | `scripts/test_phase5.php` | **22/22 Passed** | Retail/Wholesale POS, `client_uuid` idempotency, split payments, partial sales return, walk-in guard, cancel |
| Phase 6 | `scripts/test_phase6.php` | **15/15 Passed** | Partial receipt, advance overpayment, receipt reversal, adjustments, credit limit block, WhatsApp link |
| Phase 7 | `scripts/test_phase7.php` | **22/22 Passed** | Unbalanced voucher rejection, Sales Voucher `Dr AR = Cr Rev + Cr GST`, Purchase/Return/Expense/Contra, Balanced Trial Balance & Balance Sheet |
| Phase 8 | `scripts/test_phase8.php` | **24/24 Passed** | GSTR-1/3B reports, `%PDF-1.4` binary generation, notifications, SHA-256 backup & 403 block, A4/80mm/58mm print, share token |
| Phase 9 | `scripts/test_phase9_api_contract.php` | **23/23 Passed** | PWA deliverables (`manifest.webmanifest`, `sw.js`, `offline.html`, icons), 5-tab mobile nav, `/pwa/sync-batch`, non-owner 403 block, 11 API GET endpoints, UUID idempotency, PDF, device revocation 403 |
| Phase 10 | `scripts/test_phase10.php` | **13/13 Passed** | Batch sync idempotency, stock conflict non-overwrite (`sync_conflicts`), delta pull, Web conflict resolution |

## Production Readiness Checklist
- [x] Database migrations `001`–`009` idempotent and InnoDB/`utf8mb4_unicode_ci`.
- [x] Pure-PHP PDF generation and pure-PHP SQL backup (no external OS binary dependencies on Hostinger).
- [x] Installable PWA Mobile App (`manifest.webmanifest`, Service Worker, offline fallback, 5-tab mobile bottom nav, IndexedDB offline POS sync).
- [x] GitHub Actions CI/CD workflows configured for Web CI (`web-ci.yml`) and Hostinger deployment (`deploy-hostinger.yml`).
- [ ] Configure production `.env` (HTTPS `APP_URL`) and Hostinger deployment secrets before going live.
