@extends('layouts.admin')
@section('title', 'Operasional • Edit Menu')
@section('header', 'Operasional • Edit Menu')

@php
    $allergensText = is_array($menu->allergens) ? implode(', ', $menu->allergens) : (string) ($menu->allergens ?? '');
@endphp

@section('content')
    <div class="max-w-5xl mx-auto">
        <form action="{{ route('admin.menus.update', $menu) }}" method="POST" enctype="multipart/form-data"
            class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            @csrf
            @method('PUT')

            <div class="p-6 border-b border-slate-100">
                <h2 class="text-lg font-semibold text-slate-900">Edit Menu</h2>
                <p class="text-sm text-slate-600 mt-1">Perbarui informasi menu {{ $menu->name }}</p>
            </div>

            <div class="p-6">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Left Column --}}
                    <div class="space-y-4">
                        {{-- Nama Menu --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">
                                Nama Menu <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name', $menu->name) }}" required
                                class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring focus:ring-gold-leaf/20 transition">
                            @error('name')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Kategori --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">
                                Kategori <span class="text-rose-500">*</span>
                            </label>
                            <select name="category" required
                                class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring focus:ring-gold-leaf/20 transition">
                                <option value="makanan" @selected(old('category', $menu->category) === 'makanan')>Makanan</option>
                                <option value="minuman" @selected(old('category', $menu->category) === 'minuman')>Minuman</option>
                                <option value="dessert" @selected(old('category', $menu->category) === 'dessert')>Dessert</option>
                            </select>
                            @error('category')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Harga --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">
                                Harga <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-600">Rp</span>
                                <input type="number" name="price" value="{{ old('price', $menu->price) }}" min="0"
                                    step="1000" required
                                    class="w-full pl-10 rounded-lg border-slate-300 focus:border-gold-leaf focus:ring focus:ring-gold-leaf/20 transition">
                            </div>
                            @error('price')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        
                        {{-- Status & Halal --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-2">Status Menu</label>
                            <div class="flex items-center gap-6">
                                {{-- is_active --}}
                                <input type="hidden" name="is_active" value="0">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1"
                                        class="rounded border-slate-300 text-gold-leaf focus:ring-gold-leaf/20"
                                        @checked(old('is_active', $menu->is_active))>
                                    <span class="text-sm text-slate-700">Aktif</span>
                                </label>

                                {{-- halal --}}
                                <input type="hidden" name="halal" value="0">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="halal" value="1"
                                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-600/20"
                                        @checked(old('halal', $menu->halal))>
                                    <span class="text-sm text-slate-700">Halal</span>
                                </label>
                            </div>
                        </div>

                        {{-- Allergen --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">
                                Allergen <span class="text-xs text-slate-500">(opsional)</span>
                            </label>
                            <input type="text" name="allergens" value="{{ old('allergens', $allergensText) }}"
                                class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring focus:ring-gold-leaf/20 transition"
                                placeholder="Contoh: kacang, susu, gluten">
                            <p class="text-xs text-slate-500 mt-1">Pisahkan dengan koma jika lebih dari satu</p>
                            @error('allergens')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Kalori --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">
                                Kalori <span class="text-xs text-slate-500">(opsional)</span>
                            </label>
                            <div class="relative">
                                <input type="number" name="calories" value="{{ old('calories', $menu->calories) }}"
                                    min="0"
                                    class="w-full pr-12 rounded-lg border-slate-300 focus:border-gold-leaf focus:ring focus:ring-gold-leaf/20 transition">
                                <span
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-600 text-sm">kcal</span>
                            </div>
                            @error('calories')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Right Column - Photo --}}
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Foto Menu</label>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            {{-- Current Photo --}}
                            <div class="relative">
                                <img id="photoPreview" src="{{ $menu->photo_url ?? asset('assets/placeholder-menu.jpg') }}"
                                    class="w-full h-64 object-cover rounded-lg ring-1 ring-slate-200"
                                    alt="{{ $menu->name }}">

                                {{-- Overlay on hover --}}
                                <div
                                    class="absolute inset-0 bg-black/50 opacity-0 hover:opacity-100 transition-opacity rounded-lg flex items-center justify-center">
                                    <p class="text-white text-sm font-medium">Klik "Pilih File" untuk mengubah</p>
                                </div>
                            </div>

                            {{-- Upload New Photo --}}
                            <div class="mt-3">
                                <input type="file" name="photo" id="photoInput"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="block w-full text-sm text-slate-600
                                        file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0
                                        file:bg-slate-800 file:text-white file:font-semibold
                                        hover:file:bg-slate-700 file:transition file:cursor-pointer">
                                <p class="text-xs text-slate-500 mt-2">
                                    <i class="fa-solid fa-info-circle"></i>
                                    Upload foto baru untuk mengganti foto saat ini. JPG, PNG, atau WEBP (Maks. 3MB)
                                </p>
                            </div>

                            @error('photo')
                                <p class="text-sm text-rose-600 mt-2">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Actions --}}
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                <a href="{{ route('admin.menus.index') }}"
                    class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 transition inline-flex items-center justify-center font-medium">
                    <i class="fa-solid fa-arrow-left mr-2"></i> Kembali
                </a>
                <button type="submit"
                    class="h-10 px-6 rounded-lg bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95 transition inline-flex items-center justify-center gap-2">
                    <i class="fa-solid fa-save"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            const photoInput = document.getElementById('photoInput');
            const photoPreview = document.getElementById('photoPreview');

            photoInput.addEventListener('change', function(e) {
                const file = e.target.files?.[0];
                if (!file) return;

                // Validate file size (3MB)
                if (file.size > 3 * 1024 * 1024) {
                    Swal.fire({
                        icon: 'error',
                        title: 'File Terlalu Besar',
                        text: 'Ukuran file maksimal 3MB'
                    });
                    this.value = '';
                    return;
                }

                // Validate file type
                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Format File Salah',
                        text: 'Hanya menerima file JPG, PNG, atau WEBP'
                    });
                    this.value = '';
                    return;
                }

                // Preview
                const reader = new FileReader();
                reader.onload = function(ev) {
                    photoPreview.src = ev.target.result;
                };
                reader.readAsDataURL(file);
            });
        </script>
    @endpush
@endsection
