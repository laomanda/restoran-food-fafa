@extends('layouts.waiter')

@section('title', 'Operasional • Menu')
@section('header', 'Menu')

@php
    $q = request('q', '');
    $cat = request('category', '');

    $cats = ['' => 'Semua', 'makanan' => 'Makanan', 'minuman' => 'Minuman', 'dessert' => 'Dessert'];

    // warna kategori
    $catColor = [
        'makanan' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'minuman' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'dessert' => 'bg-pink-50 text-pink-700 ring-pink-200',
        '' => 'bg-slate-50 text-slate-700 ring-slate-200',
    ];

    // helper untuk mempertahankan query selain page
    function keepQuery($overrides = [])
    {
        return array_filter(array_merge(request()->except('page'), $overrides), fn($v) => $v !== '' && $v !== null);
    }
@endphp

@section('content')
    {{-- ===== Card Statistik (Versi Berwarna) ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-6">
        {{-- Card Total Menu --}}
        <div class="bg-indigo-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-utensils"></i>
            </div>
            <div>
                <p class="text-indigo-100 text-sm">Total Menu</p>
                <span class="text-3xl font-bold">{{ number_format($totalMenus) }}</span>
            </div>
        </div>

        {{-- Card Berdasarkan Kategori --}}
        <div class="bg-orange-500 text-white rounded-2xl shadow-lg p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="h-12 w-12 rounded-full bg-white/20 text-2xl grid place-items-center">
                    <i class="fa-solid fa-tags"></i>
                </div>
                <p class="font-bold">Berdasarkan Kategori</p>
            </div>
            <div class="space-y-2 text-sm text-orange-100">
                <div class="flex justify-between items-center">
                    <span>Makanan</span>
                    <span class="font-bold text-white">{{ number_format($totalMakanan) }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span>Minuman</span>
                    <span class="font-bold text-white">{{ number_format($totalMinuman) }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span>Dessert</span>
                    <span class="font-bold text-white">{{ number_format($totalDessert) }}</span>
                </div>
            </div>
        </div>

        {{-- Card Berdasarkan Kehalalan --}}
        <div class="bg-emerald-600 text-white rounded-2xl shadow-lg p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="h-12 w-12 rounded-full bg-white/20 text-2xl grid place-items-center">
                    <i class="fa-solid fa-seedling"></i>
                </div>
                <p class="font-bold">Berdasarkan Kehalalan</p>
            </div>
            <div class="space-y-2 text-sm text-emerald-100">
                <div class="flex justify-between items-center">
                    <span><i class="fa-solid fa-check mr-2"></i>Halal</span>
                    <span class="font-bold text-white">{{ number_format($totalHalal) }}</span>
                </div>
                <div class="flex justify-between items-center text-rose-200">
                    <span><i class="fa-solid fa-times mr-2"></i>Non Halal</span>
                    <span class="font-bold text-white">{{ number_format($totalNonHalal) }}</span>
                </div>
            </div>
        </div>

        {{-- Card Berdasarkan Status --}}
        <div class="bg-slate-700 text-white rounded-2xl shadow-lg p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="h-12 w-12 rounded-full bg-white/20 text-2xl grid place-items-center">
                    <i class="fa-solid fa-power-off"></i>
                </div>
                <p class="font-bold">Berdasarkan Status</p>
            </div>
            <div class="space-y-2 text-sm text-slate-200">
                <div class="flex justify-between items-center">
                    <span>Aktif</span>
                    <span class="font-bold text-white">{{ number_format($totalActive) }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span>Tidak Aktif</span>
                    <span class="font-bold text-white">{{ number_format($totalInactive) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Filter Bar (static, tidak ikut scroll) ===== --}}
    <div class="mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg">
            {{-- Search & Add Button --}}
            <div class="p-6 border-b border-slate-100">
                <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                    {{-- Search Form --}}
                    <form action="{{ route('waiter.menus.index') }}" method="GET" class="flex-1">
                        @if ($cat !== '')
                            <input type="hidden" name="category" value="{{ $cat }}">
                        @endif
                        <div class="flex items-center gap-3">
                            <div class="relative flex-1 max-w-2xl">
                                <input type="text" name="q" value="{{ $q }}" placeholder="Cari menu…"
                                    class="w-full h-12 pl-12 pr-4 rounded-xl border-2 border-slate-200 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-gold-leaf focus:border-gold-leaf focus:bg-white transition text-base">
                                <span class="absolute inset-y-0 left-0 w-12 grid place-items-center text-slate-400">
                                    <i class="fa-solid fa-magnifying-glass text-lg"></i>
                                </span>
                            </div>
                            <button type="submit"
                                class="h-12 px-6 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-700 transition inline-flex items-center gap-2.5 shadow-sm">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <span class="hidden sm:inline">Cari</span>
                            </button>
                        </div>
                    </form>

                    {{-- Add Button --}}
                    <a href="{{ route('waiter.menus.create') }}"
                        class="inline-flex items-center justify-center h-12 px-6 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 transition shadow-md whitespace-nowrap text-base">
                        <i class="fa-solid fa-plus mr-2.5"></i> Tambah Menu
                    </a>
                </div>
            </div>

            {{-- Category Pills --}}
            <div class="px-6 py-4 bg-slate-50/50 rounded-b-2xl">
                <div class="flex items-center gap-2.5 overflow-x-auto pb-1 scrollbar-thin scrollbar-thumb-slate-300">
                    @foreach ($cats as $key => $label)
                        @php $active = ($cat === $key || ($key==='' && $cat==='')); @endphp
                        <a href="{{ route('waiter.menus.index', keepQuery(['category' => $key ?: null])) }}"
                            class="whitespace-nowrap h-10 px-6 inline-flex items-center rounded-full border-2 transition font-semibold text-sm
                                  {{ $active
                                      ? 'bg-dark-shrine text-white border-dark-shrine shadow-md scale-105'
                                      : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 hover:shadow-sm' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Grid ===== --}}
    @if ($menus->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-6">
            @foreach ($menus as $m)
                @php
                    $catKey = strtolower($m->category ?? '');
                    $chip = $catColor[$catKey] ?? $catColor[''];
                @endphp

                <article
                    class="group relative bg-white rounded-xl border border-slate-200 overflow-hidden hover:shadow-xl transition-all duration-300">
                    {{-- Image --}}
                    <div class="relative overflow-hidden bg-slate-100" style="padding-bottom: 60%;">
                        @if ($m->photo_url)
                            <img src="{{ $m->photo_url }}" alt="{{ $m->name }}" loading="lazy"
                                onerror="this.src='{{ asset('assets/placeholder-menu.jpg') }}'"
                                class="absolute inset-0 w-full h-full object-cover transition duration-700 group-hover:scale-105">
                        @else
                            <div class="absolute inset-0 flex items-center justify-center bg-slate-100">
                                <div class="text-center">
                                    <i class="fa-solid fa-image text-4xl text-slate-300 mb-2"></i>
                                    <p class="text-sm text-slate-400">Tidak ada foto</p>
                                </div>
                            </div>
                        @endif
                        <div
                            class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                        </div>

                        {{-- Price Badge --}}
                        <div
                            class="absolute bottom-3 right-3 bg-white/95 backdrop-blur-sm rounded-lg px-3 py-1.5 shadow-lg">
                            <div class="text-sm font-bold text-emerald-600">Rp
                                {{ number_format((float) $m->price, 0, ',', '.') }}</div>
                        </div>
                    </div>

                    {{-- Content --}}
                    <div class="p-4">
                        {{-- Title --}}
                        <h3 class="font-semibold text-lg text-slate-900 mb-3 truncate">
                            {{ $m->name }}
                        </h3>

                        {{-- Badges --}}
                        <div class="flex flex-wrap items-center gap-2 mb-4">
                            {{-- Category --}}
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium ring-1 {{ $chip }}">
                                <i class="fa-solid fa-tag text-xs"></i>
                                <span class="capitalize">{{ $m->category }}</span>
                            </span>

                            {{-- Status Toggle --}}
                            <form x-data
                                @submit.prevent="
                                    fetch('{{ route('waiter.menus.update', $m) }}', {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                            'Accept': 'application/json'
                                        },
                                        body: new URLSearchParams({
                                            _method: 'PATCH',
                                            is_active: {{ $m->is_active ? 0 : 1 }}
                                        })
                                    }).then(r=>r.ok?location.reload():Swal.fire({icon:'error',title:'Gagal',text:'Tidak bisa mengubah status.'}))
                                ">
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium ring-1 transition
                                           {{ $m->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 ring-slate-200 hover:bg-slate-200' }}"
                                    title="Klik untuk {{ $m->is_active ? 'nonaktifkan' : 'aktifkan' }}">
                                    <i class="fa-solid {{ $m->is_active ? 'fa-circle-check' : 'fa-circle' }} text-xs"></i>
                                    {{ $m->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>

                            {{-- Halal / Non Halal --}}
                            @if ($m->halal)
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                                    <i class="fa-solid fa-seedling text-xs"></i> Halal
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-rose-50 text-rose-700 ring-1 ring-rose-200">
                                    <i class="fa-solid fa-ban text-xs"></i> Non Halal
                                </span>
                            @endif
                        </div>

                        {{-- Action Buttons --}}
                        <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
                            <a href="{{ route('waiter.menus.edit', $m) }}"
                                class="flex-1 h-9 rounded-lg bg-slate-50 text-slate-700 hover:bg-slate-100 transition inline-flex items-center justify-center gap-1.5 font-medium text-sm"
                                title="Edit">
                                <i class="fa-solid fa-pen text-xs"></i>
                                <span>Edit</span>
                            </a>

                            <a href="{{ route('waiter.menus.show', $m) }}"
                                class="flex-1 h-9 rounded-lg bg-slate-50 text-slate-700 hover:bg-slate-100 transition inline-flex items-center justify-center gap-1.5 font-medium text-sm"
                                title="Detail">
                                <i class="fa-regular fa-eye text-xs"></i>
                                <span>Detail</span>
                            </a>

                            <form action="{{ route('waiter.menus.destroy', $m) }}" method="POST"
                                onsubmit="return confirmDelete(event)" class="flex-1">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    class="w-full h-9 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition inline-flex items-center justify-center gap-1.5 font-medium text-sm"
                                    title="Hapus">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- ===== Pagination ===== --}}
        <div class="mt-8 flex items-center justify-between bg-white rounded-xl border border-slate-200 shadow-sm p-4">
            <div class="text-sm text-slate-600">
                <span class="font-semibold text-slate-900">{{ $menus->firstItem() }}</span>
                -
                <span class="font-semibold text-slate-900">{{ $menus->lastItem() }}</span>
                <span class="mx-1">dari</span>
                <span class="font-semibold text-slate-900">{{ $menus->total() }}</span>
            </div>
            <div>
                {{ $menus->onEachSide(1)->links() }}
            </div>
        </div>
    @else
        {{-- Empty State --}}
        <div class="bg-white rounded-2xl border-2 border-slate-200 shadow-lg p-16 text-center">
            <div class="max-w-md mx-auto">
                <img src="{{ asset('assets/404-notFound.jpg') }}" alt="" class="mx-auto h-40 mb-6 opacity-50">
                <h3 class="text-2xl font-bold text-slate-900 mb-2">Belum Ada Menu</h3>
                <p class="text-slate-600 mb-8">Mulai tambahkan menu untuk restoran Anda dan kelola dengan mudah</p>
                <a href="{{ route('waiter.menus.create') }}"
                    class="inline-flex items-center justify-center h-12 px-8 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 transition shadow-md text-base">
                    <i class="fa-solid fa-plus mr-2.5"></i> Tambah Menu Pertama
                </a>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        // Flash Messages
        @if (session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: @json(session('success')),
                timer: 2000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        @endif
        @if (session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: @json(session('error')),
                confirmButtonColor: '#d4af37'
            });
        @endif

        // Delete Confirmation
        function confirmDelete(e) {
            e.preventDefault();
            const form = e.target;
            Swal.fire({
                title: 'Hapus Menu Ini?',
                text: 'Tindakan ini tidak dapat dibatalkan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fa-solid fa-trash mr-2"></i>Ya, Hapus!',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(res => {
                if (res.isConfirmed) form.submit();
            });
            return false;
        }
    </script>
@endpush
