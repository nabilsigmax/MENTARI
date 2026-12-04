<?php

namespace App\Models;

use Database\Factories\KeripikFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'kategori', 'harga', 'stok', 'berat', 'deskripsi', 'gambar_url', 'is_active'])]
class Keripik extends Model
{
    /** @use HasFactory<KeripikFactory> */
    use HasFactory;

    public function ulasans(): HasMany
    {
        return $this->hasMany(Ulasan::class);
    }

    public function ratingRataRata(): float
    {
        return (float) ($this->ulasans()->avg('rating') ?? 0);
    }

    public function jumlahUlasan(): int
    {
        return $this->ulasans()->count();
    }

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'stok' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
