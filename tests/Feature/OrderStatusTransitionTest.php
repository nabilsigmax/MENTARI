<?php

namespace Tests\Feature;

use App\Models\Keripik;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_advance_status_in_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $keripik = Keripik::factory()->create(['stok' => 5]);
        $pesanan = Pesanan::create([
            'keripik_id' => $keripik->id,
            'jumlah' => 1,
            'nama_pembeli' => 'Test User',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Test',
            'metode_pembayaran' => 'COD',
            'total_harga' => 20000,
            'status' => 'pending',
            'user_id' => $admin->id,
        ]);

        // pending -> dibayar
        $this->actingAs($admin)->put(route('admin.pesanan.update', $pesanan->id), ['status' => 'dibayar'])
            ->assertRedirect();
        $this->assertSame('dibayar', $pesanan->fresh()->status);

        // dibayar -> diproses
        $this->actingAs($admin)->put(route('admin.pesanan.update', $pesanan->id), ['status' => 'diproses'])
            ->assertRedirect();
        $this->assertSame('diproses', $pesanan->fresh()->status);

        // diproses -> dikirim (auto tanggal_dikirim)
        $this->actingAs($admin)->put(route('admin.pesanan.update', $pesanan->id), ['status' => 'dikirim'])
            ->assertRedirect();
        $this->assertSame('dikirim', $pesanan->fresh()->status);
        $this->assertNotNull($pesanan->fresh()->tanggal_dikirim);

        // dikirim -> selesai (auto tanggal_diterima)
        $this->actingAs($admin)->put(route('admin.pesanan.update', $pesanan->id), ['status' => 'selesai'])
            ->assertRedirect();
        $this->assertSame('selesai', $pesanan->fresh()->status);
        $this->assertNotNull($pesanan->fresh()->tanggal_diterima);
    }

    public function test_invalid_status_jump_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $keripik = Keripik::factory()->create(['stok' => 5]);
        $pesanan = Pesanan::create([
            'keripik_id' => $keripik->id,
            'jumlah' => 1,
            'nama_pembeli' => 'Test User',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Test',
            'metode_pembayaran' => 'COD',
            'total_harga' => 20000,
            'status' => 'pending',
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->put(route('admin.pesanan.update', $pesanan->id), ['status' => 'dikirim'])
            ->assertRedirect();
        $this->assertSame('pending', $pesanan->fresh()->status);
    }

    public function test_completed_order_cannot_change_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $keripik = Keripik::factory()->create(['stok' => 5]);
        $pesanan = Pesanan::create([
            'keripik_id' => $keripik->id,
            'jumlah' => 1,
            'nama_pembeli' => 'Test User',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Test',
            'metode_pembayaran' => 'COD',
            'total_harga' => 20000,
            'status' => 'selesai',
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->put(route('admin.pesanan.update', $pesanan->id), ['status' => 'batal'])
            ->assertRedirect();
        $this->assertSame('selesai', $pesanan->fresh()->status);
    }
}
