<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * ERPNext: discounts and free (gift / giveaway) items on Sales Invoice.
 *   Row:     amount = qty × rate × (1 − discount_percentage / 100), or 0 when is_free_item
 *   Invoice: total = sum of row amounts, grand_total = total − discount_amount
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->decimal('total', 12, 2)->default(0)->after('docstatus');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('total');
            $table->string('remarks')->nullable();
        });

        Schema::table('sales_invoice_items', function (Blueprint $table) {
            $table->decimal('discount_percentage', 5, 2)->default(0)->after('rate');
            $table->boolean('is_free_item')->default(false)->after('discount_percentage');
        });

        // Existing invoices had no discount, so their total is the grand total
        DB::table('sales_invoices')->update(['total' => DB::raw('grand_total')]);
    }

    public function down(): void
    {
        Schema::table('sales_invoice_items', function (Blueprint $table) {
            $table->dropColumn(['discount_percentage', 'is_free_item']);
        });

        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropColumn(['total', 'discount_amount', 'remarks']);
        });
    }
};
