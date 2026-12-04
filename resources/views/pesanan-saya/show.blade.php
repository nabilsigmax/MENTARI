<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Pesanan #{{ str_pad($pesanan->id, 4, '0', STR_PAD_LEFT) }} - YeneRo</title>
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

<body class="min-h-screen bg-mentari-gray font-sans text-stone-800">
    <x-site-header />

    <main class="mx-auto max-w-4xl p-4 py-6 space-y-4">
        <div data-motion-card data-motion-hover class="rounded-sm bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <div>
                    <p class="text-xs text-stone-500">Nomor Pesanan</p>
                    <p class="text-lg font-black text-stone-900">#{{ str_pad($pesanan->id, 4, '0', STR_PAD_LEFT) }}</p>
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

            <div class="flex items-start gap-4 py-4">
                <img src="{{ $pesanan->keripik->gambar_url ?? 'https://via.placeholder.com/80' }}"
                    alt="{{ $pesanan->keripik->nama ?? 'Produk' }}"
                    class="h-20 w-20 rounded border border-stone-200 object-contain">
                <div class="flex-1">
                    <h3 class="text-base font-semibold text-stone-800">{{ $pesanan->keripik->nama ?? 'Nama Produk' }}</h3>
                    <p class="mt-1 text-sm text-stone-500">Variasi: Original, {{ $pesanan->keripik->berat ?? '250g' }}</p>
                    <p class="mt-1 text-sm font-medium text-stone-700">x{{ $pesanan->jumlah }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-semibold text-stone-800">
                        Rp{{ number_format($pesanan->keripik->harga ?? 0, 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="border-t border-stone-100 pt-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-stone-500">Tanggal Pesanan</span>
                    <span class="font-semibold text-stone-800">{{ $pesanan->created_at->translatedFormat('d M Y H:i') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-stone-500">Total Pesanan</span>
                    <span class="text-lg font-black text-mentari-red">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-stone-500">Metode Pembayaran</span>
                    <span class="font-semibold text-stone-800">{{ $pesanan->metode_pembayaran }}</span>
                </div>
            </div>
        </div>

        {{-- Pembayaran Midtrans (jika masih pending) --}}
        @if ($pesanan->status === 'pending' && $pesanan->snap_token)
            @php
                $midtransClientKey = config('midtrans.client_key');
                $midtransIsProduction = (bool) config('midtrans.is_production');
            @endphp
            <div data-motion-card data-motion-hover class="rounded-sm bg-white p-4 shadow-sm">
                <h2 class="text-sm font-bold uppercase tracking-wider text-stone-700 mb-3">Pembayaran</h2>
                <p class="text-sm text-stone-600 mb-3">Pesanan ini belum dibayar. Lanjutkan pembayaran sekarang.</p>
                @if ($midtransClientKey)
                    <script src="{{ $midtransIsProduction ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ $midtransClientKey }}"></script>
                    <button id="pay-button-user" type="button" class="bg-mentari-red hover:bg-mentari-red-dark text-white font-bold px-4 py-2 rounded-lg text-sm transition">
                        Bayar Sekarang
                    </button>
                    <script>
                        document.getElementById('pay-button-user').addEventListener('click', function () {
                            snap.pay('{{ $pesanan->snap_token }}', {
                                onSuccess: function () { window.location.reload(); },
                                onPending: function () { alert('Pembayaran pending. Silakan selesaikan pembayaran.'); },
                                onError: function () { alert('Pembayaran gagal.'); },
                                onClose: function () {}
                            });
                        });
                    </script>
                @else
                    <p class="text-xs text-amber-700">Midtrans belum dikonfigurasi.</p>
                @endif
            </div>
        @endif

        @if ($pesanan->status === 'pending')
            <div class="rounded-sm bg-white p-4 shadow-sm flex gap-2">
                <form method="POST" action="{{ route('orders.sync', $pesanan->id) }}">
                    @csrf
                    <button type="submit" class="rounded border border-blue-300 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 transition hover:bg-blue-100">
                        Cek Status Pembayaran
                    </button>
                </form>
                <form method="POST" action="{{ route('orders.cancel', $pesanan->id) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                    @csrf
                    <button type="submit" class="rounded border border-stone-300 bg-white px-4 py-2 text-sm font-semibold text-stone-600 transition hover:bg-stone-50">
                        Batalkan Pesanan
                    </button>
                </form>
            </div>
        @endif

        {{-- Timeline Perjalanan Pesanan --}}
        <div data-motion-card data-motion-hover class="rounded-sm bg-white p-4 shadow-sm">
            <h2 class="text-sm font-bold uppercase tracking-wider text-stone-700 mb-4">Perjalanan Pesanan</h2>

            @if ($pesanan->status === 'batal')
                <div class="flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 p-4">
                    <i data-lucide="x-circle" class="h-6 w-6 text-red-600"></i>
                    <div>
                        <p class="font-bold text-red-700">Pesanan Dibatalkan</p>
                        <p class="text-xs text-red-600">Pesanan ini tidak akan diproses lebih lanjut.</p>
                    </div>
                </div>
            @else
                @php
                    $steps = [
                        ['label' => 'Pesanan dibuat', 'done' => true],
                        ['label' => 'Pembayaran dikonfirmasi', 'done' => in_array($pesanan->status, ['dibayar','diproses','dikirim','selesai'])],
                        ['label' => 'Pesanan diproses', 'done' => in_array($pesanan->status, ['diproses','dikirim','selesai'])],
                        ['label' => 'Pesanan dikirim', 'done' => in_array($pesanan->status, ['dikirim','selesai'])],
                        ['label' => 'Pesanan diterima', 'done' => $pesanan->status === 'selesai' || ! empty($pesanan->tanggal_diterima)],
                        ['label' => 'Pesanan selesai', 'done' => $pesanan->status === 'selesai'],
                    ];
                    $activeIndex = null;
                    foreach ($steps as $i => $s) {
                        if (! $s['done']) { $activeIndex = $i; break; }
                    }
                    if ($activeIndex === null) { $activeIndex = count($steps); }
                @endphp
                <ol class="relative border-l-2 border-stone-200 ml-3 space-y-5">
                    @foreach ($steps as $i => $step)
                        @php
                            $isDone = $step['done'];
                            $isActive = ($i === $activeIndex);
                        @endphp
                        <li class="ml-4">
                            <span class="absolute -left-[11px] flex h-5 w-5 items-center justify-center rounded-full border-2
                                {{ $isDone ? 'border-green-500 bg-green-500 text-white' : ($isActive ? 'border-mentari-red bg-white text-mentari-red' : 'border-stone-300 bg-white text-stone-300') }}">
                                @if ($isDone)
                                    <i data-lucide="check" class="h-3 w-3"></i>
                                @elseif ($isActive)
                                    <i data-lucide="circle" class="h-3 w-3"></i>
                                @else
                                    <span class="h-2 w-2 rounded-full bg-stone-300"></span>
                                @endif
                            </span>
                            <p class="text-sm font-semibold {{ $isDone ? 'text-stone-800' : ($isActive ? 'text-mentari-red' : 'text-stone-400') }}">
                                {{ $step['label'] }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        <div data-motion-card data-motion-hover class="rounded-sm bg-white p-4 shadow-sm">
            <h2 class="text-sm font-bold uppercase tracking-wider text-stone-700 mb-3">Data Pelanggan & Pengiriman</h2>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between gap-4">
                    <span class="text-stone-500">Nama</span>
                    <span class="font-semibold text-stone-800 text-right">{{ $pesanan->nama_pembeli }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-stone-500">No. WhatsApp</span>
                    <span class="font-semibold text-stone-800 text-right">{{ $pesanan->no_hp }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-stone-500">Alamat</span>
                    <span class="font-semibold text-stone-800 text-right">{{ $pesanan->alamat }}</span>
                </div>
                @if ($pesanan->patokan)
                    <div class="flex justify-between gap-4">
                        <span class="text-stone-500">Patokan</span>
                        <span class="font-semibold text-stone-800 text-right">{{ $pesanan->patokan }}</span>
                    </div>
                @endif
            </div>
        </div>

        @if ($pesanan->nomor_resi || $pesanan->tanggal_dikirim || $pesanan->estimasi_tiba || $pesanan->tanggal_diterima)
            <div data-motion-card data-motion-hover class="rounded-sm bg-white p-4 shadow-sm">
                <h2 class="text-sm font-bold uppercase tracking-wider text-stone-700 mb-3">Detail Pengiriman</h2>
                <div class="space-y-2 text-sm">
                    @if ($pesanan->nomor_resi)
                        <div class="flex justify-between gap-4">
                            <span class="text-stone-500">No. Resi</span>
                            <span class="font-bold text-stone-800">{{ $pesanan->nomor_resi }}</span>
                        </div>
                    @endif
                    @if ($pesanan->tanggal_dikirim)
                        <div class="flex justify-between gap-4">
                            <span class="text-stone-500">Dikirim</span>
                            <span class="font-semibold text-stone-800">{{ $pesanan->tanggal_dikirim->translatedFormat('d M Y') }}</span>
                        </div>
                    @endif
                    @if ($pesanan->estimasi_tiba)
                        <div class="flex justify-between gap-4">
                            <span class="text-stone-500">Estimasi Tiba</span>
                            <span class="font-semibold text-stone-800">{{ $pesanan->estimasi_tiba->translatedFormat('d M Y') }}</span>
                        </div>
                    @endif
                    @if ($pesanan->tanggal_diterima)
                        <div class="flex justify-between gap-4">
                            <span class="text-stone-500">Diterima</span>
                            <span class="font-bold text-mentari-green">{{ $pesanan->tanggal_diterima->translatedFormat('d M Y') }}</span>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </main>

    <script src="{{ asset('js/motion.min.js') }}"></script>
    <script src="{{ asset('js/lenis.min.js') }}"></script>
    <script src="{{ asset('js/ui-motion.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => lucide.createIcons());
    </script>
</body>

</html>
