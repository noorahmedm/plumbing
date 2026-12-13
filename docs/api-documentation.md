# REST API Documentation (`/api/v1/`)

All endpoints return a consistent JSON envelope (except `/pdf` binary downloads):
```json
{
  "success": true,
  "message": "Human-readable status",
  "data": {},
  "meta": {}
}
```
Protected endpoints require `Authorization: Bearer <token>`. Mobile login is restricted to `is_owner = 1`.

## Authentication & Health
- `GET /api/v1/health` — Public DB & server status check (`Asia/Kolkata`).
- `POST /api/v1/auth/login` — Body: `{identifier, password, device_uuid, device_name, device_model, app_version}`. Returns Bearer token.
- `GET /api/v1/auth/me` — Returns authenticated owner profile, permissions, and business.
- `POST /api/v1/auth/logout` — Revokes current Bearer token.

## Dashboard, Products & Inventory
- `GET /api/v1/dashboard` — Today's sales, purchases, collections, expenses, cash/bank balances, stock valuation, gross/net profit, monthly series.
- `GET /api/v1/categories`, `GET /api/v1/brands`, `GET /api/v1/units`, `GET /api/v1/tax-rates`
- `GET /api/v1/products?q=&category_id=&brand_id=&page=` — Paginated product search.
- `POST /api/v1/products` — Create product + variants + unit conversions.
- `GET /api/v1/products/{id}` — Full product with variants, barcodes, and unit conversions.
- `GET /api/v1/products/barcode/{code}` — Fast barcode lookup.
- `GET /api/v1/products/{id}/convert?qty=&from_unit_id=&to_unit_id=` — Product-specific unit conversion.
- `GET /api/v1/inventory?q=&warehouse_id=` — Stock balances + whole-pipe/cut-remnant counts.
- `GET /api/v1/inventory/lots`, `GET /api/v1/inventory/movements`, `GET /api/v1/inventory/low-stock`
- `POST /api/v1/inventory/adjustments`, `POST /api/v1/inventory/transfers`

## Suppliers, Purchases, Customers, Sales & Khata
- `GET/POST /api/v1/suppliers`, `GET /api/v1/suppliers/{id}/ledger`
- `GET/POST /api/v1/purchases`, `GET /api/v1/purchases/{id}`, `POST /api/v1/purchases/{id}/payments`, `POST /api/v1/purchase-returns`
- `GET/POST /api/v1/customers`
- `GET/POST /api/v1/sales` (Server recalculates prices, GST, COGS, stock; idempotent on `client_uuid`), `GET /api/v1/sales/{id}`, `POST /api/v1/sales/{id}/cancel`, `POST /api/v1/sales-returns`, `GET/POST /api/v1/quotations`
- `GET /api/v1/khata`, `GET /api/v1/khata/overdue`, `GET /api/v1/khata/customers/{id}`
- `POST /api/v1/khata/customers/{id}/receipts` (Idempotent on `client_uuid`), `POST /api/v1/khata/customers/{id}/adjustments`

## Accounting, Reports, Documents & Offline Sync
- `GET /api/v1/accounting/trial-balance`, `/pnl`, `/balance-sheet`, `/daybook`
- `GET/POST /api/v1/expenses`
- `GET /api/v1/reports/gst`, `GET /api/v1/reports/operational`, `GET /api/v1/notifications`
- `GET /api/v1/documents/invoice/{id}/pdf` — Returns `application/pdf` binary.
- `POST /api/v1/sync/batch` — Batch processes offline operations `{operations: [{client_uuid, operation_type, payload}]}` with server-authoritative conflict detection.
- `GET /api/v1/sync/status`, `GET /api/v1/sync/pull`
