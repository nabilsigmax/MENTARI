@props(['hasCart' => false])

<!-- TOP ANNOUNCEMENT BAR -->
<div class="bg-mentari-green text-white text-xs sm:text-sm py-2 px-4 font-medium tracking-wide overflow-hidden">
    <marquee behavior="scroll" direction="left" scrollamount="10">
         Garansi Kerenyahan 100% & Ter sertifikasi Halal MUI: Kami Menjamin Keripik Apel Khas Malang Tetap
        Renyah,
        Aman, dan Higienis Sampai ke Tangan Anda dengan Pengiriman Ekstra Aman ke Seluruh Kota di Indonesia!
    </marquee>
</div>

<!-- MAIN NAVBAR -->
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-stone-200/80 shadow-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="flex items-center justify-between h-20 gap-4">

            <!-- Logo Brand + Slogan (Klik Logo kembali ke Beranda) -->
            <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0 group" title="Kembali ke Beranda">
                <img src="{{ asset('images/logo.png') }}" alt="YeneRo Logo"
                    class="h-12 sm:h-14 w-auto object-contain transition group-hover:scale-105">

                <div class="hidden sm:block border-l border-stone-200 pl-3">
                    <span class="text-xs text-stone-500 font-bold tracking-wide block leading-tight">Oleh-Oleh Khas Malang</span>
                </div>
            </a>

            <!-- Actions (Transaksional & Akun) -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">

                <!-- Cart -->
                @if ($hasCart)
                    <button @click="cartOpen = true"
                        class="relative rounded-full p-2.5 text-stone-700 transition hover:bg-stone-100"
                        title="Keranjang">
                        <i data-lucide="shopping-bag" class="h-5 w-5"></i>
                        <span x-show="cartCount > 0" x-text="cartCount"
                            class="absolute right-1 top-1 flex h-4 w-4 items-center justify-center rounded-full bg-mentari-red text-[10px] font-bold text-white"></span>
                    </button>
                @else
                    <a href="{{ route('home') }}#produk"
                        class="relative rounded-full p-2.5 text-stone-700 transition hover:bg-stone-100"
                        title="Keranjang">
                        <i data-lucide="shopping-bag" class="h-5 w-5"></i>
                    </a>
                @endif

                <!-- Account Dropdown -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button @click="open = !open"
                        class="flex items-center gap-1.5 rounded-full p-2 sm:pl-2.5 sm:pr-3 text-stone-700 transition hover:bg-stone-100"
                        title="Akun">
                        <i data-lucide="user-circle" class="h-5 w-5"></i>
                        @auth
                            <span
                                class="hidden lg:block text-xs font-bold max-w-[100px] truncate">{{ auth()->user()->name }}</span>
                        @endauth
                        <i data-lucide="chevron-down" class="h-3.5 w-3.5 hidden sm:block"></i>
                    </button>

                    <div x-show="open" x-cloak x-transition
                        class="absolute right-0 mt-2 w-56 rounded-xl border border-stone-200 bg-white shadow-lg overflow-hidden text-xs">
                        @guest
                            <div class="p-2 space-y-1">
                                <a href="{{ route('orders.index') }}"
                                    class="flex items-center gap-2 rounded-lg px-3 py-2 font-bold text-stone-700 hover:bg-stone-50">
                                    <i data-lucide="package-search" class="h-3.5 w-3.5 text-mentari-red"></i>
                                    <span>Cek Pesanan</span>
                                </a>
                                <a href="{{ route('login') }}"
                                    class="block rounded-lg px-3 py-2 font-bold text-stone-700 hover:bg-stone-50">Masuk</a>
                                <a href="{{ route('register') }}"
                                    class="block rounded-lg bg-mentari-green px-3 py-2 font-bold text-white text-center hover:bg-mentari-green-dark">Daftar</a>
                            </div>
                        @endguest

                        @auth
                            <div class="px-4 py-3 border-b border-stone-100">
                                <p class="font-bold text-stone-800">{{ auth()->user()->name }}</p>
                                <p class="text-stone-500 text-[11px]">{{ auth()->user()->email }}</p>
                            </div>
                            <div class="p-2 space-y-1">
                                <a href="{{ route('orders.index') }}"
                                    class="flex items-center gap-2 rounded-lg px-3 py-2 font-bold text-stone-700 hover:bg-stone-50">
                                    <i data-lucide="package-search" class="h-3.5 w-3.5 text-mentari-red"></i>
                                    <span>Cek Pesanan</span>
                                </a>
                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('admin.keripik.index') }}"
                                        class="flex items-center gap-2 rounded-lg px-3 py-2 font-bold text-stone-700 hover:bg-stone-50">
                                        <i data-lucide="shield-check" class="h-3.5 w-3.5 text-mentari-red"></i>
                                        <span>Dashboard Admin</span>
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full text-left flex items-center gap-2 rounded-lg px-3 py-2 font-bold text-stone-700 hover:bg-red-50 hover:text-mentari-red">
                                        <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </div>
                        @endauth
                    </div>
                </div>

            </div>

        </div>
    </div>
</header>
