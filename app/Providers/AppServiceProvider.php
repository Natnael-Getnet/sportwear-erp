<?php

namespace App\Providers;

use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\StockReconciliation;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Live server runs on https: every link and form uses https
        URL::forceHttps($this->app->isProduction());

        // Stored in stock_ledger_entries.voucher_type (ERPNext style names)
        Relation::enforceMorphMap([
            'Sales Invoice' => SalesInvoice::class,
            'Purchase Invoice' => PurchaseInvoice::class,
            'Stock Reconciliation' => StockReconciliation::class,
        ]);

        // --- Authorization -------------------------------------------------
        // "admin" can do everything.
        Gate::before(fn (User $user) => $user->hasRole('admin') ? true : null);

        // One gate per role. Use in routes: ->middleware('can:sales')
        // and in Blade: @can('sales') ... @endcan
        // To add a role: insert it in the roles table and add a Gate here.
        Gate::define('admin', fn (User $user) => false); // only via Gate::before
        Gate::define('sales', fn (User $user) => $user->hasRole('sales'));
        Gate::define('purchase', fn (User $user) => $user->hasRole('purchase'));
        Gate::define('stock', fn (User $user) => $user->hasRole('stock'));
    }
}
