<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Pengguna - YeneRo</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        mentari: {
                            red: '#EE4D2D',
                            'red-dark': '#D73211',
                            green: '#16A34A',
                            'green-dark': '#15803D',
                            gray: '#F5F5F5'
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>[x-cloak]{display:none !important;}</style>
</head>

<body class="min-h-screen bg-mentari-gray font-sans text-stone-800">
    <x-site-header />

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div data-motion-card data-motion-hover class="bg-white rounded-2xl border border-stone-200 p-6 shadow-xs">
            <h1 class="text-2xl font-bold text-stone-800">Halo, {{ $user->name }}</h1>
            <p class="text-stone-500 text-sm mt-1">Selamat datang di dashboard akun Anda. Berikut ringkasan pesanan dan aktivitas terbaru.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Pesanan Terbaru -->
            <div data-motion-card data-motion-hover class="bg-white rounded-2xl border border-stone-200 p-6 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-stone-800">Pesanan Terbaru</h2>
                    <a href="{{ route('orders.index') }}" class="text-xs font-bold text-mentari-red hover:underline">Lihat semua</a>
                </div>
                @forelse($orders as $pesanan)
                    <div class="flex items-center justify-between py-3 border-b border-stone-100 last:border-0">
                        <div>
                            <p class="font-medium text-stone-800 text-sm">#{{ str_pad($pesanan->id, 4, '0', STR_PAD_LEFT) }} - {{ $pesanan->keripik->nama ?? 'Produk' }}</p>
                            <p class="text-xs text-stone-500">{{ $pesanan->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-stone-800 text-sm">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</p>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-stone-100 text-stone-700">{{ $pesanan->status }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-stone-500 text-sm">Belum ada pesanan.</p>
                @endforelse
            </div>

            <!-- Aktivitas Terbaru -->
            <div data-motion-card data-motion-hover class="bg-white rounded-2xl border border-stone-200 p-6 shadow-xs">
                <h2 class="text-lg font-bold text-stone-800 mb-4">Aktivitas Terbaru</h2>
                @forelse($activities as $activity)
                    <div class="flex items-start gap-3 py-3 border-b border-stone-100 last:border-0">
                        <div class="w-8 h-8 rounded-xl bg-stone-100 text-stone-600 flex items-center justify-center shrink-0">
                            <i data-lucide="activity" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-stone-800">{{ $activity->description ?? $activity->action }}</p>
                            <p class="text-xs text-stone-500">{{ $activity->created_at?->format('d M Y H:i:s') }} @if($activity->ip_address) &middot; {{ $activity->ip_address }} @endif</p>
                        </div>
                    </div>
                @empty
                    <p class="text-stone-500 text-sm">Belum ada aktivitas tercatat.</p>
                @endforelse
            </div>
        </div>
    </main>

    <script src="{{ asset('js/motion.min.js') }}"></script>
    <script src="{{ asset('js/lenis.min.js') }}"></script>
    <script src="{{ asset('js/ui-motion.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => lucide.createIcons());
    </script>
</body>

</html>
