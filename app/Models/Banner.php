<?php

namespace App\Models;

use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nama', 'judul', 'title', 'name', 'badge', 'judul_highlight', 'teks_tombol', 'label_gambar', 'tema', 'bg_start', 'bg_mid', 'bg_end', 'text_color', 'highlight_color', 'button_color', 'badge_bg', 'gambar_url', 'image_url', 'image', 'gambar', 'deskripsi', 'description', 'subtitle', 'subjudul', 'tautan', 'link', 'link_url', 'url', 'urutan', 'order', 'position', 'is_active', 'active'])]
class Banner extends Model
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'order' => 'integer',
            'position' => 'integer',
            'is_active' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function displayName(): string
    {
        return (string) ($this->judul ?? $this->title ?? $this->nama ?? $this->name ?? '');
    }

    public function displayImage(): ?string
    {
        return $this->gambar_url ?? $this->image_url ?? $this->image ?? $this->gambar;
    }

    public function displayLink(): ?string
    {
        return $this->tautan ?? $this->link ?? $this->link_url ?? $this->url;
    }

    public function displayOrder(): int
    {
        return (int) ($this->urutan ?? $this->order ?? $this->position ?? 0);
    }

    public function isActiveState(): bool
    {
        return (bool) ($this->is_active ?? $this->active ?? true);
    }
}
