<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BinController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemAttributeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemPriceController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesInvoiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockLedgerController;
use App\Http\Controllers\StockReconciliationController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// --- Guest ----------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->middleware('throttle:10,1');

    // Forgot password: email a reset link (link valid 60 minutes)
    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

// --- Logged in, email not verified yet ----------------------------------
Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('verification.send');
});

// --- Logged in and verified ------------------------------------------------
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::view('menu', 'menu')->name('menu');

    // Everyone can look at items and stock
    Route::get('items', [ItemController::class, 'index'])->name('items.index');
    Route::get('stock', [BinController::class, 'index'])->name('bins.index');
    Route::get('stock-ledger', [StockLedgerController::class, 'index'])->name('stock-ledger.index');

    // Admin: users, roles, item master, prices
    Route::middleware('can:admin')->group(function () {
        Route::resource('users', UserController::class)->except('show', 'destroy');
        Route::resource('roles', RoleController::class)->only('index', 'store', 'destroy');
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/telegram/chat-id', [SettingController::class, 'detectChatId'])->name('settings.telegram.chat-id');
        Route::post('settings/telegram/test', [SettingController::class, 'testTelegram'])->name('settings.telegram.test');
        Route::resource('item-attributes', ItemAttributeController::class)->except('show');
        Route::resource('items', ItemController::class)->except('index', 'show');
        Route::post('items/{item}/variants', [ItemController::class, 'createVariants'])->name('items.variants');
        Route::resource('item-prices', ItemPriceController::class)->except('show', 'create');
    });

    // Defined after "items/create" so it doesn't swallow that URL
    Route::get('items/{item}', [ItemController::class, 'show'])->name('items.show');

    // Sales
    Route::middleware('can:sales')->group(function () {
        Route::resource('customers', CustomerController::class)->except('show');
        Route::resource('sales-invoices', SalesInvoiceController::class);
        Route::post('sales-invoices/{sales_invoice}/submit', [SalesInvoiceController::class, 'submit'])->name('sales-invoices.submit');
        Route::post('sales-invoices/{sales_invoice}/cancel', [SalesInvoiceController::class, 'cancel'])->name('sales-invoices.cancel');
    });

    // Purchase
    Route::middleware('can:purchase')->group(function () {
        Route::resource('suppliers', SupplierController::class)->except('show');
        Route::resource('purchase-invoices', PurchaseInvoiceController::class);
        Route::post('purchase-invoices/{purchase_invoice}/submit', [PurchaseInvoiceController::class, 'submit'])->name('purchase-invoices.submit');
        Route::post('purchase-invoices/{purchase_invoice}/cancel', [PurchaseInvoiceController::class, 'cancel'])->name('purchase-invoices.cancel');
    });

    // Stock adjustments
    Route::middleware('can:stock')->group(function () {
        Route::resource('stock-reconciliations', StockReconciliationController::class);
        Route::post('stock-reconciliations/{stock_reconciliation}/submit', [StockReconciliationController::class, 'submit'])->name('stock-reconciliations.submit');
        Route::post('stock-reconciliations/{stock_reconciliation}/cancel', [StockReconciliationController::class, 'cancel'])->name('stock-reconciliations.cancel');
    });
});
