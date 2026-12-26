# Ale Sportwear

A small purchasing, sales and inventory app for a sportswear store, inspired by ERPNext.
Laravel 13 + Blade + Tailwind 4 + Alpine.js. SQLite by default.

## Run it

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # first time only
php artisan migrate --seed
composer run dev            # or: php artisan serve  +  npm run dev
npm run build && php artisan test   # run the tests (they need the built CSS/JS)
```

Optional demo data (88 jersey templates × 5 sizes, stock, sales, purchases, demo users):

```bash
php artisan migrate:fresh --seed && php artisan db:seed --class=DemoSeeder
```

Log in with `admin@example.com` / `password`, then **change the password** under Setup → Users.

## How it works (ERPNext concepts)

| ERPNext doctype | Table(s) | Notes |
|---|---|---|
| Role / Has Role | `roles`, `role_user` | admin, sales, purchase, stock. A user can have many roles. |
| Item | `items` | `has_variants = 1` = **template** (no stock, no price). `variant_of` = **variant**. Neither = normal item. |
| Item Attribute | `item_attributes`, `item_attribute_values` | Size, Color, Shoe Size… |
| Item Variant Attribute | `item_variant_attributes` | Template: which attributes. Variant: its value. |
| Price List / Item Price | `price_lists`, `item_prices` | Standard Selling / Standard Buying. Filled into invoice rows automatically. |
| Customer / Supplier | `customers`, `suppliers` | |
| Sales Invoice (+ items) | `sales_invoices`, `sales_invoice_items` | Submit = stock **out**. |
| Purchase Invoice (+ items) | `purchase_invoices`, `purchase_invoice_items` | Submit = stock **in**. |
| Stock Reconciliation (+ items) | `stock_reconciliations`, `stock_reconciliation_items` | Enter counted qty; difference is posted. Use for opening stock. |
| Bin | `bins` | Current qty per item. |
| Stock Ledger Entry | `stock_ledger_entries` | Automatic history. Never edited by hand. |

**docstatus** (like ERPNext): `0` Draft (editable), `1` Submitted (posts stock), `2` Cancelled (reverses stock).
Negative stock is not allowed.

## Where things are

```
app/Services/StockLedger.php          the ONLY code that changes stock (ledger + bin)
app/Models/Concerns/HasDocStatus.php  draft/submit/cancel helpers + document names (SINV-00001)
app/Providers/AppServiceProvider.php  roles -> Gates (authorization)
routes/web.php                        all routes, grouped by role
app/Http/Controllers/                 one controller per doctype
resources/views/<doctype>/            index / form / show pages
resources/views/components/child-table.blade.php   the editable items grid
resources/js/app.js                   Alpine logic for the grid
resources/css/app.css                 the few shared classes (.btn, .input, .card…)
```

### Add a new role
1. Setup → Roles → add e.g. `cashier`.
2. `AppServiceProvider`: `Gate::define('cashier', fn (User $u) => $u->hasRole('cashier'));`
3. Protect routes with `->middleware('can:cashier')`, and in Blade use `@can('cashier')`.

## Tests
```bash
php artisan test
```
