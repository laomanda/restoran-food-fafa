@extends('layouts.admin')

@section('title', 'Operasional • Aturan Harga')
@section('header', 'Operasional • Aturan Harga')

@php
    $fmt = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
@endphp

@section('content')
    {{-- ===== Card Statistik (Versi Berwarna) ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        {{-- Card Total Aturan --}}
        <div class="bg-teal-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-gavel"></i>
            </div>
            <div>
                <p class="text-teal-100 text-sm">Total Aturan Dibuat</p>
                <span class="text-3xl font-bold">{{ number_format($totalRules) }}</span>
            </div>
        </div>

        {{-- Card Menu Dengan Aturan --}}
        <div class="bg-cyan-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-utensils"></i>
            </div>
            <div>
                <p class="text-cyan-100 text-sm">Menu Dengan Aturan Khusus</p>
                <span class="text-3xl font-bold">{{ number_format($totalMenusWithRules) }}</span>
            </div>
        </div>
    </div>

    {{-- FILTER BAR --}}
    <div class="mb-6 bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
        <form method="GET" action="{{ route('admin.price-rules.index') }}"
            class="flex flex-col gap-4 lg:flex-row lg:items-center">

            {{-- Search Input --}}
            <div class="relative flex-1 max-w-xl">
                <input type="text" name="q" value="{{ $q }}"
                    class="w-full h-12 pl-12 pr-4 rounded-xl border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-gold-leaf focus:ring-2 focus:ring-gold-leaf/20"
                    placeholder="Cari nama menu di dalam aturan…">
                <span class="absolute inset-y-0 left-0 w-12 grid place-items-center text-slate-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
            </div>

            {{-- Day Select --}}
            <select name="day" class="h-12 rounded-xl border-2 border-slate-200 bg-white px-3 min-w-[12rem]">
                <option value="0">Semua hari</option>
                @foreach ($dayMap as $i => $label)
                    <option value="{{ $i }}" @selected($day == $i)>{{ $label }}</option>
                @endforeach
            </select>

            {{-- Action Buttons --}}
            <div class="flex items-center gap-3">
                <button
                    class="h-12 px-5 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800 inline-flex items-center justify-center">
                    <i class="fa-solid fa-filter mr-2"></i> Terapkan
                </button>
                <a href="{{ route('admin.price-rules.index') }}"
                    class="h-12 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 inline-flex items-center justify-center">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
                <a href="{{ route('admin.price-rules.create') }}"
                    class="h-12 px-5 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 shadow-sm inline-flex items-center justify-center">
                    <i class="fa-solid fa-plus mr-2"></i> Tambah Data
                </a>
            </div>
        </form>
    </div>

    {{-- GRID --}}
    @if ($rules->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-6">
            @foreach ($rules as $r)
                @php
                    $labelDay = $dayMap[$r->day_of_week] ?? '—';
                    $catChip = match (strtolower($r->menu->category ?? '')) {
                        'makanan' => 'bg-amber-50 text-amber-700 ring-amber-200',
                        'minuman' => 'bg-sky-50 text-sky-700 ring-sky-200',
                        'dessert' => 'bg-pink-50 text-pink-700 ring-pink-200',
                        default => 'bg-slate-50 text-slate-700 ring-slate-200',
                    };
                @endphp
                <article
                    class="group bg-white rounded-2xl border border-slate-200 hover:shadow-xl transition overflow-hidden">
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div
                                    class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-xs font-semibold ring-1 {{ $catChip }}">
                                    {{ ucfirst($r->menu->category ?? '—') }}
                                </div>
                                <h3 class="mt-2 text-lg font-semibold text-slate-900 truncate"
                                    title="{{ $r->menu->name ?? '' }}">
                                    {{ $r->menu->name ?? '—' }}
                                </h3>
                                <div class="mt-1 text-sm text-slate-500">
                                    Hari: <span class="font-medium">{{ $labelDay }}</span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-xs text-slate-500">Harga</div>
                                <div class="text-xl font-bold text-slate-900">{{ $fmt($r->price) }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ substr($r->start_time, 0, 5) }} –
                                    {{ substr($r->end_time, 0, 5) }}</div>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center gap-2">
                            <a href="{{ route('admin.price-rules.show', $r) }}"
                                class="flex-1 h-9 rounded-lg bg-slate-50 text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center gap-2">
                                <i class="fa-regular fa-eye"></i> Detail
                            </a>
                            <a href="{{ route('admin.price-rules.edit', $r) }}"
                                class="flex-1 h-9 rounded-lg bg-slate-800 text-white hover:bg-slate-700 inline-flex items-center justify-center gap-2">
                                <i class="fa-solid fa-pen"></i> Edit
                            </a>
                            <form action="{{ route('admin.price-rules.destroy', $r) }}" method="POST" class="flex-1"
                                onsubmit="return delRule(event)">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    class="w-full h-9 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 inline-flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- PAGINATION --}}
        <div class="mt-8 flex items-center justify-between bg-white rounded-xl border border-slate-200 shadow-sm p-4">
            <div class="text-sm text-slate-600">
                <span class="font-semibold text-slate-900">{{ $rules->firstItem() }}</span>
                –
                <span class="font-semibold text-slate-900">{{ $rules->lastItem() }}</span>
                <span class="mx-1">dari</span>
                <span class="font-semibold text-slate-900">{{ $rules->total() }}</span> aturan
            </div>
            <div>
                {{ $rules->onEachSide(1)->withQueryString()->links() }}
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-12 text-center">
            <img src="{{ asset('assets/404-notFound.jpg') }}" class="h-32 mx-auto opacity-60 mb-4" alt="">
            <p class="text-slate-600">Belum ada aturan harga.</p>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        function delRule(e) {
            e.preventDefault();
            const form = e.target;
            Swal.fire({
                title: 'Hapus aturan ini?',
                text: 'Tindakan ini tidak dapat dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fa-solid fa-trash mr-2"></i>Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(res => {
                if (res.isConfirmed) form.submit();
            });
            return false;
        }
        @if (session('success'))
            Swal.fire({
                icon: 'success',
                title: @json(session('success')),
                timer: 1500,
                showConfirmButton: false
            });
        @endif
        @if ($errors->any())
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: @json($errors->first())
            });
        @endif
    </script>
@endpush
