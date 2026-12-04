<x-layouts.admin title="Detail Pengguna">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-stone-800">Detail Pengguna</h1>
            <p class="text-stone-500 text-sm mt-1">Riwayat pembelian dan pesanan pengguna.</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 bg-stone-200 hover:bg-stone-300 text-stone-700 rounded-lg text-sm font-bold transition">Kembali</a>
    </div>

    <!-- User Info -->
    <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Nama</p>
                <p class="mt-1 font-bold text-stone-800">{{ $user->name }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Email</p>
                <p class="mt-1 text-stone-800">{{ $user->email }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Role</p>
                <p class="mt-1 font-bold text-stone-800">{{ ucfirst($user->role) }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Terdaftar</p>
                <p class="mt-1 text-stone-800">{{ $user->created_at?->format('d M Y H:i') }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Total Pesanan</p>
                <p class="mt-1 font-bold text-stone-800">{{ $totalOrders }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Total Belanja (non-batal)</p>
                <p class="mt-1 font-bold text-stone-800">Rp{{ number_format($totalSpent, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <!-- Orders -->
    <div class="bg-white border border-stone-200 rounded-xl overflow-hidden shadow-xs">
        <div class="px-6 py-4 border-b border-stone-200">
            <h2 class="text-lg font-bold text-stone-800">Riwayat Pesanan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-stone-50 border-b border-stone-200 text-xs uppercase tracking-wider text-stone-500">
                        <th class="px-6 py-4 font-semibold">ID</th>
                        <th class="px-6 py-4 font-semibold">Produk</th>
                        <th class="px-6 py-4 font-semibold">Jumlah</th>
                        <th class="px-6 py-4 font-semibold">Total</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                        <th class="px-6 py-4 font-semibold">Tanggal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-sm">
                    @forelse($orders as $pesanan)
                        <tr class="hover:bg-stone-50 transition">
                            <td class="px-6 py-4 font-medium text-stone-800 whitespace-nowrap">#{{ str_pad($pesanan->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-6 py-4 text-stone-800">{{ $pesanan->keripik->nama ?? 'Produk dihapus' }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ $pesanan->jumlah }} pcs</td>
                            <td class="px-6 py-4 font-bold text-stone-800">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-stone-100 text-stone-700">{{ $pesanan->status }}</span>
                            </td>
                            <td class="px-6 py-4 text-stone-500 text-xs">{{ $pesanan->created_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-stone-500">Belum ada pesanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
