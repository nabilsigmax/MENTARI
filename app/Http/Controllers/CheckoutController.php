<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Keripik;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;

class CheckoutController extends Controller
{
    //
    /**
     * Menerima isi keranjang dari halaman utama lalu menyimpannya
     * ke session sebelum masuk ke halaman checkout.
     */
    public function cart(Request $request)
    {
        $items = json_decode((string) $request->query('items', '[]'), true);

        if (! is_array($items) || $items === []) {
            return redirect()->route('home')->with('error', 'Keranjang masih kosong.');
        }

        $checkoutItems = [];

        foreach ($items as $item) {
            $keripikId = $item['id'] ?? null;
            $jumlah = (int) ($item['qty'] ?? 0);

            $keripik = Keripik::where('id', $keripikId)->where('is_active', true)->first();

            if (! $keripik || $jumlah < 1) {
                return redirect()->route('home')->with('error', 'Ada produk di keranjang yang sudah tidak tersedia.');
            }

            if ($keripik->stok < $jumlah) {
                return redirect()->route('home')->with('error', "Stok {$keripik->nama} tidak mencukupi.");
            }

            $checkoutItems[] = ['keripik_id' => $keripik->id, 'jumlah' => $jumlah];
        }

        $request->session()->put('checkout_cart', $checkoutItems);

        ActivityLog::record('add_to_cart', 'Menambahkan produk ke keranjang.', null, ['items' => count($checkoutItems)]);

        return redirect()->route('checkout.index');
    }

