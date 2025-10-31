@extends('layouts.waiter')

@section('title','Operasional • Detail Menu')
@section('header','Operasional • Detail Menu')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        {{-- Header --}}
        <div class="p-6 border-b border-slate-100 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">{{ $menu->name }}</h2>
                <p class="text-sm text-slate-600 mt-1">Detail informasi menu.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.menus.edit',$menu) }}" class="h-10 px-4 rounded-lg bg-slate-800 text-white hover:bg-slate-700 inline-flex items-center gap-2">
                    <i class="fa-solid fa-pen"></i> Edit
                </a>
                <a href="{{ route('admin.menus.index') }}" class="h-10 px-4 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center gap-2">
                    <i class="fa-solid fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        {{-- Body --}}
        <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Foto --}}
            <div>
                <img src="{{ $menu->photo_url }}" alt="{{ $menu->name }}"
                     class="w-full h-80 object-cover rounded-xl ring-1 ring-slate-200"
                     onerror="this.src='{{ asset('assets/placeholder-menu.jpg') }}'">
            </div>

            {{-- Info --}}
            <div class="space-y-5">
                <div>
                    <div class="text-sm text-slate-500 mb-1">Harga</div>
                    <div class="text-2xl font-bold text-emerald-600">Rp {{ number_format((float)$menu->price,0,',','.') }}</div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    {{-- Kategori --}}
                    @php
                        $cat = strtolower($menu->category ?? '');
                        $chip = [
                            'makanan' => 'bg-amber-50 text-amber-700 ring-amber-200',
                            'minuman' => 'bg-sky-50 text-sky-700 ring-sky-200',
                            'dessert' => 'bg-pink-50 text-pink-700 ring-pink-200',
                        ][$cat] ?? 'bg-slate-50 text-slate-700 ring-slate-200';
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold ring-1 {{ $chip }}">
                        <i class="fa-solid fa-tag text-xs"></i> <span class="capitalize">{{ $menu->category }}</span>
                    </span>

                    {{-- Status aktif --}}
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold ring-1
                        {{ $menu->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                        <i class="fa-solid {{ $menu->is_active ? 'fa-circle-check' : 'fa-circle' }} text-xs"></i>
                        {{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>

                    {{-- Halal --}}
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold ring-1
                        {{ $menu->halal ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-rose-200' }}">
                        <i class="fa-solid fa-seedling text-xs"></i>
                        {{ $menu->halal ? 'Halal' : 'Non Halal' }}
                    </span>
                </div>

                {{-- Kalori --}}
                <div>
                    <div class="text-sm text-slate-500 mb-1">Kalori</div>
                    <div class="text-slate-800 font-medium">{{ $menu->calories ? number_format($menu->calories) . ' kcal' : '—' }}</div>
                </div>

                {{-- Alergen (AMAN: tidak melempar array ke htmlspecialchars) --}}
                <div>
                    <div class="text-sm text-slate-500 mb-2">Alergen</div>
                    @php
                        $al = $menu->allergens; // sudah di-cast array/null
                        if (is_string($al)) {
                            // antisipasi data lama berbentuk string JSON atau CSV
                            $decoded = json_decode($al, true);
                            $al = json_last_error() === JSON_ERROR_NONE ? $decoded : preg_split('/[,;]+/', $al);
                        }
                        $al = is_array($al) ? array_values(array_filter(array_map('trim', $al), fn($x)=>$x!=='')) : [];
                    @endphp

                    @if(count($al))
                        <div class="flex flex-wrap gap-2">
                            @foreach($al as $tag)
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 ring-1 ring-slate-200">
                                    {{ $tag }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <div class="text-slate-600">—</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
