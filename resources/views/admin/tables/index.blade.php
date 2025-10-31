@extends('layouts.admin')

@section('title', 'Operasional • Meja')
@section('header', 'Meja')

@php
    $statuses = [
        '' => 'Semua',
        'tersedia' => 'Tersedia',
        'terisi' => 'Terisi',
        'dibooking' => 'Dipesan',
    ];

    $statusBadge = [
        'tersedia' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'terisi' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'dibooking' => 'bg-sky-50 text-sky-700 ring-sky-200',
        '' => 'bg-slate-50 text-slate-700 ring-slate-200',
    ];

    // helper untuk mempertahankan query selain page
    function keepQuery($overrides = [])
    {
        return array_filter(array_merge(request()->except('page'), $overrides), fn($v) => $v !== '' && $v !== null);
    }

    $q = request('q', '');
    $status = request('status', '');
    $minCap = request('min_cap');
    $maxCap = request('max_cap');
@endphp

@section('content')
    {{-- ===== Card Statistik (Versi Berwarna) ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-6">
        {{-- Card Total Meja --}}
        <div class="bg-gray-700 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-chair"></i>
            </div>
            <div>
                <p class="text-gray-200 text-sm">Total Meja</p>
                <span class="text-3xl font-bold">{{ number_format($totalTables) }}</span>
            </div>
        </div>

        {{-- Card Meja Tersedia --}}
        <div class="bg-emerald-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <p class="text-emerald-100 text-sm">Tersedia</p>
                <span class="text-3xl font-bold">{{ number_format($totalTersedia) }}</span>
            </div>
        </div>

        {{-- Card Meja Terisi --}}
        <div class="bg-amber-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-user-clock"></i>
            </div>
            <div>
                <p class="text-amber-100 text-sm">Terisi</p>
                <span class="text-3xl font-bold">{{ number_format($totalTerisi) }}</span>
            </div>
        </div>

        {{-- Card Meja Dipesan --}}
        <div class="bg-sky-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-bookmark"></i>
            </div>
            <div>
                <p class="text-sky-100 text-sm">Dipesan</p>
                <span class="text-3xl font-bold">{{ number_format($totalDibooking) }}</span>
            </div>
        </div>
    </div>
    
    {{-- ===== Filter Bar ===== --}}
    <div class="mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg">
            <div class="p-6">
                <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                    <form action="{{ route('admin.tables.index') }}" method="GET" class="flex-1">
                        <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                            <div class="md:col-span-3 relative">
                                <input type="text" name="q" value="{{ $q }}"
                                    placeholder="Cari kode atau nama meja…"
                                    class="w-full h-12 pl-12 pr-4 rounded-xl border-2 border-slate-200 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-gold-leaf focus:border-gold-leaf focus:bg-white transition text-base">
                                <span class="absolute inset-y-0 left-0 w-12 grid place-items-center text-slate-400">
                                    <i class="fa-solid fa-magnifying-glass text-lg"></i>
                                </span>
                            </div>

                            <div>
                                <select name="status"
                                    class="w-full h-12 rounded-xl border-2 border-slate-200 bg-white px-3">
                                    @foreach ($statuses as $k => $lbl)
                                        <option value="{{ $k }}" @selected($status === $k)>{{ $lbl }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="relative">
                                <input type="number" min="1" name="min_cap" value="{{ $minCap ?: '' }}"
                                    placeholder="Kap min"
                                    class="w-full h-12 rounded-xl border-2 border-slate-200 bg-white px-3">
                                <div class="absolute right-3 inset-y-0 grid place-items-center text-slate-400 text-xs">org
                                </div>
                            </div>

                            <div class="relative">
                                <input type="number" min="1" name="max_cap" value="{{ $maxCap ?: '' }}"
                                    placeholder="Kap max"
                                    class="w-full h-12 rounded-xl border-2 border-slate-200 bg-white px-3">
                                <div class="absolute right-3 inset-y-0 grid place-items-center text-slate-400 text-xs">org
                                </div>
                            </div>

                            <div class="flex gap-3 md:col-span-1">
                                <button type="submit"
                                    class="flex-1 p-6 h-12 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-700 transition inline-flex items-center justify-center gap-2.5 shadow-sm">
                                    <i class="fa-solid fa-filter"></i> <span class="hidden sm:inline items-center justify-center">Terapkan</span>
                                </button>
                                <a href="{{ route('admin.tables.index') }}"
                                    class="h-12 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 inline-flex items-center justify-center">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </a>
                            </div>
                        </div>
                    </form>

                    <a href="{{ route('admin.tables.create') }}"
                        class="inline-flex items-center justify-center h-12 px-6 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 transition shadow-md whitespace-nowrap text-base">
                        <i class="fa-solid fa-plus mr-2.5"></i> Tambah Meja
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Grid ===== --}}
    @if ($tables->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-6">
            @foreach ($tables as $t)
                @php $badge = $statusBadge[$t->status] ?? $statusBadge['']; @endphp
                <article
                    class="group bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm
                    transition-all duration-300 ease-in-out transform
                    hover:-translate-y-2 hover:shadow-2xl">
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-[11px] tracking-wider text-slate-500 font-semibold uppercase">Kode Meja
                                </div>
                                <h3 class="text-xl font-extrabold text-slate-900 mt-0.5">{{ $t->code }}</h3>
                            </div>
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium ring-1 {{ $badge }}">
                                <i class="fa-solid fa-circle text-[8px]"></i> {{ ucfirst($t->status) }}
                            </span>
                        </div>

                        @if ($t->name)
                            <div class="mt-3 text-slate-700">
                                <i class="fa-regular fa-rectangle-list mr-2"></i> {{ $t->name }}
                            </div>
                        @endif

                        <div class="mt-2 text-slate-600">
                            <i class="fa-solid fa-user-group mr-2"></i> Kapasitas: <span
                                class="font-semibold">{{ $t->capacity }}</span> orang
                        </div>

                        {{-- divider --}}
                        <div class="my-4 border-t border-slate-100"></div>

                        {{-- ===== Action toolbar (rapi & konsisten) ===== --}}
                        <div class="flex flex-wrap gap-2">
                            {{-- Ubah Status (outline dark) --}}
                            @if (Route::has('admin.tables.toggleStatus'))
                                <form action="{{ route('admin.tables.toggleStatus', $t) }}" method="POST"
                                    onsubmit="return confirmToggle(event)">
                                    @csrf @method('PATCH')
                                    <button type="submit"
                                        class="h-9 px-3 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center gap-2 text-sm font-medium">
                                        <i class="fa-solid fa-arrows-rotate"></i> <span>Ubah Status</span>
                                    </button>
                                </form>
                            @endif

                            {{-- Edit --}}
                            <a href="{{ route('admin.tables.edit', $t) }}"
                                class="h-9 px-3 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center gap-2 text-sm font-medium">
                                <i class="fa-solid fa-pen"></i> <span>Edit</span>
                            </a>

                            {{-- Detail --}}
                            <a href="{{ route('admin.tables.show', $t) }}"
                                class="h-9 px-3 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center gap-2 text-sm font-medium">
                                <i class="fa-regular fa-eye"></i> <span>Detail</span>
                            </a>

                            {{-- Hapus (danger) --}}
                            <form action="{{ route('admin.tables.destroy', $t) }}" method="POST"
                                onsubmit="return confirmDelete(event)">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    class="h-9 px-3 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 inline-flex items-center gap-2 text-sm font-semibold">
                                    <i class="fa-solid fa-trash"></i> <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="mt-8 flex items-center justify-between bg-white rounded-xl border border-slate-200 shadow-sm p-4">
            <div class="text-sm text-slate-600">
                <span class="font-semibold text-slate-900">{{ $tables->firstItem() }}</span> –
                <span class="font-semibold text-slate-900">{{ $tables->lastItem() }}</span>
                <span class="mx-1">dari</span>
                <span class="font-semibold text-slate-900">{{ $tables->total() }}</span>
                <span class="ml-1">data</span>
            </div>
            <div>
                {{ $tables->onEachSide(1)->links() }}
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border-2 border-slate-200 shadow-lg p-16 text-center">
            <div class="max-w-md mx-auto">
                <img src="{{ asset('assets/404-notFound.jpg') }}" alt="" class="mx-auto h-40 mb-6 opacity-50">
                <h3 class="text-2xl font-bold text-slate-900 mb-2">Belum Ada Meja</h3>
                <p class="text-slate-600 mb-8">Tambahkan data meja untuk memulai operasional restoran Anda</p>
                <a href="{{ route('admin.tables.create') }}"
                    class="inline-flex items-center justify-center h-12 px-8 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 transition shadow-md text-base">
                    <i class="fa-solid fa-plus mr-2.5"></i> Tambah Meja Pertama
                </a>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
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
                text: @json(session('error'))
            });
        @endif

        function confirmDelete(e) {
            e.preventDefault();
            const form = e.target;
            Swal.fire({
                title: 'Hapus Meja Ini?',
                text: 'Tindakan ini tidak dapat dibatalkan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fa-solid fa-trash mr-2"></i>Ya, Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(res => {
                if (res.isConfirmed) form.submit();
            });
            return false;
        }

        function confirmToggle(e) {
            e.preventDefault();
            const form = e.target;
            Swal.fire({
                title: 'Ubah Status Meja?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0f172a',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Ubah',
                cancelButtonText: 'Batal',
            }).then(res => {
                if (res.isConfirmed) form.submit();
            });
            return false;
        }
    </script>
@endpush