    public function index(Request $request)
    {
        // Alur keranjang: beberapa produk sekaligus dari session
        if ($request->session()->has('checkout_cart')) {
            $sessionItems = $request->session()->get('checkout_cart');
            $items = [];
            $total = 0;

            foreach ($sessionItems as $sessionItem) {
                $keripik = Keripik::where('id', $sessionItem['keripik_id'])->where('is_active', true)->first();

                if (! $keripik || $keripik->stok < $sessionItem['jumlah']) {
                    $request->session()->forget('checkout_cart');

                    return redirect()->route('home')->with('error', 'Ada produk di keranjang yang sudah tidak tersedia.');
                }

                $items[] = ['keripik' => $keripik, 'jumlah' => $sessionItem['jumlah']];
                $total += $keripik->harga * $sessionItem['jumlah'];
            }

            return view('checkout.index', [
                'items' => $items,
                'total' => $total,
                'keripik' => $items[0]['keripik'],
                'qty' => $items[0]['jumlah'],
            ]);
        }

        // Alur satuan: satu produk langsung (tombol Beli Sekarang)
        $request->validate([
            'keripik_id' => 'required|exists:keripiks,id',
            'qty' => 'required|integer|min:1',
        ]);

        $keripik = Keripik::findOrFail($request->keripik_id);
        $qty = $request->qty;
        $total = $keripik->harga * $qty;

        return view('checkout.index', [
            'items' => [['keripik' => $keripik, 'jumlah' => $qty]],
            'keripik' => $keripik,
            'qty' => $qty,
            'total' => $total,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'keripik_id' => 'nullable|exists:keripiks,id',
            'jumlah' => 'nullable|integer|min:1',
            'items' => 'nullable|json',
            'nama_pembeli' => 'required|string|max:255',
            'no_hp' => 'required|string|max:20',
            'alamat' => 'required|string',
            'patokan' => 'nullable|string|max:255',
            'metode_pembayaran' => 'required|string',
        ]);

        // Kumpulkan daftar produk dari keranjang (multi-item) atau alur satuan
        $orderItems = [];

        if ($validated['items'] ?? null) {
            foreach (json_decode($validated['items'], true) as $item) {
                $orderItems[] = [
                    'keripik_id' => $item['keripik_id'],
                    'jumlah' => (int) $item['jumlah'],
                ];
            }
        } else {
            $request->validate([
                'keripik_id' => 'required|exists:keripiks,id',
                'jumlah' => 'required|integer|min:1',
            ]);

            $orderItems[] = [
                'keripik_id' => $validated['keripik_id'],
                'jumlah' => (int) $validated['jumlah'],
            ];
        }

        if ($orderItems === []) {
            return back()->with('error', 'Tidak ada produk untuk dipesan.');
        }

        // Validasi stok
        $resolvedItems = [];
        $total = 0;
        foreach ($orderItems as $orderItem) {
            $keripik = Keripik::where('id', $orderItem['keripik_id'])->where('is_active', true)->firstOrFail();

            if ($keripik->stok < $orderItem['jumlah'] || $orderItem['jumlah'] < 1) {
                return back()->with('error', "Stok {$keripik->nama} tidak mencukupi.");
            }

            $resolvedItems[] = [
                'keripik' => $keripik,
                'jumlah' => $orderItem['jumlah'],
                'subtotal' => $keripik->harga * $orderItem['jumlah'],
            ];
            $total += $keripik->harga * $orderItem['jumlah'];
        }

        $midtransEnabled = (bool) config('midtrans.server_key')
            && $validated['metode_pembayaran'] !== 'COD';

        if (! $midtransEnabled) {
            $pesanans = [];
            foreach ($resolvedItems as $item) {
                $pesanans[] = Pesanan::create([
                    'keripik_id' => $item['keripik']->id,
                    'jumlah' => $item['jumlah'],
                    'nama_pembeli' => $validated['nama_pembeli'],
                    'no_hp' => $validated['no_hp'],
                    'alamat' => $validated['alamat'],
                    'patokan' => $validated['patokan'] ?? null,
                    'metode_pembayaran' => $validated['metode_pembayaran'],
                    'total_harga' => $item['subtotal'],
                    'status' => 'dibayar',
                    'user_id' => auth()->id(),
                ]);
                $item['keripik']->decrement('stok', $item['jumlah']);
            }

            $request->session()->forget('checkout_cart');
            ActivityLog::record('place_order', 'Membuat pesanan baru.', $pesanans[0] ?? null, ['orders' => count($pesanans)]);

            return redirect()->route('checkout.success', $pesanans[0]->id);
        }

        $midtransOrderId = 'KM-'.time().'-'.(auth()->id() ?? 'guest');

        $pesanans = [];
        foreach ($resolvedItems as $item) {
            $pesanans[] = Pesanan::create([
                'keripik_id' => $item['keripik']->id,
                'jumlah' => $item['jumlah'],
                'nama_pembeli' => $validated['nama_pembeli'],
                'no_hp' => $validated['no_hp'],
                'alamat' => $validated['alamat'],
                'patokan' => $validated['patokan'] ?? null,
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'total_harga' => $item['subtotal'],
                'status' => 'pending',
                'user_id' => auth()->id(),
                'midtrans_order_id' => $midtransOrderId,
                'transaction_status' => 'pending',
            ]);
        }

        // Buat transaksi Midtrans Snap (mode sandbox sesuai .env)
        $snapToken = null;
        if (config('midtrans.server_key')) {
            Config::$serverKey = config('midtrans.server_key');
            Config::$isProduction = (bool) config('midtrans.is_production');
            Config::$isSanitized = config('midtrans.is_sanitized', true);
            Config::$is3ds = config('midtrans.is_3ds', true);

            $itemDetails = array_map(function ($item) {
                return [
                    'id' => $item['keripik']->id,
                    'price' => $item['keripik']->harga,
                    'quantity' => $item['jumlah'],
                    'name' => $item['keripik']->nama,
                ];
            }, $resolvedItems);

            $enabledPayments = match ($validated['metode_pembayaran']) {
                'BCA' => ['bca_va'],
                'Mandiri' => ['echannel'],
                'GoPay' => ['gopay'],
                'ShopeePay' => ['shopeepay'],
                'Kartu Kredit' => ['credit_card'],
                'QRIS' => null,
                default => null,
            };

            $params = [
                'transaction_details' => [
                    'order_id' => $midtransOrderId,
                    'gross_amount' => $total,
                ],
                'item_details' => $itemDetails,
                'customer_details' => [
                    'first_name' => $validated['nama_pembeli'],
                    'phone' => $validated['no_hp'],
                ],
            ];

            if ($enabledPayments) {
                $params['enabled_payments'] = $enabledPayments;
            }

            try {
                $snapToken = Snap::getSnapToken($params);
            } catch (\Throwable $e) {
                Log::error('Midtrans Snap token error: '.$e->getMessage());
                $snapToken = null;
            }
        }

        foreach ($pesanans as $pesanan) {
            $pesanan->snap_token = $snapToken;
            $pesanan->save();
        }

        $request->session()->forget('checkout_cart');

        ActivityLog::record('place_order', 'Membuat pesanan baru (Midtrans).', $pesanans[0] ?? null, ['orders' => count($pesanans), 'midtrans_order_id' => $midtransOrderId]);

        return view('checkout.payment', [
            'snapToken' => $snapToken,
            'clientKey' => config('midtrans.client_key'),
            'isProduction' => (bool) config('midtrans.is_production'),
            'pesanan' => $pesanans[0],
            'total' => $total,
        ]);
    }

    public function success(Pesanan $pesanan)
    {
        $pesanan->syncStatusFromMidtrans();

        return view('checkout.success', compact('pesanan'));
    }

