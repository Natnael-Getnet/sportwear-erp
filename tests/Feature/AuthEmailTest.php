<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthEmailTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->first();
    }

    private function verificationUrl(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
    }

    public function test_new_user_gets_verification_email_and_cannot_use_the_app_until_verified(): void
    {
        Notification::fake();

        $this->actingAs($this->admin())->post('/users', [
            'name' => 'Selam',
            'email' => 'selam@example.com',
            'password' => 'secret123',
        ])->assertRedirect('/users')->assertSessionHas('success', 'User created. A verification link was emailed to selam@example.com.');

        $user = User::where('email', 'selam@example.com')->first();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->actingAs($user)->get('/')->assertRedirect('/email/verify');
        $this->actingAs($user)->get('/email/verify')->assertOk()->assertSee('selam@example.com');

        $this->actingAs($user)->get($this->verificationUrl($user))->assertRedirect('/');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->actingAs($user->fresh())->get('/')->assertOk();
    }

    public function test_tampered_verification_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get($this->verificationUrl($user).'x')->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_user_can_ask_for_a_new_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('/email/verification-notification')->assertSessionHas('status');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_changing_email_requires_verifying_again_but_other_edits_do_not(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($this->admin())->put("/users/{$user->id}", ['name' => 'Renamed', 'email' => 'old@example.com']);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();

        $this->actingAs($this->admin())->put("/users/{$user->id}", ['name' => 'Renamed', 'email' => 'new@example.com']);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($user->fresh(), VerifyEmail::class);
    }

    public function test_user_is_saved_even_when_the_verification_email_fails(): void
    {
        Notification::shouldReceive('send')->andThrow(new \RuntimeException('SMTP down'));

        $this->actingAs($this->admin())->post('/users', [
            'name' => 'Selam',
            'email' => 'selam@example.com',
            'password' => 'secret123',
        ])->assertRedirect('/users')->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', ['email' => 'selam@example.com']);
    }

    public function test_forgot_password_emails_a_link_without_revealing_which_emails_exist(): void
    {
        Notification::fake();

        $known = $this->post('/forgot-password', ['email' => 'admin@example.com']);
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com']);

        $known->assertSessionHasNoErrors();
        $unknown->assertSessionHasNoErrors();
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
        Notification::assertSentTo($this->admin(), ResetPassword::class);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_reset_link_sets_a_new_password_and_verifies_the_email(): void
    {
        $user = User::factory()->unverified()->create();
        $token = Password::createToken($user);

        $this->get("/reset-password/{$token}?email={$user->email}")->assertOk()->assertSee($user->email);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secret-1',
            'password_confirmation' => 'new-secret-1',
        ])->assertRedirect('/login')->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('new-secret-1', $user->password));
        $this->assertTrue($user->hasVerifiedEmail());
        $this->post('/login', ['email' => $user->email, 'password' => 'new-secret-1'])->assertRedirect('/');
    }

    public function test_reset_with_a_wrong_token_or_mismatched_passwords_fails(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;

        $this->post('/reset-password', [
            'token' => 'wrong-token',
            'email' => $user->email,
            'password' => 'new-secret-1',
            'password_confirmation' => 'new-secret-1',
        ])->assertSessionHasErrors(['email' => 'This reset link is invalid or has expired. Ask for a new one.']);

        $this->post('/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'new-secret-1',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');

        $this->assertSame($oldHash, $user->fresh()->password);
    }
}
