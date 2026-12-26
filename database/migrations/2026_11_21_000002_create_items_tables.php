<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERPNext: Item (template = has_variants, variant = variant_of),
// Item Attribute (+ values) and the "Item Variant Attribute" child table.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();   // Size, Color
            $table->timestamps();
        });

        Schema::create('item_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_attribute_id')->constrained()->cascadeOnDelete();
            $table->string('value');            // S, M, L / Red, Black
            $table->string('abbr');             // used to build variant item codes
            $table->unique(['item_attribute_id', 'value']);
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('item_code')->unique();
            $table->string('item_name');
            $table->string('image')->nullable();              // uploaded path or full URL
            $table->boolean('has_variants')->default(false);  // true = template (no stock, no price)
            $table->foreignId('variant_of')->nullable()->constrained('items')->restrictOnDelete();
            $table->boolean('disabled')->default(false);
            $table->timestamps();
        });

        // On a template: which attributes it uses (value = null).
        // On a variant: the attribute value it has (value = "M").
        Schema::create('item_variant_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_attribute_id')->constrained()->restrictOnDelete();
            $table->string('value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_variant_attributes');
        Schema::dropIfExists('items');
        Schema::dropIfExists('item_attribute_values');
        Schema::dropIfExists('item_attributes');
    }
};
