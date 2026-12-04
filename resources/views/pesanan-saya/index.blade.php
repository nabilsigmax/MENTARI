<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan Saya - YeneRo</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">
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

<body class="min-h-screen bg-mentari-gray font-sans text-stone-800" x-data="{ activeTab: 'semua' }">
    <x-site-header />
    <!-- Header -->
    <header class="sticky top-0 z-40 border-b border-stone-200 bg-white shadow-sm">
        <div class="mx-auto flex h-16 max-w-4xl items-center justify-between px-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <i data-lucide="chevron-left" class="h-6 w-6 text-mentari-red"></i>
                <span class="text-lg font-bold text-stone-900">Pesanan Saya</span>
            </a>
            <div class="flex items-center gap-2">
                <span class="text-sm font-semibold text-stone-600">{{ auth()->user()->name ?? 'Guest' }}</span>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="mx-auto max-w-4xl px-4">
            <div class="flex overflow-x-auto scrollbar-hide text-sm font-semibold text-stone-500">
                <button @click="activeTab = 'semua'"
                    :class="activeTab === 'semua' ? 'border-mentari-red text-mentari-red border-b-2' :
                        'border-transparent hover:text-mentari-red'"
                    class="whitespace-nowrap px-4 py-3 transition-colors">Semua</button>
                <button @click="activeTab = 'belum-bayar'"
                    :class="activeTab === 'belum-bayar' ? 'border-mentari-red text-mentari-red border-b-2' :
                        'border-transparent hover:text-mentari-red'"
                    class="whitespace-nowrap px-4 py-3 transition-colors">Belum Bayar</button>
                <button @click="activeTab = 'dikemas'"
                    :class="activeTab === 'dikemas' ? 'border-mentari-red text-mentari-red border-b-2' :
                        'border-transparent hover:text-mentari-red'"
                    class="whitespace-nowrap px-4 py-3 transition-colors">Dikemas</button>
                <button @click="activeTab = 'dikirim'"
                    :class="activeTab === 'dikirim' ? 'border-mentari-red text-mentari-red border-b-2' :
                        'border-transparent hover:text-mentari-red'"
                    class="whitespace-nowrap px-4 py-3 transition-colors">Dikirim</button>
                <button @click="activeTab = 'selesai'"
                    :class="activeTab === 'selesai' ? 'border-mentari-red text-mentari-red border-b-2' :
                        'border-transparent hover:text-mentari-red'"
                    class="whitespace-nowrap px-4 py-3 transition-colors">Selesai</button>
                <button @click="activeTab = 'batal'"
                    :class="activeTab === 'batal' ? 'border-mentari-red text-mentari-red border-b-2' :
                        'border-transparent hover:text-mentari-red'"
                    class="whitespace-nowrap px-4 py-3 transition-colors">Dibatalkan</button>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-4xl p-4 py-6">

        <div class="space-y-4">
            {{-- Loop untuk setiap pesanan yang ditarik dari database --}}
            @forelse ($pesanans ?? [] as $pesanan)
                @php
                    $tabPesanan = match ($pesanan->status) {
                        'pending' => 'belum-bayar',
                        'dibayar', 'diproses' => 'dikemas',
                        'dikirim' => 'dikirim',
                        'selesai' => 'selesai',
                        'batal' => 'batal',
                        default => strtolower($pesanan->status),
                    };
                @endphp
                <div x-show="activeTab === 'semua' || activeTab === '{{ $tabPesanan }}'"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0" class="rounded-sm bg-white p-4 shadow-sm"
                    style="display: none;">
                    
                    <!-- Header Card: Nama Toko & Status -->
                    <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                        <div class="flex items-center gap-2">
                            <i data-lucide="store" class="h-4 w-4 text-stone-600"></i>
                            <span class="text-sm font-bold text-stone-800">YeneRo</span>
                        </div>
                        <span class="text-sm font-bold uppercase text-mentari-red">
                            @if ($pesanan->status === 'pending')
                                Menunggu Pembayaran
                            @elseif($pesanan->status === 'dibayar')
                                Dibayar
                            @elseif($pesanan->status === 'diproses')
                                Sedang Diproses
                            @elseif($pesanan->status === 'dikirim')
                                Sedang Dikirim
                            @elseif($pesanan->status === 'selesai')
                                Selesai
                            @elseif($pesanan->status === 'batal')
                                Dibatalkan
                            @else
                                {{ $pesanan->status }}
                            @endif
                        </span>
                    </div>

                    <!-- Body Card: Info Produk -->
                    <div class="flex items-start gap-4 py-4 cursor-pointer" onclick="window.location.href='{{ route('orders.show', $pesanan->id) }}'">
                        <img src="{{ $pesanan->keripik->gambar_url ?? 'https://via.placeholder.com/80' }}"
                            alt="{{ $pesanan->keripik->nama ?? 'Produk' }}"
                            class="h-20 w-20 rounded border border-stone-200 object-contain">
                        <div class="flex-1">
                            <h3 class="text-base font-semibold text-stone-800 line-clamp-2">
                                {{ $pesanan->keripik->nama ?? 'Nama Produk' }}</h3>
                            <p class="mt-1 text-sm text-stone-500">Variasi: Original,
                                {{ $pesanan->keripik->berat ?? '250g' }}</p>
                            <p class="mt-1 text-sm font-medium text-stone-700">x{{ $pesanan->jumlah }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-stone-800">
                                Rp{{ number_format($pesanan->keripik->harga ?? 0, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <!-- Footer Card: Total, Pengiriman, & Aksi -->
                    <div class="border-t border-stone-100 pt-5 mt-2">
                        
                        <!-- Detail Pengiriman (Tampilan Rapih) -->
                        @if ($pesanan->nomor_resi || $pesanan->tanggal_dikirim || $pesanan->estimasi_tiba || $pesanan->tanggal_diterima)
                            <div class="mb-5 overflow-hidden rounded-xl border border-stone-200 bg-stone-50/50">
                                <!-- Header Pengiriman -->
                                <div class="border-b border-stone-200 bg-stone-100/50 px-4 py-3 flex items-center gap-2">
                                    <i data-lucide="truck" class="w-4 h-4 text-stone-500"></i>
                                    <span class="text-xs font-bold uppercase tracking-wider text-stone-700">Detail Pengiriman</span>
                                </div>
                    
                                <!-- Isi Pengiriman -->
                                <div class="flex flex-col gap-3.5 p-4 text-sm">
                                    @if ($pesanan->nomor_resi)
                                        <div class="flex items-center justify-between">
                                            <span class="flex items-center gap-2 text-stone-500">
                                                <i data-lucide="receipt-text" class="w-4 h-4"></i> No. Resi
                                            </span>
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-stone-800">{{ $pesanan->nomor_resi }}</span>
                                                <button type="button" onclick="salinResi(this, '{{ $pesanan->nomor_resi }}')"
                                                    class="flex items-center gap-1.5 justify-center rounded border border-stone-200 bg-white px-2 py-1 text-xs font-semibold text-stone-500 transition hover:border-mentari-red hover:text-mentari-red" title="Salin Resi">
                                                    <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                                    <span>Salin</span>
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                    
                                    @if ($pesanan->tanggal_dikirim)
                                        <div class="flex items-center justify-between">
                                            <span class="flex items-center gap-2 text-stone-500">
                                                <i data-lucide="calendar-arrow-up" class="w-4 h-4"></i> Dikirim
                                            </span>
                                            <span class="font-semibold text-stone-800">{{ $pesanan->tanggal_dikirim->translatedFormat('d M Y') }}</span>
                                        </div>
                                    @endif
                    
                                    @if ($pesanan->estimasi_tiba)
                                        <div class="flex items-center justify-between">
                                            <span class="flex items-center gap-2 text-stone-500">
                                                <i data-lucide="calendar-clock" class="w-4 h-4"></i> Estimasi Tiba
                                            </span>
                                            <span class="font-semibold text-stone-800">{{ $pesanan->estimasi_tiba->translatedFormat('d M Y') }}</span>
                                        </div>
                                    @endif
                    
                                    @if ($pesanan->tanggal_diterima)
                                        <div class="mt-1 flex items-center justify-between border-t border-stone-200 pt-3">
                                            <span class="flex items-center gap-2 text-stone-500">
                                                <i data-lucide="package-check" class="w-4 h-4 text-mentari-green"></i> Diterima
                                            </span>
                                            <span class="font-bold text-mentari-green">{{ $pesanan->tanggal_diterima->translatedFormat('d M Y') }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <!-- Ringkasan Harga & Tombol -->
                        <div class="mb-4 flex items-center justify-end gap-2 text-sm text-right">
                            <span class="text-stone-600">Total Pesanan:</span>
                            <span class="text-lg font-black text-mentari-red">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</span>
                        </div>

                        <div class="flex justify-end gap-2">
                            <!-- Tombol Dinamis berdasarkan status -->
                            @if ($pesanan->status === 'pending')
                                <a href="{{ route('checkout.payment', $pesanan->id) }}"
                                    class="rounded bg-mentari-green px-6 py-2 text-sm font-bold text-white transition hover:bg-mentari-green-dark">
                                    Bayar Sekarang
                                </a>
                                <form method="POST" action="{{ route('orders.sync', $pesanan->id) }}" class="inline">
                                    @csrf
                                    <button type="submit"
                                        class="rounded border border-blue-300 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 transition hover:bg-blue-100">
                                        Cek Status
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('orders.cancel', $pesanan->id) }}" onsubmit="return confirm('Batalkan pesanan ini?')" class="inline">
                                    @csrf
                                    <button type="submit"
                                        class="rounded border border-stone-300 bg-white px-4 py-2 text-sm font-semibold text-stone-600 transition hover:bg-stone-50">Batalkan</button>
                                </form>
                            @elseif($pesanan->status === 'dikirim')
                                <button
                                    class="rounded bg-mentari-green px-6 py-2 text-sm font-bold text-white transition hover:bg-mentari-green-dark">
                                    Pesanan Diterima
                                </button>
                                <button
                                    class="rounded border border-stone-300 bg-white px-4 py-2 text-sm font-semibold text-stone-600 transition hover:bg-stone-50">Lacak</button>
                            @elseif($pesanan->status === 'selesai' || $pesanan->status === 'batal')
                                <a href="#"
                                    class="rounded bg-mentari-green px-6 py-2 text-sm font-bold text-white transition hover:bg-mentari-green-dark">
                                    Beli Lagi
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <!-- Tampilan jika tidak ada pesanan sama sekali -->
                <div class="flex flex-col items-center justify-center rounded-sm bg-white py-16 shadow-sm">
                    <div class="mb-4 flex h-20 w-20 items-center justify-center rounded-full bg-stone-100 text-stone-400">
                        <i data-lucide="file-x-2" class="h-10 w-10"></i>
                    </div>
                    <h3 class="text-lg font-bold text-stone-800">Belum ada pesanan</h3>
                    <p class="mt-1 text-sm text-stone-500">Cari produk favoritmu dan mulai belanja!</p>
                    <a href="{{ route('home') }}"
                        class="mt-6 rounded bg-mentari-green px-6 py-2.5 text-sm font-bold text-white hover:bg-mentari-green-dark">
                        Belanja Sekarang
                    </a>
                </div>
            @endforelse
        </div>
    </main>

    <script src="{{ asset('js/motion.min.js') }}"></script>
    <script src="{{ asset('js/lenis.min.js') }}"></script>
    <script src="{{ asset('js/ui-motion.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => lucide.createIcons());

        function salinResi(button, resi) {
            const label = button.querySelector('span');
            const teksAwal = label ? label.textContent : 'Salin';
            const kembalikan = () => {
                if (label) label.textContent = teksAwal;
            };
            const tandaiTersalin = () => {
                if (label) label.textContent = 'Tersalin!';
                setTimeout(kembalikan, 1500);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(resi).then(tandaiTersalin).catch(kembalikan);
            } else {
                const input = document.createElement('input');
                input.value = resi;
                document.body.appendChild(input);
                input.select();
                try {
                    document.execCommand('copy');
                    tandaiTersalin();
                } catch (e) {
                    kembalikan();
                }
                document.body.removeChild(input);
            }
        }
    </script>

    <script>
        (function () {
            const pendingIds = @json(($pesanans ?? collect())->where('status', 'pending')->pluck('id')->values());
            if (!pendingIds.length) return;
            let attempts = 0;
            const maxAttempts = 12;
            const csrf = '{{ csrf_token() }}';
            const interval = setInterval(async function () {
                attempts++;
                let changed = false;
                for (let i = 0; i < pendingIds.length; i++) {
                    try {
                        const res = await fetch('/pesanan-saya/' + pendingIds[i] + '/sync', {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        });
                        const data = await res.json();
                        if (data && data.changed) changed = true;
                    } catch (e) { /* ignore */ }
                }
                if (changed) {
                    clearInterval(interval);
                    window.location.reload();
                }
                if (attempts >= maxAttempts) clearInterval(interval);
            }, 5000);
        })();
    </script>
</body>

</html>