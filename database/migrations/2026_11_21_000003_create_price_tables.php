<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERPNext: Price List + Item Price
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_lists', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();   // Standard Selling, Standard Buying
            $table->boolean('buying')->default(false);
            $table->boolean('selling')->default(false);
            $table->timestamps();
        });

        Schema::create('item_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('price_list_id')->constrained()->cascadeOnDelete();
            $table->decimal('rate', 12, 2);
            $table->timestamps();
            $table->unique(['item_id', 'price_list_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_prices');
        Schema::dropIfExists('price_lists');
    }
};
