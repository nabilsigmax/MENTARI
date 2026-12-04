<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - YeneRo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { mentari: { red: '#EE4D2D', 'red-dark': '#D73211', green: '#16A34A', 'green-dark': '#15803D' } } } } }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak]{display:none !important;}
    </style>
</head>
<body class="min-h-screen bg-gray-100 font-sans text-stone-800">
    <x-site-header />

    <main class="flex items-center justify-center min-h-[calc(100vh-140px)] p-4">
    <div class="w-full max-w-sm bg-white rounded-xl shadow-md p-6">
        <div class="text-center mb-6">
            <a href="{{ url('/') }}" class="inline-block">
                <img src="{{ asset('images/logo.png') }}" alt="YeneRo" class="h-10 mx-auto">
            </a>
            <h1 class="mt-3 text-xl font-bold text-stone-800">Daftar</h1>
            <p class="text-sm text-stone-500">Buat akun baru</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4" x-data="{ showPassword: false, showConfirm: false }">
            @csrf
            <div>
                <label for="name" class="block text-sm font-medium text-stone-700 mb-1">Nama lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                    class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-mentari-green focus:border-mentari-green"
                    placeholder="Nama Anda">
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-stone-700 mb-1">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                    class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-mentari-green focus:border-mentari-green"
                    placeholder="email@yenoro.id">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-stone-700 mb-1">Kata sandi</label>
                <div class="relative">
                    <input id="password" name="password" :type="showPassword ? 'text' : 'password'" required autocomplete="new-password"
                        class="w-full border border-stone-300 rounded-lg px-3 py-2 pr-10 text-sm focus:outline-none focus:ring-1 focus:ring-mentari-green focus:border-mentari-green"
                        placeholder="Minimal 8 karakter">
                    <button type="button" @click="showPassword = !showPassword" class="absolute right-2 top-1/2 -translate-y-1/2 text-stone-400">
                        <i data-lucide="eye" x-show="!showPassword" class="w-4 h-4"></i>
                        <i data-lucide="eye-off" x-show="showPassword" x-cloak class="w-4 h-4"></i>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-stone-700 mb-1">Konfirmasi kata sandi</label>
                <div class="relative">
                    <input id="password_confirmation" name="password_confirmation" :type="showConfirm ? 'text' : 'password'" required autocomplete="new-password"
                        class="w-full border border-stone-300 rounded-lg px-3 py-2 pr-10 text-sm focus:outline-none focus:ring-1 focus:ring-mentari-green focus:border-mentari-green"
                        placeholder="Ulangi kata sandi">
                    <button type="button" @click="showConfirm = !showConfirm" class="absolute right-2 top-1/2 -translate-y-1/2 text-stone-400">
                        <i data-lucide="eye" x-show="!showConfirm" class="w-4 h-4"></i>
                        <i data-lucide="eye-off" x-show="showConfirm" x-cloak class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="w-full bg-mentari-green hover:bg-mentari-green-dark text-white font-bold py-2 rounded-lg text-sm transition">
                Daftar
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-stone-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-bold text-mentari-red hover:underline">Masuk</a>
        </p>
        <p class="mt-2 text-center text-xs text-stone-400">
            <a href="{{ url('/') }}" class="hover:text-stone-600">Kembali ke beranda</a>
        </p>
    </div>
    </main>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => lucide.createIcons());
        document.addEventListener('alpine:initialized', () => lucide.createIcons());
    </script>
</body>
</html>