# ResPOS — Labor-Saving Restaurant POS, Self-Checkout Kiosk & Table-Order Platform

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Tests](https://img.shields.io/badge/PHPUnit-184%20Passed%20(1051%20Assertions)-22c55e?style=flat-square)
![Code Style](https://img.shields.io/badge/Code%20Style-Laravel%20Pint-9ec63b?style=flat-square)
![CI](https://img.shields.io/badge/CI-GitHub%20Actions-2088FF?style=flat-square&logo=github-actions&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-blue?style=flat-square)

**ResPOS** is a full-stack, labor-saving **Restaurant Point-of-Sale (POS)** platform built with **Laravel 13**, engineered for real-world hospitality operations. It unifies **QR Table Self-Ordering**, a **Self-Checkout Kiosk** (Takeaway Pre-Pay & Dine-In Bill Scan), an **Auto-Dispatched Kitchen Display System (KDS)**, **Cashier Shift Reconciliation**, **Phone-First Loyalty CRM**, and an **Owner Executive Portal** with strict financial, concurrency, and security guarantees.

---

## System Architecture

```mermaid
flowchart TD
    subgraph Channels["Guest & Floor Channels"]
        QR["📱 Table QR Ordering<br>(/order/table/{qr_token})"]
        Kiosk["🖥️ Self-Checkout Kiosk<br>(/kiosk — Takeaway & Bill Scan)"]
        Waiter["🍽️ Waiter Tableside POS<br>(/staff/dashboard)"]
    end

    subgraph Core["Domain Services & Concurrency Layer"]
        Pricing["🧮 TaxCalculationService &<br>OrderPricingService (Integer MMK)"]
        Ledger["📦 InventoryLedgerService<br>(lockForUpdate + Append-Only)"]
        Loyalty["🎁 CustomerLoyaltyService<br>(Idempotent Point Ledger)"]
        KDSDispatch["⚡ KdsDispatchService<br>(Zero-Gate Auto-Dispatch)"]
    end

    subgraph Operations["Kitchen, Cashier & Back-Office"]
        KDS["👨‍🍳 Kitchen Display System<br>(/kds — Station Queue)"]
        Cashier["💵 Cashier Register & Shifts<br>(/cashier/dashboard — Z-Report)"]
        Admin["📊 Owner & Manager Portal<br>(/admin/dashboard, CRM, Reports, 2FA)"]
    end

    QR --> Pricing
    Kiosk --> Pricing
    Waiter --> Pricing
    Pricing --> KDSDispatch --> KDS
    Pricing --> Ledger
    Pricing --> Loyalty
    Kiosk -- "Cash Fallback" --> Cashier
    Cashier --> Admin
```

---

## Engineering & POS Architecture Highlights

- **Idempotency & Concurrency Safety:**
  - Client-generated `idempotency_key` deduplication on QR orders, Kiosk checkouts, inventory movements, and loyalty point adjustments prevents duplicate charges or double stock deductions on retries.
  - Pessimistic row locking (`SELECT ... FOR UPDATE` / `lockForUpdate()`) protects order number generation, stock balances, and loyalty point balances under concurrent terminal load.
- **Immutable Append-Only Ledgers:**
  - `inventory_ledger` (`SALE`, `RETURN`, `TRANSFER`, `ADJUSTMENT`, `VOID`) and `customer_point_ledger` (`EARN`, `REDEEM`, `ADJUSTMENT`, `VOID`) provide full financial and stock auditability without destructive overwrites.
- **Zero Floating-Point Currency & Configurable Tax Engine:**
  - All monetary values (`orders`, `order_items`, `payments`, `products`, `cash_drawer_sessions`) are stored as integer minor units (`MMK`).
  - `TaxCalculationService` supports inclusive/exclusive Commercial Tax, Dine-In vs. Takeaway Service Charge rules, packaging fees, and 50/100 MMK cash rounding.
- **Labor-Saving Self-Checkout & Table-Order Flows:**
  - **QR Repeat Rounds:** Scanning a table QR code appends new dishes into the table's active unpaid order (`current_order_id`) rather than creating orphaned orders; settlement automatically rotates `qr_token` to block post-departure orders.
  - **Self-Checkout Kiosk (`/kiosk`):** Supports Takeaway Pre-Pay (with Pickup Token generation) and Dine-In Bill Scan settlement via Digital QR/Card or Cash Fallback to the Cashier Register, plus a 45-second idle privacy wipe and Staff PIN approval for age-restricted items.
  - **Auto-Dispatched KDS (`/kds`):** Routes items by station (`HOT_KITCHEN`, `DRINK_BAR`, `COLD_BAR`, `EXPO`) with 5-second live polling, color-coded cook timers, and one-tap Bump Ready.
- **Enterprise Security, RBAC & PCI-DSS Isolation:**
  - Role-based access control (`OWNER`, `MANAGER`, `CASHIER`, `STAFF`) powered by `spatie/laravel-permission` plus Sanctum API tokens (`routes/api.php`).
  - Never stores raw card numbers (PAN/CVV)—persists only `gateway_provider`, `gateway_txn_id`, `masked_pan_last4`, and `terminal_serial`.
  - Includes Two-Factor Authentication (2FA), Master Override PINs, active session revocation, database backup download, and immutable `AuditLogService` trails.
- **Bilingual UI & Modern Ergonomics:**
  - Instant English (`EN`) and Myanmar (`မြန်မာ`) localization, Dark/Light theme support, `⌘K` / `Ctrl+K` Command Palette navigation, and WCAG-conscious keyboard/touch ergonomics.

---

## Core Modules & Portals

| Portal / Module | Route | Primary Purpose |
| :--- | :--- | :--- |
| **Owner Executive Dashboard** | `/admin/dashboard` | Revenue KPIs, P&L, COGS, peak-hour analytics, and quick module access |
| **Self-Checkout Kiosk** | `/kiosk` | Takeaway Pre-Pay (Pickup Token) & Dine-In Bill Scan with Cash Fallback |
| **Kitchen Display System (KDS)** | `/kds` | Station-grouped live tickets, elapsed timers, and Bump Ready |
| **Table QR Ordering** | `/order/table/{qr_token}` | Mobile guest ordering with repeat-round support |
| **Dining Tables & QR Stands** | `/admin/tables` | Floor zones, live occupancy, printable QR stands, and table transfers |
| **Cashier Register & Shifts** | `/cashier/dashboard` | Opening float, multi-tender settlement, cash in/out, and 80mm Z-Reports |
| **Waiter Tableside POS** | `/staff/dashboard` | Touch menu ordering, repeat rounds, and bill requests |
| **Customer CRM & Loyalty** | `/admin/customers` | Phone-first member lookup, VIP notes, and immutable points ledger |
| **Inventory & Expenses** | `/admin/inventory`, `/admin/expenses` | Stock thresholds, restocking, budgets, vendors, and approvals |
| **Tax, Store & Security** | `/admin/settings/*`, `/admin/account/security` | Live tax/receipt simulators, 2FA, session revocation, and SQL backups |

---

## Project Structure

```text
res-backend-pos/
├── .github/workflows/
│   └── ci.yml                          # GitHub Actions (Laravel Pint + PHPUnit)
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/                    # Sanctum REST APIs (Auth, Expenses, Reports)
│   │   │   └── Web/                    # Admin, Kiosk, KDS, Cashier, Staff & QR Orders
│   │   ├── Middleware/                 # Locale & RBAC middleware
│   │   ├── Requests/                   # Form Request validation (Admin, Order, Pos)
│   │   └── Resources/                  # JSON API Resources (Orders, Receipts, CRM, Tax)
│   ├── Models/                         # Eloquent models (Order, DiningTable, Customer, KdsTicket, Ledgers)
│   └── Services/                       # Pure domain services (Tax, Pricing, InventoryLedger, Loyalty, KDS, Audit, 2FA)
├── database/
│   ├── migrations/                     # Schema migrations (POS core, Kiosk/KDS, CRM/Loyalty, Tax)
│   └── seeders/                        # RoleSeeder (OWNER/MANAGER/CASHIER/STAFF), DiningTableSeeder, etc.
├── docs/                               # Bilingual (Burmese/English) architecture & operational guides
├── lang/                               # Localization dictionaries (en.json, my.json)
├── resources/views/
│   ├── admin/                          # Executive dashboard, tables, menu, inventory, CRM, settings, slips
│   ├── kds/                            # Kitchen Display System (live station board)
│   ├── kiosk/                          # Self-Checkout Kiosk (Takeaway Pre-Pay & Dine-In Bill Scan)
│   └── order/                          # Mobile Table QR self-ordering view
├── routes/
│   ├── web.php                         # Web portals, Kiosk, KDS & QR ordering routes
│   └── api.php                         # Sanctum authenticated API routes
└── tests/Feature/                      # Automated feature tests (Admin, Api, Auth, Pos)
```

---

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 13, Laravel Sanctum, Spatie Laravel Permission
- **Frontend:** Blade Templates, Vanilla ES6+, CSS Custom Properties, ApexCharts, Tabler Icons, Mada Typography
- **QR & Printing:** `chillerlan/php-qrcode`, 80mm Thermal Kitchen Chit / Customer Bill / Official Receipt views
- **Database:** SQLite (local/testing), MySQL 8+ / PostgreSQL compatible migrations
- **Quality & CI/CD:** PHPUnit 12, Laravel Pint, GitHub Actions (`.github/workflows/ci.yml`)

---

## Local Setup & Verification

### 1. Prerequisites
- PHP `^8.3` (with `pdo_sqlite`, `mbstring`, `openssl`, `gd`, `curl`, `fileinfo`)
- Composer & Node.js / npm

### 2. Installation
```bash
git clone https://github.com/Echo-Scaler/res-backend-pos.git
cd res-backend-pos

composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed

npm install
npm run build
php artisan serve --port=8085
```

### 3. Code Quality & Automated Tests
```bash
# Code style verification
./vendor/bin/pint --test

# Full test suite (184 tests, 1051 assertions)
./vendor/bin/phpunit
```

---

## License

This project is open-sourced software licensed under the [MIT License](https://opensource.org/licenses/MIT).
