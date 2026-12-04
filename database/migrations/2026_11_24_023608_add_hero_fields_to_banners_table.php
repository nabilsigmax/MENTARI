<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            $table->string('badge')->nullable()->after('title');
            $table->string('judul_highlight')->nullable()->after('badge');
            $table->string('teks_tombol')->nullable()->after('judul_highlight');
            $table->string('label_gambar')->nullable()->after('teks_tombol');
            $table->string('tema')->default('amber')->after('label_gambar');
        });

        if (DB::table('banners')->count() === 0) {
            $now = now();
            $slides = [
                [
                    'badge' => '⭐ Paling Dicari Pelanggan',
                    'judul' => 'Koleksi Keripik',
                    'judul_highlight' => 'Terlaris khas Malang',
                    'deskripsi' => 'Nikmati deretan varian oleh-oleh favorit pilihan jutaan wisatawan. Dibuat dari bahan premium berkualitas tinggi dengan kerenyahan tiada tanding.',
                    'teks_tombol' => 'Lihat Detail Keripik Terlaris',
                    'tautan' => '/produk/terlaris',
                    'gambar_url' => '/images/keripik-nangka.jpeg',
                    'label_gambar' => 'Pilihan Utama • Renyah Gurih • Halal MUI',
                    'tema' => 'amber',
                    'urutan' => 1,
                ],
                [
                    'badge' => '🔥 Sensasi Gurih & Pedas Mantap',
                    'judul' => 'Keripik Bakso',
                    'judul_highlight' => 'Original & Pedas',
                    'deskripsi' => 'Sensasi makan bakso khas Malang dalam wujud keripik renyah! Tersedia varian Original gurih bumbu rempah dan Pedas cabai asli yang membakar lidah.',
                    'teks_tombol' => 'Lihat Detail Keripik Bakso',
                    'tautan' => '/produk/keripik-bakso',
                    'gambar_url' => '/images/keripik-bakso.jpeg',
                    'label_gambar' => 'Original • Pedas • Gurih Rempah',
                    'tema' => 'merah',
                    'urutan' => 2,
                ],
                [
                    'badge' => '🍍 100% Buah Asli Vacuum Frying',
                    'judul' => 'Keripik Mix',
                    'judul_highlight' => 'Buah Spesial',
                    'deskripsi' => 'Kombinasi aneka buah manis segar khas daerah dalam satu kemasan! Tanpa pemanis buatan, diproses hygienis untuk menjaga nutrisi dan kerenyahan alami buah.',
                    'teks_tombol' => 'Lihat Detail Mix Buah',
                    'tautan' => '/produk/keripik-mix-buah',
                    'gambar_url' => '/images/keripik-mix.jpeg',
                    'label_gambar' => 'Aneka Buah • 0% Pemanis • Sehat & Alami',
                    'tema' => 'hijau',
                    'urutan' => 3,
                ],
            ];

            foreach ($slides as $slide) {
                DB::table('banners')->insert(array_merge($slide, [
                    'nama' => $slide['judul'],
                    'title' => $slide['judul'],
                    'name' => $slide['judul'],
                    'subjudul' => $slide['judul_highlight'],
                    'subtitle' => $slide['judul_highlight'],
                    'description' => $slide['deskripsi'],
                    'link' => $slide['tautan'],
                    'link_url' => $slide['tautan'],
                    'url' => $slide['tautan'],
                    'image_url' => $slide['gambar_url'],
                    'image' => $slide['gambar_url'],
                    'gambar' => $slide['gambar_url'],
                    'order' => $slide['urutan'],
                    'position' => $slide['urutan'],
                    'is_active' => true,
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            $table->dropColumn(['badge', 'judul_highlight', 'teks_tombol', 'label_gambar', 'tema']);
        });
    }
};
