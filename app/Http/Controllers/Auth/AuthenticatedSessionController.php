<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->validated(), $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        $request->session()->regenerate();

        ActivityLog::record('login', 'Pengguna masuk ke sistem.');

        return to_route(Auth::user()->isAdmin() ? 'admin.keripik.index' : 'home');
    }

    public function createRegistration(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([...$request->validated(), 'role' => 'customer']);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        ActivityLog::record('register', 'Pengguna baru mendaftar.', $user);

        return to_route('home')->with('success', 'Akun berhasil dibuat. Selamat datang!');
    }

    public function destroy(Request $request): RedirectResponse
    {
        ActivityLog::record('logout', 'Pengguna keluar dari sistem.');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
