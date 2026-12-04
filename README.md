# YeneRo — Oleh-Oleh Khas Malang

Aplikasi e-commerce (Laravel 12 + Blade + Tailwind CDN) untuk produk keripik/oleh-oleh khas Malang.

## Stack

- PHP 8.3, Laravel 12, MySQL (dev) / SQLite (test)
- Frontend: Blade + Tailwind CSS CDN, Alpine.js 3 CDN, Lucide CDN (tanpa Vite build untuk UI)
- Auth hand-rolled (email/password), role `admin` / `customer`
- Chat publik berbasis polling (tanpa websocket)

## Struktur Penting

```
app/
├── Http/Controllers/        # Controller publik (Keripik, Checkout, PesananSaya, ...)
│   ├── Admin/               # Controller admin (Keripik, Banner, Kategori, Pesanan, User, ...)
│   └── Auth/                # AuthenticatedSessionController
├── Http/Requests/           # Form Requests
├── Models/                  # Eloquent models
└── Providers/
resources/views/
├── admin/                  # Halaman admin (pakai <x-layouts.admin>)
├── auth/, checkout/, keripik/, pesanan-saya/, dashboard/
└── components/layouts/     # Layout admin
routes/web.php              # Semua route (publik + auth + admin)
database/migrations, seeders, factories
public/images/              # Aset statis (logo.png)
```

## Setup Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
# Sesuaikan DB di .env (MySQL: keripik_mentari, root, tanpa password)
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Akses: http://127.0.0.1:8000

## Testing

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
```

Catatan: 8 test kegagalan pre-existing terkait autentikasi admin (bukan regresi).

## Konvensi

- Teks user-facing dalam Bahasa Indonesia.
- Harga dalam rupiah integer (tanpa desimal).
- Status pesanan: `pending, dibayar, diproses, dikirim, selesai, batal`.
- Kategori dikelola via tabel `kategoris` (bukan enum).
- Warna tema: `mentari-red`, `mentari-gold`, dll (jangan rename).
