<x-layouts.admin title="Aktivitas Pengguna">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-stone-800">Aktivitas Pengguna</h1>
            <p class="text-stone-500 text-sm mt-1">Pantau aktivitas yang dilakukan pengguna di website.</p>
        </div>
    </div>

    <!-- Filter -->
    <div class="bg-white p-4 rounded-xl border border-stone-200 mb-6 shadow-xs">
        <form action="{{ route('admin.activity.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3 items-center">
            <div class="relative flex-1 w-full max-w-md">
                <select name="user_id" class="w-full border border-stone-200 rounded-lg text-sm px-3 py-2 focus:outline-none focus:ring-1 focus:ring-mentari-red">
                    <option value="">Semua Pengguna</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <select name="action" class="border border-stone-200 rounded-lg text-sm px-3 py-2 focus:outline-none focus:ring-1 focus:ring-mentari-red">
                <option value="">Semua Aksi</option>
                @foreach($actions as $a)
                    <option value="{{ $a }}" {{ request('action') == $a ? 'selected' : '' }}>{{ $a }}</option>
                @endforeach
            </select>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="border border-stone-200 rounded-lg text-sm px-3 py-2 focus:outline-none focus:ring-1 focus:ring-mentari-red">
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="border border-stone-200 rounded-lg text-sm px-3 py-2 focus:outline-none focus:ring-1 focus:ring-mentari-red">
            <button type="submit" class="bg-stone-900 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-black transition">Filter</button>
            @if(request('user_id') || request('action') || request('date_from') || request('date_to'))
                <a href="{{ route('admin.activity.index') }}" class="px-4 py-2 bg-stone-200 hover:bg-stone-300 text-stone-700 rounded-lg text-sm font-bold transition">Reset</a>
            @endif
        </form>
    </div>

    <div class="bg-white border border-stone-200 rounded-xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-stone-50 border-b border-stone-200 text-xs uppercase tracking-wider text-stone-500">
                        <th class="px-6 py-4 font-semibold">Waktu</th>
                        <th class="px-6 py-4 font-semibold">Pengguna</th>
                        <th class="px-6 py-4 font-semibold">Aksi</th>
                        <th class="px-6 py-4 font-semibold">Deskripsi</th>
                        <th class="px-6 py-4 font-semibold">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-sm">
                    @forelse($logs as $log)
                        <tr class="hover:bg-stone-50 transition">
                            <td class="px-6 py-4 text-stone-500 text-xs whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-6 py-4">
                                @if($log->user)
                                    <div class="font-medium text-stone-900">{{ $log->user->name }}</div>
                                    <div class="text-stone-500 text-xs">{{ $log->user->email }}</div>
                                @else
                                    <span class="text-stone-400 italic">Tamu</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-stone-100 text-stone-700">{{ $log->action }}</span>
                            </td>
                            <td class="px-6 py-4 text-stone-600">{{ $log->description ?? '-' }}</td>
                            <td class="px-6 py-4 text-stone-500 text-xs">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-stone-500">Belum ada aktivitas tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-stone-200">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</x-layouts.admin>
