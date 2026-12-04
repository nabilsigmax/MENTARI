<?php

use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\KategoriController as AdminKategoriController;
use App\Http\Controllers\Admin\KeripikController as AdminKeripikController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\Admin\UlasanController as AdminUlasanController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\KeripikController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\PesananSayaController;
use App\Http\Controllers\UlasanController;
use App\Http\Controllers\UserDashboardController;
use App\Models\Banner;
use App\Models\Kategori;
use App\Models\Keripik;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $categories = Kategori::orderBy('nama')->pluck('nama');

    $keripiks = Keripik::where('is_active', true)
        ->whereIn('kategori', $categories)
        ->latest()
        ->get();

    $banners = Banner::query()
        ->where(function ($q) {
            $q->where('is_active', true)->orWhere('active', true);
        })
        ->orderBy('urutan')
        ->orderBy('order')
        ->orderBy('position')
        ->latest()
        ->get();

    return view('welcome', compact('keripiks', 'categories', 'banners'));
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [AuthenticatedSessionController::class, 'createRegistration'])->name('register');
    Route::post('/register', [AuthenticatedSessionController::class, 'register'])->name('register.store');
});

// Route untuk pengunjung umum melihat detail keripik
Route::get('/keripik/{keripik}', [KeripikController::class, 'show'])->name('keripik.show');

// Chat routes for customers (public, no auth required)
Route::get('/chat/messages', [ChatController::class, 'messages'])->name('chat.messages');
Route::post('/chat/send', [ChatController::class, 'send'])->name('chat.send');

// Midtrans notification webhook (public, server-to-server; no auth/CSRF)
Route::post('/midtrans/notification', [MidtransNotificationController::class, 'handle'])
    ->name('midtrans.notification')
    ->withoutMiddleware([ValidateCsrfToken::class]);

// Akses yang Membutuhkan Login (Checkout, Pesanan, & Logout)
Route::middleware('auth')->group(function (): void {
    // Checkout Routes
    Route::get('/checkout/cart', [CheckoutController::class, 'cart'])->name('checkout.cart');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/success/{pesanan}', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/checkout/payment/{pesanan}', [CheckoutController::class, 'payment'])->name('checkout.payment');
    Route::post('/checkout/simulate/{pesanan}', [CheckoutController::class, 'simulate'])->name('checkout.simulate');

    // Pesanan Saya Route (Pengganti Cek Pesanan)
    Route::get('/pesanan-saya', [PesananSayaController::class, 'index'])->name('orders.index');
    Route::get('/pesanan-saya/{pesanan}', [PesananSayaController::class, 'show'])->name('orders.show');
    Route::post('/pesanan-saya/{pesanan}/batal', [PesananSayaController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan-saya/{pesanan}/sync', [PesananSayaController::class, 'sync'])->name('orders.sync');

    // Ulasan produk
    Route::post('/keripik/{keripik}/ulasan', [UlasanController::class, 'store'])->name('ulasan.store');
    Route::delete('/ulasan/{ulasan}', [UlasanController::class, 'destroy'])->name('ulasan.destroy');

    // Dashboard pengguna
    Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('dashboard');

    // Logout
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

// Admin routes
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function (): void {
    Route::redirect('/', '/admin/dashboard');
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/pdf', [AdminDashboardController::class, 'exportPdf'])->name('dashboard.pdf');
    Route::resource('keripik', AdminKeripikController::class);
    Route::resource('banner', AdminBannerController::class);
    Route::resource('kategori', AdminKategoriController::class)->except(['create', 'show']);
    Route::resource('pesanan', PesananController::class)->except(['create', 'store', 'destroy']);
    Route::resource('ulasan', AdminUlasanController::class)->only(['index', 'destroy']);
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::get('/aktivitas', [AdminActivityController::class, 'index'])->name('activity.index');

    // Admin chat
    Route::get('/chat', [AdminChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/{chatSession}', [AdminChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{chatSession}/reply', [AdminChatController::class, 'reply'])->name('chat.reply');
    Route::delete('/chat/{chatSession}', [AdminChatController::class, 'destroy'])->name('chat.destroy');
});
