<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_missing_page_shows_custom_404(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee(config('app.name'));
    }

    public function test_forbidden_page_shows_custom_403(): void
    {
        $sales = User::factory()->create();
        $sales->roles()->sync(Role::where('name', 'sales')->pluck('id'));

        $this->actingAs($sales)->get('/users')
            ->assertForbidden()
            ->assertSee('Access denied');
    }

    public function test_codes_without_their_own_page_use_the_fallback(): void
    {
        Route::get('/teapot', fn () => abort(418));
        Route::get('/gateway', fn () => abort(502));

        $this->get('/teapot')->assertStatus(418)->assertSee('Request error')->assertSee('418');
        $this->get('/gateway')->assertStatus(502)->assertSee('Server error')->assertSee('502');
    }
}
