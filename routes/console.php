<?php

use App\Models\Role;
use App\Models\User;
use App\Services\LowStockAlert;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('stock:low-summary', function () {
    $this->info(LowStockAlert::dailySummary() ? 'Low-stock summary sent.' : 'Nothing sent (no low stock, or Telegram not set up).');
})->purpose('Send the low-stock list to the owner on Telegram');

/*
 * Create a user with a random 8-digit password (printed once, never stored in git).
 *   php artisan user:create "Abebe Kebede" abebe@example.com --role=admin
 *   php artisan user:create "Sara" sara@example.com --role=sales --role=stock
 * The email counts as verified, so they can log in straight away.
 */
Artisan::command('user:create {name} {email} {--role=* : admin, sales, purchase or stock}', function (string $name, string $email) {
    $roles = Role::whereIn('name', $this->option('role'))->get();
    $unknown = array_diff($this->option('role'), $roles->pluck('name')->all());

    if ($unknown) {
        $this->error('Unknown role: '.implode(', ', $unknown).'. Use: '.Role::orderBy('name')->pluck('name')->implode(', '));

        return 1;
    }
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error("\"{$email}\" is not a valid email address.");

        return 1;
    }
    if (User::where('email', $email)->exists()) {
        $this->error("A user with {$email} already exists.");

        return 1;
    }

    $password = (string) random_int(10_000_000, 99_999_999);
    $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
    $user->markEmailAsVerified();
    $user->roles()->sync($roles->pluck('id'));

    $this->info("Created {$name} <{$email}> ".($roles->isEmpty() ? 'with no roles' : 'as '.$roles->pluck('name')->implode(', ')).'.');
    $this->line("Password: {$password}   (shown only now; change it after the first login, or use \"Forgot password?\")");

    return 0;
})->purpose('Create a user with a random 8-digit password');

/*
 * Runs on the server through one cron line:
 *   * * * * * cd /var/www/natty-erp && php artisan schedule:run >> /dev/null 2>&1
 * Times use APP_TIMEZONE (Africa/Addis_Ababa).
 */
Schedule::command('stock:low-summary')->dailyAt('20:00');
