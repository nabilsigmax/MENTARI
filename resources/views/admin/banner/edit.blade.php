<x-layouts.admin title="Edit Banner">

    <div class="mb-6">
        <nav class="flex items-center gap-2 text-xs font-semibold text-stone-500 mb-2">
            <a href="{{ route('admin.banner.index') }}" class="hover:text-mentari-green">Banner</a>
            <span>/</span>
            <span class="text-stone-800">Edit Banner</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-black text-stone-900 tracking-tight">Edit Banner</h1>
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

    <div class="max-w-3xl bg-white rounded-3xl border border-stone-200/90 shadow-xs p-6 sm:p-8">
        <form method="POST" action="{{ route('admin.banner.update', $banner) }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="judul" class="block text-sm font-extrabold text-stone-900 mb-1">Judul Banner <span class="text-green-500">*</span></label>
                <input type="text" name="judul" id="judul" value="{{ old('judul', $banner->displayName()) }}" required
                    class="w-full px-4 py-3 rounded-2xl border border-stone-300 bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-mentari-green/30 focus:border-mentari-green">
            </div>

            <div>
                <label for="badge" class="block text-sm font-extrabold text-stone-900 mb-1">Badge</label>
                <input type="text" name="badge" id="badge" value="{{ old('badge', $banner->badge) }}"
                    class="w-full px-4 py-3 rounded-2xl border border-stone-300 bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-mentari-green/30 focus:border-mentari-green">
            </div>

            <div>
                <label for="judul_highlight" class="block text-sm font-extrabold text-stone-900 mb-1">Judul Sorotan</label>
                <input type="text" name="judul_highlight" id="judul_highlight" value="{{ old('judul_highlight', $banner->judul_highlight) }}"
                    class="w-full px-4 py-3 rounded-2xl border border-stone-300 bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-mentari-green/30 focus:border-mentari-green">
            </div>

            <div>
                <label for="teks_tombol" class="block text-sm font-extrabold text-stone-900 mb-1">Teks Tombol</label>
                <input type="text" name="teks_tombol" id="teks_tombol" value="{{ old('teks_tombol', $banner->teks_tombol) }}"
                    class="w-full px-4 py-3 rounded-2xl border border-stone-300 bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-mentari-green/30 focus:border-mentari-green">
            </div>

            <div>
                <label for="bg_start" class="block text-sm font-extrabold text-stone-900 mb-1">Warna Dasar Banner</label>
                <p class="text-xs text-stone-500 mb-2">Pilih satu warna, kombinasi warna lain akan dibuat otomatis.</p>
                <input type="color" name="bg_start" id="bg_start" value="{{ old('bg_start', $banner->bg_start ?: '#DC2626') }}" class="w-24 h-12 rounded-xl border border-stone-300">
            </div>

            <div>
                <label for="gambar_url" class="block text-sm font-extrabold text-stone-900 mb-1">URL Gambar</label>
                <input type="url" name="gambar_url" id="gambar_url" value="{{ old('gambar_url', $banner->displayImage()) }}"
                    class="w-full px-4 py-3 rounded-2xl border border-stone-300 bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-mentari-green/30 focus:border-mentari-green">
            </div>

            <div>
                <label for="gambar_file" class="block text-sm font-extrabold text-stone-900 mb-1">Upload Gambar Baru</label>
                <input type="file" name="gambar_file" id="gambar_file" accept="image/*"
                    class="w-full text-sm">
            </div>

            <div>
                <label for="deskripsi" class="block text-sm font-extrabold text-stone-900 mb-1">Deskripsi</label>
                <textarea name="deskripsi" id="deskripsi" rows="3"
                    class="w-full px-4 py-3 rounded-2xl border border-stone-300 bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-mentari-green/30 focus:border-mentari-green">{{ old('deskripsi', $banner->deskripsi ?? $banner->description ?? $banner->subtitle ?? $banner->subjudul) }}</textarea>
            </div>

            <div>
                <label for="tautan" class="block text-sm font-extrabold text-stone-900 mb-1">Tautan</label>
                <input type="url" name="tautan" id="tautan" value="{{ old('tautan', $banner->displayLink()) }}"
                    class="w-full px-4 py-3 rounded-2xl border border-stone-300 bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-mentari-green/30 focus:border-mentari-green">
            </div>

            <div>
                <label for="urutan" class="block text-sm font-extrabold text-stone-900 mb-1">Urutan</label>
                <input type="number" name="urutan" id="urutan" value="{{ old('urutan', $banner->displayOrder()) }}" min="0"
                    class="w-full px-4 py-3 rounded-2xl border border-stone-300 bg-white text-sm font-medium focus:outline-none focus:ring-2 focus:ring-mentari-green/30 focus:border-mentari-green">
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $banner->isActiveState()))
                    class="w-5 h-5 rounded-lg border-stone-300 text-mentari-green focus:ring-mentari-green">
                <label for="is_active" class="text-sm font-bold text-stone-900">Aktif</label>
            </div>

            <div class="pt-4 border-t border-stone-200 flex items-center gap-3">
                <button type="submit"
                    class="inline-flex items-center gap-2 bg-mentari-green hover:bg-mentari-green-dark text-white px-7 py-3.5 rounded-2xl font-bold text-sm shadow-md transition">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Perubahan</span>
                </button>
                <a href="{{ route('admin.banner.index') }}"
                    class="px-6 py-3.5 rounded-2xl bg-stone-200 hover:bg-stone-300 text-stone-700 font-bold text-sm transition">
                    Batal
                </a>
            </div>
        </form>
    </div>

</x-layouts.admin>
