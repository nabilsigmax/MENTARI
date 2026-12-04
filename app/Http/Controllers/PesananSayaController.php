<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PesananSayaController extends Controller
{
    /**
     * Menampilkan semua riwayat pesanan milik user yang sedang login
     */
    public function index(): View
    {
        // Tarik semua data pesanan milik user yang login beserta relasi keripiknya,
        // diurutkan dari yang paling baru (latest)
        $pesanans = Pesanan::with('keripik')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        // Sinkronkan status dengan Midtrans (webhook bisa terlewat karena localhost)
        foreach ($pesanans as $pesanan) {
            $pesanan->syncStatusFromMidtrans();
        }

        // Kembalikan ke view
        return view('pesanan-saya.index', [
            'pesanans' => $pesanans,
        ]);
    }

    public function show(Pesanan $pesanan): View
    {
        abort_unless($pesanan->user_id === Auth::id(), 403);

        $pesanan->syncStatusFromMidtrans();
        $pesanan->load('keripik');

        ActivityLog::record('view_order', "Melihat detail pesanan #{$pesanan->id}.", $pesanan);

        return view('pesanan-saya.show', [
            'pesanan' => $pesanan,
        ]);
    }

    public function cancel(Pesanan $pesanan)
    {
        abort_unless($pesanan->user_id === Auth::id(), 403);

        if ($pesanan->status !== 'pending') {
            return back()->with('error', 'Pesanan tidak dapat dibatalkan.');
        }

        $pesanan->status = 'batal';
        $pesanan->save();

        ActivityLog::record('cancel_order', "Membatalkan pesanan #{$pesanan->id}.", $pesanan);

        return back()->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function sync(Pesanan $pesanan, Request $request)
    {
        abort_unless($pesanan->user_id === Auth::id(), 403);

        $changed = $pesanan->syncStatusFromMidtrans();
        $pesanan->refresh();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'changed' => $changed,
                'status' => $pesanan->status,
                'label' => $pesanan->statusLabel(),
            ]);
        }

        return back()->with('success', $changed ? 'Status pembayaran diperbarui.' : 'Status pembayaran belum berubah.');
    }
}
