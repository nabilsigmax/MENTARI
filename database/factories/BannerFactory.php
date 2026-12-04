<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Banner> */
class BannerFactory extends Factory
{
    protected $model = Banner::class;

    public function definition(): array
    {
        $name = 'Banner '.$this->faker->word();

        return [
            'nama' => $name,
            'judul' => $name,
            'title' => $name,
            'name' => $name,
            'badge' => $this->faker->words(3, true),
            'judul_highlight' => $this->faker->words(3, true),
            'teks_tombol' => 'Lihat Detail',
            'label_gambar' => $this->faker->words(3, true),
            'tema' => $this->faker->randomElement(['amber', 'merah', 'hijau']),
            'bg_start' => '#fff8e1',
            'bg_mid' => '#ffecb3',
            'bg_end' => '#ffe082',
            'text_color' => '#1c1917',
            'highlight_color' => '#DC2626',
            'button_color' => '#16A34A',
            'badge_bg' => '#fde68a',
            'gambar_url' => $this->faker->imageUrl(),
            'image_url' => $this->faker->imageUrl(),
            'image' => $this->faker->imageUrl(),
            'gambar' => $this->faker->imageUrl(),
            'deskripsi' => $this->faker->sentence(),
            'description' => $this->faker->sentence(),
            'subtitle' => $this->faker->sentence(),
            'subjudul' => $this->faker->sentence(),
            'tautan' => $this->faker->url(),
            'link' => $this->faker->url(),
            'link_url' => $this->faker->url(),
            'url' => $this->faker->url(),
            'urutan' => 0,
            'order' => 0,
            'position' => 0,
            'is_active' => true,
            'active' => true,
        ];
    }
}
