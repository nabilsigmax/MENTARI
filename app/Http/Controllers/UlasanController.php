<?php

namespace App\Http\Controllers;

use App\Models\Keripik;
use App\Models\Ulasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UlasanController extends Controller
{
    public function store(Request $request, Keripik $keripik)
    {
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'komentar' => 'nullable|string|max:1000',
        ]);

        Ulasan::updateOrCreate(
            [
                'keripik_id' => $keripik->id,
                'user_id' => Auth::id(),
            ],
            [
                'rating' => $validated['rating'],
                'komentar' => $validated['komentar'] ?? null,
            ]
        );

        return redirect()->route('keripik.show', $keripik)
            ->with('success', 'Ulasan berhasil disimpan.');
    }

    public function destroy(Ulasan $ulasan)
    {
        $user = Auth::user();

        abort_unless($user && ($user->isAdmin() || $ulasan->user_id === $user->id), 403);

        $keripik = $ulasan->keripik;
        $ulasan->delete();

        return redirect()->route('keripik.show', $keripik)
            ->with('success', 'Ulasan berhasil dihapus.');
    }
}