    /**
     * Menampilkan halaman pembayaran ulang untuk pesanan pending
     * (misalnya dari daftar "Pesanan Saya").
     *
     * Token Snap lama bisa stale (transaksi expired/tidak ditemukan di Midtrans),
     * sehingga selalu dibuat ulang dengan order_id baru. Jika transaksi lama
     * ternyata sudah dibayar di Midtrans (webhook terlewat karena localhost),
     * status lokal disinkronkan dan redirect ke halaman sukses.
     */
    public function payment(Pesanan $pesanan)
    {
        abort_unless($pesanan->user_id === auth()->id(), 403);

        if ($pesanan->status !== 'pending') {
            return redirect()->route('orders.show', $pesanan->id);
        }

        $serverKey = (string) config('midtrans.server_key');
        $clientKey = (string) config('midtrans.client_key');
        $isProduction = (bool) config('midtrans.is_production');

        // Midtrans belum dikonfigurasi → tampilkan halaman tanpa token
        if ($serverKey === '' || $clientKey === '') {
            return view('checkout.payment', [
                'snapToken' => null,
                'clientKey' => $clientKey,
                'isProduction' => $isProduction,
                'pesanan' => $pesanan,
                'total' => $pesanan->total_harga,
            ]);
        }

        $oldOrderId = $pesanan->midtrans_order_id;

        // 1) Cek apakah transaksi lama sudah dibayar di Midtrans
        //    (webhook bisa terlewat karena Midtrans tidak bisa akses 127.0.0.1)
        if ($oldOrderId !== null && $oldOrderId !== '') {
            try {
                $baseUrl = $isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
                $response = Http::withBasicAuth($serverKey, '')
                    ->timeout(10)
                    ->get($baseUrl.'/v2/'.$oldOrderId.'/status');

                if ($response->successful()) {
                    $data = $response->json();
                    $txStatus = (string) ($data['transaction_status'] ?? '');

                    if (in_array($txStatus, ['capture', 'settlement'], true)) {
                        $wasPaid = $pesanan->status === 'dibayar';
                        $terminal = in_array($pesanan->status, ['dikirim', 'selesai'], true);

                        if (! $terminal) {
                            $pesanan->status = 'dibayar';
                            $pesanan->transaction_status = $txStatus;
                            $pesanan->payment_type = (string) ($data['payment_type'] ?? $pesanan->metode_pembayaran);
                            $pesanan->save();

                            if (! $wasPaid && $pesanan->keripik) {
                                $pesanan->keripik->decrement('stok', $pesanan->jumlah);
                            }
                        }

                        return redirect()->route('checkout.success', $pesanan->id);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Midtrans status check failed: '.$e->getMessage());
            }
        }

        // 2) Buat Snap token baru dengan order_id baru
        Config::$serverKey = $serverKey;
        Config::$isProduction = $isProduction;
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);

        $newOrderId = 'KM-'.time().'-'.$pesanan->id;

        $itemDetails = [[
            'id' => $pesanan->keripik_id,
            'price' => (int) ($pesanan->keripik->harga ?? 0),
            'quantity' => (int) $pesanan->jumlah,
            'name' => (string) ($pesanan->keripik->nama ?? 'Produk'),
        ]];

        $enabledPayments = match ($pesanan->metode_pembayaran) {
            'BCA' => ['bca_va'],
            'Mandiri' => ['echannel'],
            'GoPay' => ['gopay'],
            'ShopeePay' => ['shopeepay'],
            'Kartu Kredit' => ['credit_card'],
            'QRIS' => null,
            default => null,
        };

        $params = [
            'transaction_details' => [
                'order_id' => $newOrderId,
                'gross_amount' => (int) $pesanan->total_harga,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $pesanan->nama_pembeli,
                'phone' => $pesanan->no_hp,
            ],
        ];

        if ($enabledPayments) {
            $params['enabled_payments'] = $enabledPayments;
        }

        $snapToken = null;
        try {
            $snapToken = Snap::getSnapToken($params);
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap token error: '.$e->getMessage());
            $snapToken = null;
        }

        // Perbarui pesanan ini dan semua baris yang berbagi order_id lama
        if ($oldOrderId !== null && $oldOrderId !== '') {
            Pesanan::where('midtrans_order_id', $oldOrderId)->update([
                'midtrans_order_id' => $newOrderId,
                'snap_token' => $snapToken,
                'transaction_status' => 'pending',
            ]);
        } else {
            $pesanan->midtrans_order_id = $newOrderId;
            $pesanan->snap_token = $snapToken;
            $pesanan->transaction_status = 'pending';
            $pesanan->save();
        }

        $pesanan->refresh();

        return view('checkout.payment', [
            'snapToken' => $snapToken,
            'clientKey' => $clientKey,
            'isProduction' => $isProduction,
            'pesanan' => $pesanan,
            'total' => $pesanan->total_harga,
        ]);
    }

    /**
     * Simulasi pembayaran untuk mode sandbox (cadangan demo/presentasi).
     * Hanya aktif ketika bukan production. Memperbarui status pesanan ke 'dibayar'
     * dan mengurangi stok, lalu redirect ke halaman sukses.
     */
    public function simulate(Pesanan $pesanan)
    {
        abort_unless($pesanan->user_id === auth()->id(), 403);

        if (config('midtrans.is_production')) {
            abort(403, 'Simulasi hanya tersedia di sandbox.');
        }

        $wasPaid = $pesanan->status === 'dibayar';
        $terminal = in_array($pesanan->status, ['dikirim', 'selesai'], true);

        if (! $terminal) {
            $pesanan->status = 'dibayar';
            $pesanan->transaction_status = 'settlement';
            $pesanan->payment_type = $pesanan->payment_type ?? $pesanan->metode_pembayaran;
            $pesanan->save();

            if (! $wasPaid && $pesanan->keripik) {
                $pesanan->keripik->decrement('stok', $pesanan->jumlah);
            }
        }

        return redirect()->route('checkout.success', $pesanan->id);
    }
}
