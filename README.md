# LedgerMatch (Laravel + Blade)

Invoice–payment reconciliation for wholesalers/distributors, converted from the approved HTML prototype with preserved styling (`public/css/ledgermatch.css`).

## Requirements

- PHP 8.3+
- Composer
- MySQL (recommended) or SQLite for quick local tests
- Node not required (vanilla JS + Blade)

## Setup (Laragon / local)

1. Copy `.env.example` to `.env` if needed (`.env` is created by Composer).
2. Configure database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ledgermatch
DB_USERNAME=root
DB_PASSWORD=
```

Create the database `ledgermatch` in MySQL/phpMyAdmin.

3. Install and migrate:

```bash
composer install
php artisan migrate:fresh --seed
php artisan serve
```

4. Open `http://127.0.0.1:8000/login` (or your Laragon vhost pointing to `/public`).

## Test accounts (seeded)

| Role | URL | Email | Password |
|------|-----|-------|----------|
| Demo Business User | `/login` → **Demo Business User** button | `assad@rehmandist.pk` | `demo1234` |
| Business Owner (same demo) | `/login` | `assad@rehmandist.pk` | `demo1234` |
| Super Admin | `/superadmin/login` | `superadmin@ledgermatch.pk` | `admin2026!` |

Super Admin MFA field is simulated (any 4–6 digit code works when password is correct). Quick demo buttons are available on both login screens.

## Prototype reference

Original static files: `_prototype/index.html`, `_prototype/LedgerMatch_Developer_Specification.pdf`.

## Key modules

- Multi-tenant business workspace (`business_id` scoping + middleware)
- Separate Super Admin guard (`superadmin`)
- Two-tier reconciliation (`App\Services\ReconciliationService`) — 85% / 60% thresholds per SRC
- Bank CSV/Excel import, allocations, reversals, aliases, retailer confirmation links (`/confirm/{token}`)
- Collection reminder drafting with pending-payment aware wording

## External integrations (structure only)

- **Ask Your Ledger**: UI present; connect `OPENAI_API_KEY` / Groq in `.env` when enabling LLM SQL guard.
- **WhatsApp/email**: reminders use copy/paste MVP per SRC.