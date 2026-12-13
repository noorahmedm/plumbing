# Database ER Diagram (Phase 1 Foundation & Full ERP Map)

## Phase 1 Foundation ER Diagram

```mermaid
erDiagram
    businesses ||--o{ business_settings : has
    businesses ||--o{ financial_years : defines
    businesses ||--o{ users : employs
    roles ||--o{ users : assigned_to
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : included_in
    users ||--o{ user_sessions : maintains
    users ||--o{ api_tokens : authenticates
    users ||--o{ sync_devices : registers
    sync_devices ||--o{ api_tokens : binds
    users ||--o{ audit_logs : generates
    businesses ||--o{ audit_logs : scopes

    businesses {
        bigint id PK
        varchar name
        varchar legal_name
        varchar gstin
        varchar pan
        varchar state_name
        char state_code
        varchar phone
        varchar email
        text address
        varchar pincode
        varchar logo_path
        char currency_code
        char currency_symbol
        tinyint is_active
    }

    financial_years {
        bigint id PK
        bigint business_id FK
        varchar label
        date start_date
        date end_date
        tinyint is_current
        tinyint is_closed
    }

    roles {
        bigint id PK
        varchar slug UK
        varchar name
        varchar description
        tinyint is_system
    }

    permissions {
        bigint id PK
        varchar slug UK
        varchar module
        varchar name
    }

    users {
        bigint id PK
        bigint business_id FK
        bigint role_id FK
        varchar full_name
        varchar username UK
        varchar email UK
        varchar phone
        varchar password_hash
        tinyint is_owner
        tinyint is_active
        datetime last_login_at
    }

    api_tokens {
        bigint id PK
        bigint user_id FK
        bigint device_id FK
        char token_hash UK
        varchar scope
        datetime expires_at
        datetime revoked_at
    }

    sync_devices {
        bigint id PK
        bigint user_id FK
        varchar device_uuid UK
        varchar device_name
        varchar platform
        varchar app_version
        tinyint is_authorized
        datetime last_seen_at
    }

    audit_logs {
        bigint id PK
        bigint business_id FK
        bigint user_id FK
        varchar module
        varchar action
        varchar entity_type
        bigint entity_id
        json old_values
        json new_values
        varchar ip_address
        datetime created_at
    }
```
