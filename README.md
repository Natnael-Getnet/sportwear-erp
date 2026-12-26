# Natty Sportwear ERP

A mobile-first web app for buying, selling and tracking stock in a small sportswear shop.

## The problem

I built it to automate a friend's sportswear business. The shop needed one place to record purchases and sales, see stock, and know when an item runs low. It follows ERPNext ideas (draft, submit and cancel documents, a stock ledger), but much smaller.

## Features

- Item variants: a template plus attributes (Size, Color) generates one item per combination.
- Price lists that fill invoice rows automatically.
- Sales invoices with row discounts, free items and an invoice discount.
- Purchase invoices and stock reconciliation (stock counts).
- Documents are Draft, Submitted or Cancelled. Submitting posts stock. Cancelling reverses it. Negative stock is blocked.
- Stock balance and full stock ledger history.
- Four roles: admin, sales, purchase, stock.
- Low-stock threshold set by the admin, with Telegram alerts and a daily summary.
- Login, forgot password and email verification.
- Mobile-first, installable (PWA), dark mode.

## Tech stack

- PHP 8.3+, Laravel 13
- SQLite (default)
- Blade, Tailwind CSS 4, Alpine.js 3, Vite 8 (Node 22)
- PHPUnit 12, Laravel Pint

## How it works

```
routes/web.php                     all routes, grouped by role
app/Http/Controllers/              one controller per document type
app/Services/StockLedger.php       the only code that changes stock
app/Models/Concerns/HasDocStatus   draft / submit / cancel, document numbers (SINV-00001)
database/migrations/               the schema
resources/views/                   Blade pages
```

Request flow: route → middleware (login, verified email, role gate) → controller validates input → database transaction saves the document and calls `StockLedger` → Blade view.

Key tables:

- `items`, `item_attributes`, `item_variant_attributes`: products and variants
- `sales_invoices` and `purchase_invoices`, each with an `_items` child table
- `stock_ledger_entries`: one row per stock movement, never edited
- `bins`: current quantity per item
- `users`, `roles`, `role_user`, `settings`

Money columns are `decimal(12,2)`. Foreign keys block deleting customers or items used in documents.

## Run it locally

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder   # optional demo data
npm run build
php artisan serve
```

Log in with `admin@example.com` / `password`. This test admin is only created outside production. Emails are written to `storage/logs/laravel.log` (`MAIL_MAILER=log`).

## Security

- Database access uses Eloquent and the query builder (prepared statements). No raw SQL.
- Every form is validated on the server. Invoice totals are calculated on the server.
- Passwords are hashed with bcrypt. Login is rate limited.
- Routes are protected by role gates. Only drafts can be edited or deleted.
- Models list their `$fillable` fields, so document status cannot be set from a form.
- CSRF tokens on all forms. Blade escapes all output.
- Reset links expire after 60 minutes and do not reveal which emails exist. Verification links are signed.
- The Telegram bot token is stored encrypted.
- In production, links are forced to HTTPS and the session cookie is secure-only.

## Testing

```bash
npm run build && php artisan test
```

44 feature tests cover the stock flow, discounts, roles, filters, low-stock alerts, password reset and email verification.

I also tested by hand on different platforms: features, speed, database, data security, and UI/UX.

## How I used AI

I designed the system and its architecture and chose the tools. Claude Code wrote most of the code from my instructions. My part in checking it:

- I tested every feature on different platforms.
- I reviewed the code and removed unnecessary boilerplate.
- I found a committed `.env` file, removed it, and published this repository with a clean history.

## Limitations and next steps

- One warehouse only. No stock valuation and no payment tracking.
- Back-dated documents do not recalculate later running balances in the ledger.
- Only tested with SQLite.
- The tests need the built CSS/JS (`npm run build`).
- Submit and cancel check the document status before locking the row, so two very fast clicks could post stock twice.
- Next: fix the points above, then add reports and printable invoices.
