# Natty Sportwear ERP

A small web app that helps a sportswear shop record purchases and sales and track its stock.

I built it for a friend's shop, which needed one place to see what was bought, what was sold and what is running low. It borrows ideas from ERPNext, such as draft and submitted documents and a stock ledger, in a much smaller system.

## Main features

- **Sales and purchase invoices**, with row discounts, free items and an invoice discount on sales
- **Draft, Submitted and Cancelled documents:** submitting changes the stock, and cancelling reverses it
- **Stock ledger** with a history of every movement; negative stock is blocked
- **Stock counts** to correct the recorded quantity
- **Item variants**, such as one item for each size and color
- **Price lists** that fill in invoice prices
- **Low-stock alerts** and a daily summary on Telegram
- **Four roles:** admin, sales, purchase and stock
- **Mobile-first design** that can be installed on a phone

## Tech stack

- PHP 8.3+, Laravel 13, SQLite
- Blade, Tailwind CSS 4, Alpine.js 3, Vite 8
- PHPUnit 12

## How it works

All stock changes go through one class, [`StockLedger`](app/Services/StockLedger.php):

1. A user submits an invoice or stock count.
2. A database transaction starts, and the item's stock row is locked.
3. The change is rejected if stock would go below zero.
4. The app adds a ledger entry and updates the current quantity.
5. If any step fails, everything is rolled back.

Cancelling a document keeps the original entries, marks them as cancelled and adds reversing entries.

| Path | Purpose |
| --- | --- |
| `routes/web.php` | Routes, grouped by role |
| `app/Http/Controllers/` | One controller per document type |
| `app/Services/StockLedger.php` | The only code that changes stock |
| `app/Models/Concerns/HasDocStatus.php` | Document status and numbering |
| `database/migrations/` | Database structure |
| `tests/Feature/` | Automated tests |

The main tables are `items`, `sales_invoices`, `purchase_invoices`, `stock_ledger_entries` (every movement) and `bins` (current quantity).

## Run it locally

You need PHP 8.3+, Composer and Node 22.

```bash
git clone https://github.com/Natnael-Getnet/sportwear-erp.git
cd sportwear-erp
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder   # optional demo data
npm run build
php artisan serve
```

Open http://localhost:8000 and log in with `admin@example.com` / `password`. This test account is not created in production.

## Security

- Forms are validated on the server, and invoice totals are calculated there.
- Queries use Eloquent and the query builder.
- Pages are protected by role, and only drafts can be edited or deleted.
- Passwords are hashed, and login attempts are rate limited.
- Forms use CSRF tokens, and Blade escapes output.
- The Telegram bot token is encrypted in the database.

## Testing

```bash
npm run build && php artisan test
```

The 44 feature tests cover stock movements, discounts, roles, filters, low-stock alerts, password reset and email verification. I also tested the app by hand on different platforms.

## How I used AI

I designed the system and chose the tools. Claude Code wrote most of the code from my instructions.

I reviewed the code, removed parts that were not needed and tested every feature. During review I also found that a `.env` file had been committed, so I removed it and published the project with a clean history.

## Known limitations

- **Double submit:** document status is checked before the row is locked, so two requests at the same moment could post stock twice. This is the first thing I will fix.
- Back-dated documents do not recalculate later balances in the ledger.
- It supports one warehouse, with no stock valuation or payment tracking.
- It has only been tested with SQLite.

After these fixes, I plan to add reports and printable invoices.