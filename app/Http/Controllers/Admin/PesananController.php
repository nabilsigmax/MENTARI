<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $query = Pesanan::with('keripik')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_pembeli', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhere('nomor_resi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $pesanans = $query->paginate(10)->withQueryString();

        return view('admin.pesanan.index', compact('pesanans'));
    }

    public function show(Pesanan $pesanan)
    {
        $pesanan->load('keripik');

        return view('admin.pesanan.show', compact('pesanan'));
    }

    public function update(Request $request, Pesanan $pesanan)
    {
        $validated = $request->validate([
            'status' => 'required|in:'.implode(',', Pesanan::STATUSES),
            'nomor_resi' => 'nullable|string|max:100',
            'tanggal_dikirim' => 'nullable|date',
            'tanggal_diterima' => 'nullable|date|after_or_equal:tanggal_dikirim',
            'estimasi_tiba' => 'nullable|date|after_or_equal:tanggal_dikirim',
        ]);

        $newStatus = $validated['status'];

        if (! $pesanan->canTransitionTo($newStatus)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Perubahan status tidak valid. Pesanan tidak boleh melompat ke status tersebut.');
        }

        // Jangan proses ulang pesanan yang sudah selesai/dibatalkan (selain update data kirim)
        if (in_array($pesanan->status, [Pesanan::STATUS_SELESAI, Pesanan::STATUS_BATAL], true)
            && $newStatus !== $pesanan->status) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Pesanan yang sudah selesai/dibatalkan tidak dapat diubah statusnya.');
        }

        DB::transaction(function () use ($pesanan, $validated, $newStatus) {
            $data = [
                'status' => $newStatus,
                'nomor_resi' => $validated['nomor_resi'] ?? $pesanan->nomor_resi,
                'tanggal_dikirim' => $validated['tanggal_dikirim'] ?? $pesanan->tanggal_dikirim,
                'tanggal_diterima' => $validated['tanggal_diterima'] ?? $pesanan->tanggal_diterima,
                'estimasi_tiba' => $validated['estimasi_tiba'] ?? $pesanan->estimasi_tiba,
            ];

            // Otomatis isi tanggal pengiriman saat status menjadi dikirim
            if ($newStatus === Pesanan::STATUS_DIKIRIM && empty($data['tanggal_dikirim'])) {
                $data['tanggal_dikirim'] = now()->toDateString();
            }

            // Otomatis isi tanggal diterima saat status menjadi selesai
            if ($newStatus === Pesanan::STATUS_SELESAI && empty($data['tanggal_diterima'])) {
                $data['tanggal_diterima'] = now()->toDateString();
            }

            // Jika dibatalkan, bersihkan data pengiriman opsional? Biarkan apa adanya.

            $pesanan->update($data);
        });

        return redirect()->back()->with('success', 'Status pesanan berhasil diperbarui.');
    }
}
