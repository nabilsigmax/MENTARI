<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::withCount('pesanans')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->paginate(15)->withQueryString();

        $totalUsers = User::count();
        $adminUsers = User::where('role', 'admin')->count();
        $customerUsers = User::where('role', 'customer')->count();

        return view('admin.users.index', compact(
            'users',
            'totalUsers',
            'adminUsers',
            'customerUsers',
        ));
    }

    public function show(User $user)
    {
        $orders = $user->pesanans()->with('keripik')->latest()->get();

        $totalSpent = (int) $orders->where('status', '!=', 'batal')->sum('total_harga');
        $totalOrders = $orders->count();

        return view('admin.users.show', compact('user', 'orders', 'totalSpent', 'totalOrders'));
    }
}
