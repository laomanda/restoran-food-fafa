{{-- resources/views/waiter/floor/index.blade.php --}}
@extends('layouts.waiter')

@section('title','Pilih Meja')
@section('header','Pesanan • Pilih Meja')

@section('content')
@php
    $badge = [
        'tersedia'  => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'terisi'    => 'bg-amber-50 text-amber-700 ring-amber-200',
        'dibooking' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'default'   => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];

    $counts = [
        'tersedia'  => (int)($statCounts['tersedia'] ?? 0),
        'terisi'    => (int)($statCounts['terisi'] ?? 0),
        'dibooking' => (int)($statCounts['dibooking'] ?? 0),
    ];

    $activeStatus = (string)($status ?? '');
@endphp

<div class="max-w-[1600px] mx-auto px-3 sm:px-4 lg:px-6 py-4 space-y-4">

    {{-- FILTER BAR --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Kelola Meja</h2>
            <p class="text-xs text-slate-600 mt-0.5">Pilih meja untuk memulai pesanan baru atau melanjutkan pesanan yang sedang berjalan</p>
        </div>

        <div class="p-4 space-y-4">
            {{-- Status Chips --}}
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $baseQuery = request()->except(['status','page']);
                    $chipLink = fn($s) => route('waiter.floor', array_merge($baseQuery, ['status'=>$s]));
                @endphp

                <a href="{{ route('waiter.floor', $baseQuery) }}"
                   class="inline-flex items-center gap-2 px-3 h-9 rounded-lg ring-1 text-xs font-semibold transition-all {{ $activeStatus==='' ? 'ring-yellow-400 bg-yellow-50 text-yellow-900 shadow-sm' : 'ring-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-layer-group"></i>
                    <span>Semua</span>
                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold min-w-[24px] text-center">{{ array_sum($counts) }}</span>
                </a>

                <a href="{{ $chipLink('tersedia') }}"
                   class="inline-flex items-center gap-2 px-3 h-9 rounded-lg ring-1 text-xs font-semibold transition-all {{ $activeStatus==='tersedia' ? 'ring-emerald-400 bg-emerald-50 text-emerald-900 shadow-sm' : 'ring-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-check-circle"></i>
                    <span>Tersedia</span>
                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold min-w-[24px] text-center">{{ $counts['tersedia'] }}</span>
                </a>

                <a href="{{ $chipLink('terisi') }}"
                   class="inline-flex items-center gap-2 px-3 h-9 rounded-lg ring-1 text-xs font-semibold transition-all {{ $activeStatus==='terisi' ? 'ring-amber-400 bg-amber-50 text-amber-900 shadow-sm' : 'ring-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-chair"></i>
                    <span>Terisi</span>
                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold min-w-[24px] text-center">{{ $counts['terisi'] }}</span>
                </a>

                <a href="{{ $chipLink('dibooking') }}"
                   class="inline-flex items-center gap-2 px-3 h-9 rounded-lg ring-1 text-xs font-semibold transition-all {{ $activeStatus==='dibooking' ? 'ring-sky-400 bg-sky-50 text-sky-900 shadow-sm' : 'ring-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Dibooking</span>
                    <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 font-bold min-w-[24px] text-center">{{ $counts['dibooking'] }}</span>
                </a>
            </div>

            {{-- Search & Filters --}}
            <form method="GET" action="{{ route('waiter.floor') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                {{-- Search Input --}}
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode atau nama meja..."
                           class="w-full h-9 pl-10 pr-3 text-sm rounded-lg border border-slate-200 bg-white focus:bg-white focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 transition">
                </div>

                {{-- Min Capacity --}}
                <div class="relative">
                    <i class="fa-solid fa-user-group absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="number" name="min_cap" min="0" value="{{ $minCap ?: '' }}" placeholder="Min. kapasitas"
                           class="w-full sm:w-36 h-9 pl-9 pr-3 text-sm rounded-lg border border-slate-200 bg-white focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 transition">
                </div>

                {{-- Buttons --}}
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 sm:flex-none h-9 px-4 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition-colors inline-flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-filter text-xs"></i>
                        <span>Terapkan</span>
                    </button>

                    <a href="{{ route('waiter.floor') }}"
                       class="h-9 w-9 rounded-lg border border-slate-200 bg-white grid place-items-center hover:bg-slate-50 transition-colors group"
                       title="Reset Filter">
                        <i class="fa-solid fa-rotate-left text-slate-600 text-sm group-hover:rotate-180 transition-transform duration-300"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- GRID MEJA --}}
    @if ($tables->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-4">
            @foreach ($tables as $t)
                @php
                    $st = $t->status ?? 'tersedia';
                    $chip = $badge[$st] ?? $badge['default'];
                    $mine = $myOpenTableIds->contains($t->id);
                    $canStart = ($st === 'tersedia') || $mine;
                    $ctaLabel = $mine ? 'Lanjutkan' : 'Mulai Pesanan';
                    $ctaIcon  = $mine ? 'fa-arrow-right' : 'fa-plus';
                @endphp

                <article class="group bg-white rounded-xl border border-slate-200 hover:border-slate-300 hover:shadow-lg transition-all duration-200 overflow-hidden">
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-3 mb-4">
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-semibold text-slate-500 uppercase tracking-wide mb-0.5">Meja</div>
                                <h3 class="text-xl font-bold text-slate-900 truncate mb-1">#{{ $t->code }}</h3>
                                @if (!empty($t->name))
                                    <div class="text-xs text-slate-600 truncate">{{ $t->name }}</div>
                                @endif
                            </div>

                            <div class="text-right shrink-0">
                                <div class="text-[10px] font-semibold text-slate-500 uppercase tracking-wide mb-1">Status</div>
                                <span class="inline-flex items-center justify-center px-2 py-1 rounded-lg text-[10px] font-bold ring-1 {{ $chip }} uppercase tracking-wide">
                                    {{ ucfirst($st) }}
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 mb-4 text-xs text-slate-600">
                            <div class="inline-flex items-center gap-1.5 bg-slate-50 px-2.5 py-1.5 rounded-lg">
                                <i class="fa-solid fa-user-group text-slate-400"></i>
                                <span class="font-semibold">{{ (int)$t->capacity }}</span>
                                <span class="text-slate-500">kursi</span>
                            </div>

                            @if ($t->marged_parent_id)
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg ring-1 ring-slate-200 bg-slate-50 text-slate-700">
                                    <i class="fa-solid fa-object-group"></i>
                                    <span class="font-semibold">Merged</span>
                                </div>
                            @endif

                            @if ($mine)
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-yellow-50 text-amber-700 ring-1 ring-amber-200">
                                    <i class="fa-solid fa-user-check"></i>
                                    <span class="font-semibold">Meja Saya</span>
                                </div>
                            @endif
                        </div>

                        <form action="{{ route('waiter.orders.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="table_id" value="{{ $t->id }}">
                            <button type="submit"
                                @class([
                                    'w-full h-9 rounded-lg inline-flex items-center justify-center gap-2 text-sm font-bold transition-all duration-200',
                                    'bg-gradient-to-r from-slate-800 to-slate-900 text-white hover:from-slate-700 hover:to-slate-800 shadow-sm hover:shadow-md' => $canStart,
                                    'bg-slate-100 text-slate-400 cursor-not-allowed' => ! $canStart,
                                ])
                                {{ $canStart ? '' : 'disabled' }}>
                                <i class="fa-solid {{ $ctaIcon }} text-xs"></i>
                                <span>{{ $canStart ? $ctaLabel : ($st === 'dibooking' ? 'Dipesan' : 'Dipakai') }}</span>
                            </button>
                        </form>
                    </div>

                    {{-- Hover Indicator --}}
                    @if ($canStart)
                        <div class="h-1 bg-gradient-to-r from-amber-400 to-amber-500 opacity-0 group-hover:opacity-100 transition-opacity duration-200"></div>
                    @endif
                </article>
            @endforeach
        </div>
    @else
        {{-- EMPTY STATE --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-12 text-center">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-slate-100 mb-4">
                <i class="fa-solid fa-chair text-slate-300 text-3xl"></i>
            </div>
            <h3 class="text-base font-bold text-slate-900 mb-1">Tidak Ada Meja</h3>
            <p class="text-sm text-slate-600 mb-4">Tidak ada meja yang cocok dengan filter saat ini</p>
            <a href="{{ route('waiter.floor') }}" class="inline-flex items-center gap-2 h-9 px-4 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition-colors">
                <i class="fa-solid fa-rotate-left"></i>
                <span>Reset Filter</span>
            </a>
        </div>
    @endif
</div>
@endsection
