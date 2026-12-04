<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Auth;

class UserDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $orders = Pesanan::with('keripik')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        $activities = ActivityLog::where('user_id', $user->id)
            ->latest()
            ->limit(20)
            ->get();

        ActivityLog::record('view_user_dashboard', 'Pengguna membuka dashboard akun.');

        return view('dashboard.index', [
            'user' => $user,
            'orders' => $orders,
            'activities' => $activities,
        ]);
    }
}
