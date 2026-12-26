<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\ItemAttribute;
use App\Models\PriceList;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Roles
        foreach (['admin', 'sales', 'purchase', 'stock'] as $name) {
            Role::firstOrCreate(['name' => $name]);
        }

        // Test admin (admin@example.com / password) for your Mac and the tests only.
        // On the live server create real users with: php artisan user:create "Name" email --role=admin
        if (! app()->isProduction()) {
            $admin = User::firstOrCreate(
                ['email' => 'admin@example.com'],
                ['name' => 'Admin', 'password' => 'password'],
            );
            if (! $admin->hasVerifiedEmail()) {
                $admin->markEmailAsVerified();
            }
            $admin->roles()->syncWithoutDetaching(Role::where('name', 'admin')->pluck('id'));
        }

        // Price lists
        PriceList::firstOrCreate(['name' => 'Standard Selling'], ['selling' => true]);
        PriceList::firstOrCreate(['name' => 'Standard Buying'], ['buying' => true]);

        // Default customer / supplier, pre-selected on new invoices (skipped if a default was already chosen)
        if (! Customer::where('is_default', true)->exists()) {
            Customer::updateOrCreate(['customer_name' => 'Walk-in Customer'], ['is_default' => true]);
        }
        if (! Supplier::where('is_default', true)->exists()) {
            Supplier::updateOrCreate(['supplier_name' => 'General Supplier'], ['is_default' => true]);
        }

        // Common sportswear attributes
        $attributes = [
            'Size' => ['XS' => 'XS', 'S' => 'S', 'M' => 'M', 'L' => 'L', 'XL' => 'XL', 'XXL' => 'XXL'],
            'Color' => ['Black' => 'BLK', 'White' => 'WHT', 'Red' => 'RED', 'Blue' => 'BLU', 'Grey' => 'GRY'],
        ];
        foreach ($attributes as $name => $values) {
            $attribute = ItemAttribute::firstOrCreate(['name' => $name]);
            foreach ($values as $value => $abbr) {
                $attribute->values()->firstOrCreate(['value' => $value], ['abbr' => $abbr]);
            }
        }
    }
}
