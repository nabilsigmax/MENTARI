<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BannerController extends Controller
{
    private const NAME_FIELDS = ['judul', 'title', 'nama', 'name'];

    private const IMAGE_FIELDS = ['gambar_url', 'image_url', 'image', 'gambar'];

    private const DESCRIPTION_FIELDS = ['deskripsi', 'description', 'subtitle', 'subjudul'];

    private const LINK_FIELDS = ['tautan', 'link', 'link_url', 'url'];

    private const ORDER_FIELDS = ['urutan', 'order', 'position'];

    private const ACTIVE_FIELDS = ['is_active', 'active'];

    private const FILE_FIELDS = ['gambar_file', 'image_file', 'image', 'file'];

    private const HERO_TEXT_FIELDS = ['badge', 'judul_highlight', 'teks_tombol', 'tema'];

    private const COLOR_FIELDS = ['bg_start', 'bg_mid', 'bg_end', 'text_color', 'highlight_color', 'button_color', 'badge_bg'];

    public function index(Request $request): View
    {
        $query = Banner::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                foreach (self::NAME_FIELDS as $field) {
                    $q->orWhere($field, 'like', "%{$search}%");
                }
                foreach (self::DESCRIPTION_FIELDS as $field) {
                    $q->orWhere($field, 'like', "%{$search}%");
                }
            });
        }

        if ($request->has('status') && $request->input('status') !== null && $request->input('status') !== '') {
            $value = (bool) $request->input('status');
            $query->where(function ($q) use ($value) {
                foreach (self::ACTIVE_FIELDS as $field) {
                    $q->orWhere($field, $value);
                }
            });
        }

        $banners = $query->orderBy('urutan')->orderBy('order')->orderBy('position')->latest()->paginate(10)->withQueryString();

        return view('admin.banner.index', [
            'banners' => $banners,
            'totalBanner' => Banner::count(),
            'bannerAktif' => Banner::where('is_active', true)->orWhere('active', true)->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.banner.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $name = $this->resolveName($request, $data);
        $imageUrl = $this->resolveImage($request, $data, null);

        if ($request->hasFile($this->fileField($request))) {
            $field = $this->fileField($request);
            $path = $request->file($field)->store('banner', 'public');
            $imageUrl = asset('storage/'.$path);
        }

        $payload = $this->buildPayload($name, $imageUrl, $request, $data);
        Banner::create($payload);

        return to_route('admin.banner.index')->with('success', 'Banner berhasil ditambahkan.');
    }

    public function show(Banner $banner): RedirectResponse
    {
        return to_route('admin.banner.edit', $banner);
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banner.edit', ['banner' => $banner]);
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $data = $this->validateData($request);

        $name = $this->resolveName($request, $data, $banner);
        $imageUrl = $this->resolveImage($request, $data, $banner);

        $fileField = $this->fileField($request);
        if ($fileField && $request->hasFile($fileField)) {
            if ($banner->displayImage() && str_contains((string) $banner->displayImage(), '/storage/banner/')) {
                $oldPath = str_replace(asset('storage/'), '', (string) $banner->displayImage());
                Storage::disk('public')->delete($oldPath);
            }

            $path = $request->file($fileField)->store('banner', 'public');
            $imageUrl = asset('storage/'.$path);
        }

        $payload = $this->buildPayload($name, $imageUrl, $request, $data, $banner);
        $banner->update($payload);

        return to_route('admin.banner.index')->with('success', 'Data banner berhasil diperbarui.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $image = $banner->displayImage();
        if ($image && str_contains($image, '/storage/banner/')) {
            $oldPath = str_replace(asset('storage/'), '', $image);
            Storage::disk('public')->delete($oldPath);
        }

        $banner->delete();

        return to_route('admin.banner.index')->with('success', 'Banner berhasil dihapus.');
    }

    private function validateData(Request $request): array
    {
        $rules = [];
        foreach (self::NAME_FIELDS as $field) {
            $rules[$field] = ['nullable', 'string', 'max:255'];
        }
        foreach (self::IMAGE_FIELDS as $field) {
            $rules[$field] = ['nullable', 'string', 'max:2048'];
        }
        foreach (self::DESCRIPTION_FIELDS as $field) {
            $rules[$field] = ['nullable', 'string', 'max:2000'];
        }
        foreach (self::LINK_FIELDS as $field) {
            $rules[$field] = ['nullable', 'string', 'max:2048'];
        }
        foreach (self::ORDER_FIELDS as $field) {
            $rules[$field] = ['nullable', 'integer', 'min:0'];
        }
        foreach (self::ACTIVE_FIELDS as $field) {
            $rules[$field] = ['nullable', 'boolean'];
        }
        foreach (self::HERO_TEXT_FIELDS as $field) {
            $rules[$field] = $field === 'tema'
                ? ['nullable', 'string', 'in:amber,merah,hijau']
                : ['nullable', 'string', 'max:255'];
        }
        foreach (self::COLOR_FIELDS as $field) {
            $rules[$field] = ['nullable', 'string', 'max:20', 'regex:/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/'];
        }
        foreach (self::FILE_FIELDS as $field) {
            $rules[$field] = ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:5120'];
        }

        // Require at least one name field.
        foreach (self::NAME_FIELDS as $field) {
            $rules[$field][] = 'required_without_all:'.implode(',', self::NAME_FIELDS);
        }

        return $request->validate($rules);
    }

    private function fileField(Request $request): ?string
    {
        foreach (self::FILE_FIELDS as $field) {
            if ($request->hasFile($field)) {
                return $field;
            }
        }

        return null;
    }

    private function resolveName(Request $request, array $data, ?Banner $banner = null): ?string
    {
        foreach (self::NAME_FIELDS as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                return (string) $data[$field];
            }
            if ($request->filled($field)) {
                return (string) $request->input($field);
            }
        }

        return $banner?->displayName();
    }

    private function resolveImage(Request $request, array $data, ?Banner $banner): ?string
    {
        foreach (self::IMAGE_FIELDS as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                return (string) $data[$field];
            }
            if ($request->filled($field)) {
                return (string) $request->input($field);
            }
        }

        return $banner?->displayImage();
    }

    private function resolveDescription(Request $request, array $data, ?Banner $banner): ?string
    {
        foreach (self::DESCRIPTION_FIELDS as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                return (string) $data[$field];
            }
            if ($request->filled($field)) {
                return (string) $request->input($field);
            }
        }

        return $banner?->deskripsi ?? $banner?->description ?? $banner?->subtitle ?? $banner?->subjudul;
    }

    private function resolveLink(Request $request, array $data, ?Banner $banner): ?string
    {
        foreach (self::LINK_FIELDS as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                return (string) $data[$field];
            }
            if ($request->filled($field)) {
                return (string) $request->input($field);
            }
        }

        return $banner?->displayLink();
    }

    private function resolveOrder(Request $request, array $data, ?Banner $banner): int
    {
        foreach (self::ORDER_FIELDS as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                return (int) $data[$field];
            }
            if ($request->filled($field)) {
                return (int) $request->input($field);
            }
        }

        return $banner?->displayOrder() ?? 0;
    }

    private function resolveActive(Request $request, array $data, ?Banner $banner): bool
    {
        foreach (self::ACTIVE_FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                return $request->boolean($field);
            }
            if ($request->has($field)) {
                return $request->boolean($field);
            }
        }

        return $banner?->isActiveState() ?? true;
    }

    private function buildPayload(?string $name, ?string $imageUrl, Request $request, array $data, ?Banner $banner = null): array
    {
        $description = $this->resolveDescription($request, $data, $banner);
        $link = $this->resolveLink($request, $data, $banner);
        $order = $this->resolveOrder($request, $data, $banner);
        $active = $this->resolveActive($request, $data, $banner);

        $payload = [];
        foreach (self::NAME_FIELDS as $field) {
            $payload[$field] = $name;
        }
        foreach (self::IMAGE_FIELDS as $field) {
            $payload[$field] = $imageUrl;
        }
        foreach (self::DESCRIPTION_FIELDS as $field) {
            $payload[$field] = $description;
        }
        foreach (self::LINK_FIELDS as $field) {
            $payload[$field] = $link;
        }
        foreach (self::ORDER_FIELDS as $field) {
            $payload[$field] = $order;
        }
        foreach (self::ACTIVE_FIELDS as $field) {
            $payload[$field] = $active;
        }

        $derivedColors = null;
        if ($request->filled('bg_start')) {
            $derivedColors = $this->deriveColors((string) $request->input('bg_start'));
        }

        foreach (self::HERO_TEXT_FIELDS as $field) {
            $value = $request->filled($field)
                ? $request->input($field)
                : ($banner->{$field} ?? null);

            if ($field === 'tema' && $value === null) {
                $value = 'amber';
            }

            $payload[$field] = $value;
        }

        foreach (self::COLOR_FIELDS as $field) {
            if ($derivedColors !== null && isset($derivedColors[$field])) {
                $payload[$field] = $derivedColors[$field];

                continue;
            }

            $value = $request->filled($field)
                ? $request->input($field)
                : ($banner->{$field} ?? null);

            if ($value === null) {
                $value = $this->defaultColor($field);
            }

            $payload[$field] = $value;
        }

        return $payload;
    }

    private function defaultColor(string $field): string
    {
        return match ($field) {
            'bg_start' => '#fff8e1',
            'bg_mid' => '#ffecb3',
            'bg_end' => '#ffe082',
            'text_color' => '#1c1917',
            'highlight_color' => '#DC2626',
            'button_color' => '#16A34A',
            'badge_bg' => '#fde68a',
            default => '#ffffff',
        };
    }

    /** @return array<string, string> */
    private function deriveColors(string $base): array
    {
        $base = ltrim($base, '#');
        if (strlen($base) === 3) {
            $base = $base[0].$base[0].$base[1].$base[1].$base[2].$base[2];
        }

        [$r, $g, $b] = sscanf($base, '%02x%02x%02x');
        $r /= 255;
        $g /= 255;
        $b /= 255;

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        $s = 0;
        $h = 0;

        if ($max !== $min) {
            $d = $max - $min;
            $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
            if ($max === $r) {
                $h = ($g - $b) / $d + ($g < $b ? 6 : 0);
            } elseif ($max === $g) {
                $h = ($b - $r) / $d + 2;
            } else {
                $h = ($r - $g) / $d + 4;
            }
            $h /= 6;
        }

        $hslToHex = function (float $h, float $s, float $l): string {
            if ($s == 0) {
                $v = (int) round($l * 255);

                return sprintf('#%02x%02x%02x', $v, $v, $v);
            }

            $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
            $p = 2 * $l - $q;

            $hueToRgb = function (float $p, float $q, float $t): float {
                if ($t < 0) {
                    $t += 1;
                }
                if ($t > 1) {
                    $t -= 1;
                }
                if ($t < 1 / 6) {
                    return $p + ($q - $p) * 6 * $t;
                }
                if ($t < 1 / 2) {
                    return $q;
                }
                if ($t < 2 / 3) {
                    return $p + ($q - $p) * (2 / 3 - $t) * 6;
                }

                return $p;
            };

            $r = $hueToRgb($p, $q, $h + 1 / 3);
            $g = $hueToRgb($p, $q, $h);
            $b = $hueToRgb($p, $q, $h - 1 / 3);

            return sprintf('#%02x%02x%02x', (int) round($r * 255), (int) round($g * 255), (int) round($b * 255));
        };

        $lighter = fn (float $amount): string => $hslToHex($h, $s, min(1, $l + $amount));
        $darker = fn (float $amount): string => $hslToHex($h, $s, max(0, $l - $amount));

        $textColor = $l > 0.55 ? '#1c1917' : '#ffffff';

        return [
            'bg_start' => '#'.$base,
            'bg_mid' => $lighter(0.08),
            'bg_end' => $lighter(0.16),
            'text_color' => $textColor,
            'highlight_color' => $hslToHex(fmod($h + 0.5, 1), min(1, $s + 0.1), 0.45),
            'button_color' => $hslToHex(fmod($h + 0.5, 1), min(1, $s + 0.05), 0.42),
            'badge_bg' => $lighter(0.22),
        ];
    }
}
