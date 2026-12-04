<x-layouts.admin title="Banner">

    <div class="mb-8 flex items-center justify-between gap-4">
        <div>
            <nav class="flex items-center gap-2 text-xs font-semibold text-stone-500 mb-2">
                <a href="{{ route('admin.keripik.index') }}" class="hover:text-mentari-green">Katalog Keripik</a>
                <span>/</span>
                <span class="text-stone-800">Banner</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-black text-stone-900 tracking-tight">Banner</h1>
            <p class="text-stone-500 text-sm mt-1">Kelola banner yang tampil di halaman utama.</p>
        </div>
        <a href="{{ route('admin.banner.create') }}"
            class="inline-flex items-center gap-2 bg-mentari-green hover:bg-mentari-green-dark text-white px-5 py-3 rounded-2xl font-bold text-sm shadow-md transition">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Banner</span>
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-800 shadow-xs">
            <ul class="list-disc pl-5 space-y-1 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="bg-white rounded-3xl border border-stone-200/90 shadow-xs overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-stone-200/80 bg-stone-50/50 flex items-center justify-between gap-3">
            <h2 class="font-extrabold text-stone-900 text-sm">Daftar Banner</h2>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                {{ $banners->total() }} banner
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-100/70 text-[11px] font-black uppercase tracking-wider text-stone-500 border-b border-stone-200/80">
                    <tr>
                        <th class="py-3.5 px-5">Banner</th>
                        <th class="py-3.5 px-4">Tautan</th>
                        <th class="py-3.5 px-4">Urutan</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($banners as $banner)
                        <tr class="hover:bg-stone-50/70 transition">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    @if ($banner->displayImage())
                                        <img src="{{ $banner->displayImage() }}" alt="{{ $banner->displayName() }}" class="w-16 h-10 object-contain rounded-lg border border-stone-200">
                                    @else
                                        <div class="w-16 h-10 rounded-lg bg-stone-100 flex items-center justify-center text-stone-400">
                                            <i data-lucide="image" class="w-4 h-4"></i>
                                        </div>
                                    @endif
                                    <span class="font-extrabold text-stone-900">{{ $banner->displayName() }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-4 text-xs text-stone-600">{{ $banner->displayLink() ?? '-' }}</td>
                            <td class="py-4 px-4">{{ $banner->displayOrder() }}</td>
                            <td class="py-4 px-4">
                                @if ($banner->isActiveState())
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-green-50 text-green-700">Aktif</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-stone-100 text-stone-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.banner.edit', $banner) }}"
                                        class="inline-flex items-center gap-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 px-3 py-1.5 rounded-xl text-xs font-bold transition">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                        <span>Edit</span>
                                    </a>

                                    <form method="POST" action="{{ route('admin.banner.destroy', $banner) }}"
                                        onsubmit="return confirm('Hapus banner ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex items-center gap-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 px-3 py-1.5 rounded-xl text-xs font-bold transition">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-16 text-center text-stone-500">
                                <i data-lucide="image" class="w-12 h-12 text-stone-300 mx-auto mb-3"></i>
                                <h4 class="text-base font-bold text-stone-800">Belum ada banner</h4>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-5 border-t border-stone-200/80">
            {{ $banners->links() }}
        </div>
    </section>

</x-layouts.admin>
