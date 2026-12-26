<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserCreateCommandTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_creates_a_verified_admin_with_a_random_8_digit_password_that_works(): void
    {
        $exitCode = Artisan::call('user:create', ['name' => 'Abebe Kebede', 'email' => 'abebe@example.com', '--role' => ['admin']]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Created Abebe Kebede <abebe@example.com> as admin.', $output);

        $user = User::where('email', 'abebe@example.com')->first();
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue($user->hasVerifiedEmail());

        preg_match('/Password: (\d+)/', $output, $match);
        $this->assertMatchesRegularExpression('/^\d{8}$/', $match[1]);
        $this->assertTrue(Hash::check($match[1], $user->password));
    }

    public function test_refuses_unknown_role_bad_email_and_duplicate_email(): void
    {
        $this->artisan('user:create', ['name' => 'X', 'email' => 'x@example.com', '--role' => ['boss']])
            ->expectsOutputToContain('Unknown role: boss')->assertFailed();
        $this->artisan('user:create', ['name' => 'X', 'email' => 'not-an-email', '--role' => ['admin']])->assertFailed();
        $this->artisan('user:create', ['name' => 'X', 'email' => 'admin@example.com', '--role' => ['admin']])
            ->expectsOutputToContain('already exists')->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_live_server_seed_has_no_test_admin(): void
    {
        User::query()->delete();
        $this->app['env'] = 'production';

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
    }
}
