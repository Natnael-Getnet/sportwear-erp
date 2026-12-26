<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_manifest_is_valid_and_every_icon_and_shortcut_exists(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
            [$width, $height] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }

        $this->actingAs(User::where('email', 'admin@example.com')->first());
        foreach ($manifest['shortcuts'] as $shortcut) {
            $this->get($shortcut['url'])->assertOk();
        }
    }

    public function test_pages_link_the_manifest_and_offline_page_is_cached_by_the_service_worker(): void
    {
        $this->get('/login')->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
            ->assertSee('/icons/apple-touch-icon.png', false);

        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertStringContainsString("'/offline.html'", file_get_contents(public_path('sw.js')));
    }
}
