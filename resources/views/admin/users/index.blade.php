<x-layouts.admin title="Kelola Pengguna">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-stone-800">Daftar Pengguna</h1>
            <p class="text-stone-500 text-sm mt-1">Pantau akun pengguna terdaftar di YeneRo.</p>
        </div>
    </div>

    <!-- Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Total Pengguna</p>
            <p class="mt-2 text-2xl font-black text-stone-800">{{ $totalUsers }}</p>
        </div>
        <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Admin</p>
            <p class="mt-2 text-2xl font-black text-stone-800">{{ $adminUsers }}</p>
        </div>
        <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Pelanggan</p>
            <p class="mt-2 text-2xl font-black text-stone-800">{{ $customerUsers }}</p>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="bg-white p-4 rounded-xl border border-stone-200 mb-6 shadow-xs flex flex-col sm:flex-row gap-4 justify-between items-center">
        <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-1 w-full gap-2">
            <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="h-4 w-4 text-stone-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" class="block w-full pl-10 pr-3 py-2 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-mentari-red focus:border-mentari-red" placeholder="Cari nama atau email...">
            </div>
            <select name="role" class="border border-stone-200 rounded-lg text-sm px-3 py-2 focus:outline-none focus:ring-1 focus:ring-mentari-red">
                <option value="">Semua Role</option>
                <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="customer" {{ request('role') == 'customer' ? 'selected' : '' }}>Pelanggan</option>
            </select>
            <button type="submit" class="bg-stone-900 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-black transition">Filter</button>
            @if(request('search') || request('role'))
                <a href="{{ route('admin.users.index') }}" class="px-4 py-2 bg-stone-200 hover:bg-stone-300 text-stone-700 rounded-lg text-sm font-bold transition">Reset</a>
            @endif
        </form>
    </div>

    <div class="bg-white border border-stone-200 rounded-xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-stone-50 border-b border-stone-200 text-xs uppercase tracking-wider text-stone-500">
                        <th class="px-6 py-4 font-semibold">ID</th>
                        <th class="px-6 py-4 font-semibold">Nama</th>
                        <th class="px-6 py-4 font-semibold">Email</th>
                        <th class="px-6 py-4 font-semibold">Role</th>
                        <th class="px-6 py-4 font-semibold">Pesanan</th>
                        <th class="px-6 py-4 font-semibold">Terdaftar</th>
                        <th class="px-6 py-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-sm">
                    @forelse($users as $user)
                        <tr class="hover:bg-stone-50 transition">
                            <td class="px-6 py-4 text-stone-900 font-medium whitespace-nowrap">#{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-stone-900">{{ $user->name }}</div>
                            </td>
                            <td class="px-6 py-4 text-stone-600">{{ $user->email }}</td>
                            <td class="px-6 py-4">
                                @if($user->role === 'admin')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700">Admin</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-stone-100 text-stone-700">Pelanggan</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-stone-600">{{ $user->pesanans_count }}</td>
                            <td class="px-6 py-4 text-stone-500 text-xs">{{ $user->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.users.show', $user) }}" class="text-xs font-bold text-mentari-red hover:underline">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-stone-500">Belum ada pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="px-6 py-4 border-t border-stone-200">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</x-layouts.admin>
