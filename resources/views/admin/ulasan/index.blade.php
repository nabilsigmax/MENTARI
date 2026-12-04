<x-layouts.admin title="Kelola Ulasan">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-stone-800">Daftar Ulasan</h1>
            <p class="text-stone-500 text-sm mt-1">Moderasi ulasan produk.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white p-4 rounded-xl border border-stone-200 mb-6 shadow-xs flex flex-col sm:flex-row gap-4 justify-between items-center">
        <form action="{{ route('admin.ulasan.index') }}" method="GET" class="flex flex-1 w-full gap-2">
            <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="h-4 w-4 text-stone-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" class="block w-full pl-10 pr-3 py-2 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-mentari-red focus:border-mentari-red" placeholder="Cari produk, user, atau komentar...">
            </div>
            <button type="submit" class="bg-stone-900 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-black transition">Cari</button>
            @if(request('search'))
                <a href="{{ route('admin.ulasan.index') }}" class="px-4 py-2 bg-stone-200 hover:bg-stone-300 text-stone-700 rounded-lg text-sm font-bold transition">Reset</a>
            @endif
        </form>
    </div>

    <div class="bg-white border border-stone-200 rounded-xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-stone-50 border-b border-stone-200 text-xs uppercase tracking-wider text-stone-500">
                        <th class="px-6 py-4 font-semibold">Produk</th>
                        <th class="px-6 py-4 font-semibold">User</th>
                        <th class="px-6 py-4 font-semibold">Rating</th>
                        <th class="px-6 py-4 font-semibold">Komentar</th>
                        <th class="px-6 py-4 font-semibold">Tanggal</th>
                        <th class="px-6 py-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-sm">
                    @forelse($ulasans as $ulasan)
                        <tr class="hover:bg-stone-50 transition">
                            <td class="px-6 py-4 font-medium text-stone-900">{{ $ulasan->keripik->nama ?? '-' }}</td>
                            <td class="px-6 py-4 text-stone-700">{{ $ulasan->user->name ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <span class="font-bold text-amber-500">{{ $ulasan->rating }}</span>/5
                            </td>
                            <td class="px-6 py-4 text-stone-600 max-w-xs truncate">{{ $ulasan->komentar ?: '-' }}</td>
                            <td class="px-6 py-4 text-stone-500 whitespace-nowrap">{{ $ulasan->created_at->translatedFormat('d M Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                <form action="{{ route('admin.ulasan.destroy', $ulasan) }}" method="POST" onsubmit="return confirm('Hapus ulasan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bg-red-100 hover:bg-red-200 text-red-700 px-3 py-1.5 rounded-lg text-xs font-bold transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-stone-500">
                                <i data-lucide="inbox" class="h-10 w-10 mx-auto text-stone-300 mb-3"></i>
                                <p>Belum ada ulasan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($ulasans->hasPages())
            <div class="px-6 py-4 border-t border-stone-200">
                {{ $ulasans->links() }}
            </div>
        @endif
    </div>
</x-layouts.admin>