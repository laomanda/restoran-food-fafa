@extends('layouts.admin')

@section('title', 'Promo & Diskon')
@section('header', 'Promo & Diskon • Daftar')

@php
    $states = [
        '' => 'Semua Status',
        'active' => 'Aktif',
        'upcoming' => 'Mendatang',
        'expired' => 'Kadaluarsa'
    ];
    $actives = [
        '' => 'Semua Aktivitas',
        '1' => 'Aktif',
        '0' => 'Nonaktif'
    ];
    $landings = [
        '' => 'Semua Penempatan',
        '1' => 'Tampil di Landing',
        '0' => 'Sembunyikan'
    ];
    $chipMap = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'upcoming' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'expired' => 'bg-rose-50 text-rose-700 ring-rose-200',
    ];
@endphp

@section('content')
<div class="space-y-6">

    {{-- ===== Card Statistik (Versi Berwarna) ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {{-- Card Total Promo --}}
        <div class="bg-blue-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-ticket"></i>
            </div>
            <div>
                <p class="text-blue-100 text-sm">Total Promo</p>
                <span class="text-3xl font-bold">{{ number_format($totalPromos) }}</span>
            </div>
        </div>

        {{-- Card Promo Aktif --}}
        <div class="bg-emerald-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-toggle-on"></i>
            </div>
            <div>
                <p class="text-emerald-100 text-sm">Promo Aktif</p>
                <span class="text-3xl font-bold">{{ number_format($totalActivePromos) }}</span>
            </div>
        </div>

        {{-- Card Promo Non-Aktif --}}
        <div class="bg-rose-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-ban"></i>
            </div>
            <div>
                <p class="text-rose-100 text-sm">Promo Non-Aktif</p>
                <span class="text-3xl font-bold">{{ number_format($totalInactivePromos) }}</span>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
        <div class="p-6">
            {{-- Header: Search & Create Button --}}
            <div class="flex flex-col sm:flex-row gap-3 mb-4">
                <form class="flex-1" action="{{ route('admin.promos.index') }}" method="GET" id="filterForm">
                    {{-- Search Input --}}
                    <div class="relative">
                        <input
                            type="text"
                            name="q"
                            value="{{ $q ?? '' }}"
                            placeholder="Cari kode promo…"
                            class="w-full h-12 pl-12 pr-4 rounded-xl border-2 border-slate-200 bg-slate-50 focus:ring-2 focus:ring-gold-leaf focus:border-gold-leaf transition">
                        <span class="absolute inset-y-0 left-0 w-12 grid place-items-center text-slate-400">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                    </div>

                    {{-- Hidden inputs for other filters --}}
                    <input type="hidden" name="state" value="{{ $state ?? '' }}">
                    <input type="hidden" name="active" value="{{ $active ?? '' }}">
                    <input type="hidden" name="landing" value="{{ $landing ?? '' }}">
                </form>

                {{-- Create Button --}}
                <a
                    href="{{ route('admin.promos.create') }}"
                    class="h-12 px-6 rounded-xl bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95 inline-flex items-center justify-center transition whitespace-nowrap">
                    <i class="fa-solid fa-plus mr-2"></i> Promo Baru
                </a>
            </div>

            {{-- Filter Dropdowns --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                {{-- State Filter --}}
                <div>
                    <select
                        onchange="document.querySelector('input[name=state]').value=this.value; document.getElementById('filterForm').submit();"
                        class="w-full h-11 rounded-xl border-2 border-slate-200 bg-white focus:ring-2 focus:ring-gold-leaf focus:border-gold-leaf transition">
                        @foreach ($states as $k => $v)
                            <option value="{{ $k }}" @selected(($state ?? '') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Active Filter --}}
                <div>
                    <select
                        onchange="document.querySelector('input[name=active]').value=this.value; document.getElementById('filterForm').submit();"
                        class="w-full h-11 rounded-xl border-2 border-slate-200 bg-white focus:ring-2 focus:ring-gold-leaf focus:border-gold-leaf transition">
                        @foreach ($actives as $k => $v)
                            <option value="{{ $k }}" @selected(($active ?? '') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Landing Filter --}}
                <div>
                    <select
                        onchange="document.querySelector('input[name=landing]').value=this.value; document.getElementById('filterForm').submit();"
                        class="w-full h-11 rounded-xl border-2 border-slate-200 bg-white focus:ring-2 focus:ring-gold-leaf focus:border-gold-leaf transition">
                        @foreach ($landings as $k => $v)
                            <option value="{{ $k }}" @selected(($landing ?? '') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Filter Actions --}}
            <div class="mt-4 flex items-center gap-3">
                <button
                    type="submit"
                    form="filterForm"
                    class="h-10 px-5 rounded-xl bg-slate-800 text-white hover:bg-slate-700 inline-flex items-center justify-center transition">
                    <i class="fa-solid fa-filter mr-2"></i> Terapkan
                </button>
                <a
                    href="{{ route('admin.promos.index') }}"
                    class="h-10 px-5 rounded-xl border-2 border-slate-200 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center transition">
                    Reset
                </a>
            </div>
        </div>
    </div>

    {{-- Content Area --}}
    @if($promos->count())
        {{-- Promo Grid --}}
        <div class="grid gap-6 grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
            @foreach($promos as $p)
                @php
                    $status = $p->status;
                    $chip = $chipMap[$status] ?? 'bg-slate-50 text-slate-700 ring-slate-200';
                @endphp

                <article class="group bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col overflow-hidden">
                    {{-- Card Content --}}
                    <div class="p-5 flex-1 flex flex-col">
                        {{-- Header Section --}}
                        <div class="flex items-start justify-between gap-4 mb-4">
                            {{-- Left: Status & Code --}}
                            <div class="min-w-0 flex-1">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold ring-1 {{ $chip }}">
                                    {{ ucfirst($status) }}
                                </span>

                                <h2 class="mt-3 text-xl font-semibold text-slate-900 leading-tight truncate">
                                    {{ $p->name ?? $p->code }}
                                </h2>

                                <div class="mt-1 text-sm text-slate-500">
                                    <span class="text-slate-500 font-normal">Kode:</span>
                                    <span class="font-mono">{{ $p->code }}</span>
                                </div>


                                <div class="mt-1 text-sm text-slate-500">
                                    <i class="fa-solid fa-tag mr-1"></i>
                                    <span class="font-medium">
                                        {{ $p->type === 'percentage' ? 'Persen' : 'Nominal' }}
                                    </span>
                                </div>
                            </div>

                            {{-- Right: Value --}}
                            <div class="shrink-0 text-right">
                                <div class="text-xs text-slate-500 uppercase tracking-wide">Nilai</div>
                                <div class="text-2xl font-extrabold text-slate-900 leading-none">
                                    {{ $p->pretty_value }}
                                </div>
                                @if($p->min_amount)
                                    <div class="text-[11px] text-slate-500 mt-1">
                                        Min: Rp {{ number_format($p->min_amount, 0, ',', '.') }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Info Grid --}}
                        <div class="grid grid-cols-2 gap-3 text-sm mb-4">
                            {{-- Periode --}}
                            <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                <div class="text-slate-500 text-xs mb-1">Periode</div>
                                <div class="text-slate-800 leading-tight text-xs">
                                    {{ optional($p->starts_at)->format('d M Y') ?: '-' }}
                                    <br>s/d<br>
                                    {{ optional($p->ends_at)->format('d M Y') ?: '-' }}
                                </div>
                            </div>

                            {{-- Usage --}}
                            <div class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                <div class="text-slate-500 text-xs mb-1">Pemakaian</div>
                                <div class="text-slate-800 leading-tight text-xs">
                                    Maks: {{ $p->max_uses ?? '—' }}
                                    {{-- kalau ada field lain (mis. per_customer), tinggal tambahin baris di bawah --}}
                                    {{-- Contoh: Per Customer: {{ $p->max_uses_per_customer ?? '—' }} --}}
                                </div>
                            </div>
                        </div>

                        {{-- Status Badges --}}
                        <div class="flex items-center gap-2 flex-wrap mb-4">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium ring-1 {{ $p->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                <i class="fa-solid {{ $p->is_active ? 'fa-circle-check' : 'fa-circle' }}"></i>
                                {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>

                            @if($p->show_on_landing)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium ring-1 bg-amber-50 text-amber-700 ring-amber-200">
                                    <i class="fa-solid fa-bullhorn"></i> Landing
                                </span>
                            @endif
                        </div>

                        {{-- Action Buttons --}}
                        <div class="grid grid-cols-3 gap-2 mt-auto">
                            <a
                                href="{{ route('admin.promos.show', $p) }}"
                                class="h-9 px-3 rounded-lg bg-slate-50 text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center text-sm transition">
                                <i class="fa-regular fa-eye mr-1"></i> Detail
                            </a>

                            <a
                                href="{{ route('admin.promos.edit', $p) }}"
                                class="h-9 px-3 rounded-lg bg-slate-800 text-white hover:bg-slate-700 inline-flex items-center justify-center text-sm transition">
                                <i class="fa-solid fa-pen mr-1"></i> Edit
                            </a>

                            <form
                                action="{{ route('admin.promos.destroy', $p) }}"
                                method="POST"
                                onsubmit="return delPromo(event)">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-full h-9 px-3 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 inline-flex items-center justify-center text-sm transition">
                                    <i class="fa-solid fa-trash mr-1"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-sm text-slate-600 text-center sm:text-left">
                Menampilkan
                <span class="font-semibold text-slate-900">{{ $promos->firstItem() ?? 0 }}</span>
                s/d
                <span class="font-semibold text-slate-900">{{ $promos->lastItem() ?? 0 }}</span>
                dari
                <span class="font-semibold text-slate-900">{{ $promos->total() }}</span>
                promo
            </div>
            <div>
                {{ $promos->onEachSide(1)->links() }}
            </div>
        </div>
    @else
        {{-- Empty State --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-16 text-center">
            <img
                src="{{ asset('assets/404-notFound.jpg') }}"
                class="h-36 mx-auto opacity-60 mb-6"
                alt="Tidak ada data">
            <h3 class="text-2xl font-bold text-slate-900 mb-2">
                Belum ada promo
            </h3>
            <p class="text-slate-600 mb-6">
                Buat promo agar menarik pelanggan dan tingkatkan penjualan.
            </p>
            <a
                href="{{ route('admin.promos.create') }}"
                class="h-11 px-6 rounded-xl bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95 inline-flex items-center justify-center transition">
                <i class="fa-solid fa-plus mr-2"></i> Buat Promo
            </a>
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
function delPromo(e) {
    e.preventDefault();
    const f = e.target;
    Swal.fire({
        title: 'Hapus promo ini?',
        text: 'Tindakan ini tidak dapat dibatalkan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="fa-solid fa-trash mr-2"></i>Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then(res => {
        if (res.isConfirmed) f.submit();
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
</script>
@endpush
