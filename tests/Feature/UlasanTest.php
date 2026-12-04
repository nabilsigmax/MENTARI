<?php

namespace Tests\Feature;

use App\Models\Keripik;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UlasanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_store_ulasan(): void
    {
        $keripik = Keripik::factory()->create();

        $this->post(route('ulasan.store', $keripik), ['rating' => 5])
            ->assertRedirect(route('login'));
    }

    public function test_user_can_store_ulasan(): void
    {
        $user = User::factory()->create();
        $keripik = Keripik::factory()->create();

        $this->actingAs($user)->post(route('ulasan.store', $keripik), [
            'rating' => 4,
            'komentar' => 'Enak!',
        ])->assertRedirect(route('keripik.show', $keripik));

        $this->assertDatabaseHas('ulasans', [
            'keripik_id' => $keripik->id,
            'user_id' => $user->id,
            'rating' => 4,
            'komentar' => 'Enak!',
        ]);
    }

    public function test_rating_must_be_between_1_and_5(): void
    {
        $user = User::factory()->create();
        $keripik = Keripik::factory()->create();

        $this->actingAs($user)->post(route('ulasan.store', $keripik), ['rating' => 6])
            ->assertSessionHasErrors('rating');
    }

    public function test_one_ulasan_per_user_per_product(): void
    {
        $user = User::factory()->create();
        $keripik = Keripik::factory()->create();

        $this->actingAs($user)->post(route('ulasan.store', $keripik), ['rating' => 3]);
        $this->actingAs($user)->post(route('ulasan.store', $keripik), ['rating' => 5]);

        $this->assertSame(1, Ulasan::where('keripik_id', $keripik->id)->where('user_id', $user->id)->count());
        $this->assertSame(5, Ulasan::first()->rating);
    }

    public function test_user_can_delete_own_ulasan(): void
    {
        $user = User::factory()->create();
        $keripik = Keripik::factory()->create();
        $ulasan = Ulasan::create([
            'keripik_id' => $keripik->id,
            'user_id' => $user->id,
            'rating' => 4,
        ]);

        $this->actingAs($user)->delete(route('ulasan.destroy', $ulasan))
            ->assertRedirect(route('keripik.show', $keripik));

        $this->assertDatabaseMissing('ulasans', ['id' => $ulasan->id]);
    }

    public function test_admin_can_delete_any_ulasan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $keripik = Keripik::factory()->create();
        $ulasan = Ulasan::create([
            'keripik_id' => $keripik->id,
            'user_id' => $user->id,
            'rating' => 2,
        ]);

        $this->actingAs($admin)->delete(route('ulasan.destroy', $ulasan))
            ->assertRedirect(route('keripik.show', $keripik));

        $this->assertDatabaseMissing('ulasans', ['id' => $ulasan->id]);
    }
}
