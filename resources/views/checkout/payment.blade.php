<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran - YeneRo</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { mentari: { red: '#EE4D2D', 'red-dark': '#D73211' } }, fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] } } }
        }
    </script>
    <style>[x-cloak]{display:none !important;}</style>
    @if($clientKey)
        <script src="{{ $isProduction ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ $clientKey }}"></script>
    @endif
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-800">
    <x-site-header />

    <main class="flex items-center justify-center min-h-[calc(100vh-140px)] p-4">
    <div data-motion-card class="w-full max-w-md bg-white rounded-2xl border border-stone-200 shadow-xs p-6 text-center">
        <h1 class="text-xl font-bold text-stone-800">Pembayaran Pesanan</h1>
        <p class="text-stone-500 text-sm mt-1">Pesanan #{{ str_pad($pesanan->id, 4, '0', STR_PAD_LEFT) }}</p>
        <p class="text-2xl font-black text-mentari-red mt-4">Rp{{ number_format($total, 0, ',', '.') }}</p>

        @if(!$clientKey || !$snapToken)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Midtrans belum dikonfigurasi. Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di .env, lalu coba lagi.
            </div>
            <a href="{{ route('home') }}" class="mt-6 inline-block px-4 py-2 bg-stone-200 hover:bg-stone-300 text-stone-700 rounded-lg text-sm font-bold transition">Kembali</a>
        @else
            <button id="pay-button" class="mt-6 w-full px-4 py-3 bg-mentari-red hover:bg-mentari-red-dark text-white rounded-xl text-sm font-bold transition">
                Bayar Sekarang
            </button>
            <p class="text-xs text-stone-400 mt-3">Mode: {{ $isProduction ? 'Production' : 'Sandbox' }}</p>

            @if(!$isProduction)
                <form action="{{ route('checkout.simulate', $pesanan->id) }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="w-full px-4 py-2.5 bg-amber-100 hover:bg-amber-200 text-amber-800 rounded-xl text-xs font-bold transition border border-amber-200">
                        Simulasi Bayar (Sandbox / cadangan presentasi)
                    </button>
                </form>
                <p class="text-[10px] text-stone-400 mt-2">Gunakan tombol ini jika Snap popup tidak bisa menyelesaikan pembayaran saat presentasi.</p>
            @endif
        @endif
    </div>
    </main>

    @if($clientKey && $snapToken)
    <script>
        function openPayment() {
            snap.pay('{{ $snapToken }}', {
                onSuccess: function (result) {
                    window.location.href = '{{ route('orders.index') }}';
                },
                onPending: function (result) {
                    alert('Pembayaran pending. Silakan selesaikan pembayaran.');
                },
                onError: function (result) {
                    alert('Pembayaran gagal.');
                },
                onClose: function () {
                    // user closed popup
                }
            });
        }
        document.getElementById('pay-button').addEventListener('click', openPayment);
        // Tampilkan popup otomatis saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function () {
            setTimeout(openPayment, 300);
        });
    </script>
    @endif
    <script src="{{ asset('js/motion.min.js') }}"></script>
    <script src="{{ asset('js/lenis.min.js') }}"></script>
    <script src="{{ asset('js/ui-motion.js') }}"></script>
    <script>document.addEventListener('DOMContentLoaded', () => lucide.createIcons());</script>
</body>
</html>
