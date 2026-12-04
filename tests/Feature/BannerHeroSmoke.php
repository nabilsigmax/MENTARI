<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BannerHeroSmoke extends TestCase
{
    use RefreshDatabase;

    public function test_create_hero_banner(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.banner.store'), [
            'judul' => 'Banner Hero',
            'badge' => 'Badge',
            'judul_highlight' => 'Highlight',
            'deskripsi' => 'Deskripsi hero',
            'teks_tombol' => 'Klik',
            'tautan' => '/x',
            'tema' => 'merah',
            'is_active' => '1',
        ])->assertRedirect(route('admin.banner.index'));

        $banner = Banner::where('judul', 'Banner Hero')->first();
        $this->assertNotNull($banner);
        $this->assertSame('merah', $banner->tema);
    }

    public function test_home_shows_hero(): void
    {
        Banner::factory()->create([
            'judul' => 'Hero Home',
            'badge' => 'Badge Home',
            'is_active' => true,
        ]);
        $this->get(route('home'))->assertOk()->assertSee('Hero Home')->assertSee('Badge Home');
    }
}
