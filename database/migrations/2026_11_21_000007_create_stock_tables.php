<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERPNext: Stock Reconciliation (+ items), Bin, Stock Ledger Entry
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->date('posting_date');
            $table->unsignedTinyInteger('docstatus')->default(0);
            $table->string('remarks')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_reconciliation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_reconciliation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->integer('qty');                       // counted (new) quantity
            $table->integer('current_qty')->nullable();   // stock before, filled on submit
        });

        // One row per stock item: the current balance.
        Schema::create('bins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->unique()->constrained()->cascadeOnDelete();
            $table->integer('actual_qty')->default(0);
            $table->timestamps();
        });

        // Created automatically, never edited by hand.
        Schema::create('stock_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->date('posting_date');
            $table->morphs('voucher');                     // voucher_type + voucher_id
            $table->integer('actual_qty');                 // + in / - out
            $table->integer('qty_after_transaction');
            $table->boolean('is_cancelled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ledger_entries');
        Schema::dropIfExists('bins');
        Schema::dropIfExists('stock_reconciliation_items');
        Schema::dropIfExists('stock_reconciliations');
    }
};
