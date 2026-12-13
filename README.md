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

## Accounts

| Role | How to access |
|------|----------------|
| Business owner | **Register** at `/register`, then **Sign in** at `/login` with the email and password you chose. |
| Super Admin (seeded) | `/superadmin/login` — `superadmin@ledgermatch.pk` / `admin2026!` (MFA code: any 4–6 digits when password is correct). Optional quick demo sign-in on the Super Admin login page. |

After `migrate:fresh --seed`, a sample business (`assad@rehmandist.pk` / `demo1234`) still exists for development, but it is not linked from the public login page.

## Prototype reference

Original static files: `_prototype/index.html`, `_prototype/LedgerMatch_Developer_Specification.pdf`.

## Stripe subscriptions (business billing)

Super Admin configures platform-wide Stripe under **Super Admin → Platform Settings → Subscription billing**:

1. Enable checkout and paste **publishable**, **secret**, and **webhook** keys from [Stripe Dashboard](https://dashboard.stripe.com/) (test keys for development).
2. Register webhook URL: `{APP_URL}/stripe/webhook` with events `checkout.session.completed`, `customer.subscription.updated`, `customer.subscription.deleted`.
3. Under **Plans & Subscriptions**, set each plan’s **Stripe Price ID** (`price_…`) to match a recurring Price in Stripe (currency should match how you bill — e.g. PKR or USD per your Stripe account).

Business owners pay from **Subscription & billing** in the workspace sidebar (`/app/subscription`).

## Key modules

- Multi-tenant business workspace (`business_id` scoping + middleware)
- Separate Super Admin guard (`superadmin`)
- Two-tier reconciliation (`App\Services\ReconciliationService`) — sender identity required before amount rules; trusted aliases only from reference code, retailer confirmation, or manual assignment; amount-only global matching disabled; equally plausible retailers (scores within 0.05) stay unallocated (disputes removed from product)
- Bank CSV/Excel import, allocations, reversals, aliases, retailer confirmation links (`/confirm/{token}`)
- Collection reminder emails (automatic scheduler + manual send) with per-business SMTP (platform or custom)
- **Ask Your Ledger**: predefined questions answered from live database queries (no external AI APIs)
- Credit limit editing with audit trail

## Scheduler & queue (reminder emails)

Reminder emails are queued. Configure `.env`:

```env
QUEUE_CONNECTION=database   # or redis
MAIL_MAILER=log             # optional fallback; reminders use per-business/platform SMTP at send time
```

Run migrations (includes `jobs` table from Laravel), then:

```bash
php artisan migrate
php artisan queue:work
```

Cron (every minute) for the Laravel scheduler:

```cron
* * * * * cd /path/to/ledgermatch && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled command: `ledgermatch:process-reminders` (daily 08:00 server time). Adjust in `bootstrap/app.php` if needed.