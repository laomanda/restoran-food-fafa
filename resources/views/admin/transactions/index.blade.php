@extends('layouts.admin')

@section('title', 'Transaksi')
@section('header', 'Transaksi & Pembayaran')

@php
    use Carbon\Carbon;

    function qurl(array $overrides = [], array $dropKeys = []) {
        $base = request()->except(array_merge(['page'], $dropKeys));
        foreach ($overrides as $k => $v) {
            if ($v === null || $v === '') {
                unset($base[$k]);
            } else {
                $base[$k] = $v;
            }
        }
        return route('admin.transactions.index', $base);
    }

    $nowWIB = Carbon::now('Asia/Jakarta');
    $today = $nowWIB->format('Y-m-d');
    $past7 = $nowWIB->copy()->subDays(6)->format('Y-m-d');
    $startWeek = $nowWIB->copy()->startOfWeek()->format('Y-m-d');
    $startMonth = $nowWIB->copy()->startOfMonth()->format('Y-m-d');
@endphp

@section('content')
    {{-- ===== Card Statistik (Versi Berwarna) ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 mb-6">
        {{-- Card Total Pendapatan --}}
        <div class="bg-emerald-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div>
                <p class="text-emerald-100 text-sm">Total Pendapatan (Paid)</p>
                <span class="text-3xl font-bold">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- Card Total Transaksi --}}
        <div class="bg-blue-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-receipt"></i>
            </div>
            <div>
                <p class="text-blue-100 text-sm">Total Transaksi (Sesuai Filter)</p>
                <span class="text-3xl font-bold">{{ number_format($transactions->total()) }}</span>
            </div>
        </div>

        {{-- Card Rangkuman Status --}}
        <div class="bg-slate-700 text-white rounded-2xl shadow-lg p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="h-12 w-12 rounded-full bg-white/20 text-2xl grid place-items-center">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
                <p class="font-bold">Rangkuman Status</p>
            </div>
            <div class="space-y-2 text-sm text-slate-200">
                <div class="flex justify-between items-center text-emerald-300">
                    <span><i class="fa-solid fa-check-circle mr-2"></i>Paid</span>
                    <span class="font-bold text-white">{{ number_format($paidCount) }}</span>
                </div>
                <div class="flex justify-between items-center text-amber-300">
                    <span><i class="fa-solid fa-clock mr-2"></i>Pending</span>
                    <span class="font-bold text-white">{{ number_format($pendingCount) }}</span>
                </div>
                <div class="flex justify-between items-center text-sky-300">
                    <span><i class="fa-solid fa-undo mr-2"></i>Refunded</span>
                    <span class="font-bold text-white">{{ number_format($refundedCount) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- FILTER BAR (premium) --}}
    <div class="mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden">
            {{-- Header --}}
            <div class="flex items-center justify-between gap-3 p-5 border-b border-slate-100">
                <div>
                    <h3 class="text-base sm:text-lg font-semibold text-slate-900">Filter Transaksi</h3>
                    <p class="text-xs sm:text-sm text-slate-500">Saring berdasarkan tanggal, metode, dan status.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.transactions.print', request()->query()) }}" target="_blank"
                        class="h-10 px-4 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800 inline-flex items-center justify-center gap-2">
                        <i class="fa-solid fa-print"></i><span class="hidden sm:inline">Print</span>
                    </a>
                    <a href="{{ route('admin.transactions.index') }}"
                        class="h-10 w-10 rounded-xl border border-slate-300 bg-white grid place-items-center hover:bg-slate-50"
                        title="Reset">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </div>

            {{-- Body --}}
            <div class="p-5">
                <form method="GET" action="{{ route('admin.transactions.index') }}"
                    class="grid grid-cols-1 lg:grid-cols-6 gap-4">
                    {{-- Keyword --}}
                    <div class="lg:col-span-2 relative">
                        <input type="text" name="q" value="{{ $q }}" placeholder="Cari ID/Ref/Order…"
                            class="w-full h-12 pl-12 pr-4 rounded-xl border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-gold-leaf focus:ring-2 focus:ring-gold-leaf/20 transition">
                        <span class="absolute inset-y-0 left-0 w-12 grid place-items-center text-slate-400">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                    </div>

                    {{-- Date range --}}
                    <input type="date" name="date_from" value="{{ $dateFrom }}"
                        class="h-12 rounded-xl border-2 border-slate-200 bg-white px-3">
                    <input type="date" name="date_to" value="{{ $dateTo }}"
                        class="h-12 rounded-xl border-2 border-slate-200 bg-white px-3">

                    {{-- Method --}}
                    <select name="method" class="h-12 rounded-xl border-2 border-slate-200 bg-white px-3">
                        <option value="">Semua metode</option>
                        @foreach ($methods as $val => $label)
                            <option value="{{ $val }}" @selected($methodQ === $val)>{{ $label }}</option>
                        @endforeach
                    </select>

                    {{-- Status --}}
                    <select name="status" class="h-12 rounded-xl border-2 border-slate-200 bg-white px-3">
                        <option value="">Semua status</option>
                        <option value="paid" @selected($statusQ === 'paid')>Paid</option>
                        <option value="pending" @selected($statusQ === 'pending')>Pending</option>
                        <option value="refunded" @selected($statusQ === 'refunded')>Refunded</option>
                    </select>

                    {{-- Actions --}}
                    <div class="lg:col-span-6 flex items-center justify-end gap-3">
                        <div class="hidden sm:flex items-center gap-2 mr-auto">
                            <span class="text-xs text-slate-500">Kisaran cepat:</span>
                            <a href="{{ qurl(['date_from' => $today, 'date_to' => $today]) }}"
                                class="h-8 px-3 rounded-full border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs inline-flex items-center justify-center">
                                Hari ini
                            </a>
                            <a href="{{ qurl(['date_from' => $past7, 'date_to' => $today]) }}"
                                class="h-8 px-3 rounded-full border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs inline-flex items-center justify-center">
                                7 hari
                            </a>
                            <a href="{{ qurl(['date_from' => $startWeek, 'date_to' => $today]) }}"
                                class="h-8 px-3 rounded-full border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs inline-flex items-center justify-center">
                                Minggu ini
                            </a>
                            <a href="{{ qurl(['date_from' => $startMonth, 'date_to' => $today]) }}"
                                class="h-8 px-3 rounded-full border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs inline-flex items-center justify-center">
                                Bulan ini
                            </a>
                        </div>

                        <a href="{{ route('admin.transactions.index') }}"
                            class="h-11 w-11 rounded-xl border border-slate-300 bg-white grid place-items-center hover:bg-slate-50"
                            title="Reset semua">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                        <button
                            class="h-11 px-6 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 inline-flex items-center justify-center gap-2">
                            <i class="fa-solid fa-filter"></i><span>Terapkan</span>
                        </button>
                    </div>
                </form>

                {{-- Active filter chips --}}
                @if ($q || $dateFrom || $dateTo || $methodQ || $statusQ)
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <span class="text-xs text-slate-500">Filter aktif:</span>
                        @if ($q)
                            <a href="{{ qurl([], ['q']) }}"
                                class="h-8 px-3 rounded-full bg-slate-100 text-slate-700 text-xs inline-flex items-center justify-center gap-2 ring-1 ring-slate-200 hover:bg-slate-200">
                                <i class="fa-solid fa-xmark text-slate-500"></i> Keyword: “{{ $q }}”
                            </a>
                        @endif
                        @if ($dateFrom)
                            <a href="{{ qurl([], ['date_from']) }}"
                                class="h-8 px-3 rounded-full bg-slate-100 text-slate-700 text-xs inline-flex items-center justify-center gap-2 ring-1 ring-slate-200 hover:bg-slate-200">
                                <i class="fa-solid fa-xmark text-slate-500"></i> Dari: {{ $dateFrom }}
                            </a>
                        @endif
                        @if ($dateTo)
                            <a href="{{ qurl([], ['date_to']) }}"
                                class="h-8 px-3 rounded-full bg-slate-100 text-slate-700 text-xs inline-flex items-center justify-center gap-2 ring-1 ring-slate-200 hover:bg-slate-200">
                                <i class="fa-solid fa-xmark text-slate-500"></i> Sampai: {{ $dateTo }}
                            </a>
                        @endif
                        @if ($methodQ)
                            <a href="{{ qurl([], ['method']) }}"
                                class="h-8 px-3 rounded-full bg-slate-100 text-slate-700 text-xs inline-flex items-center justify-center gap-2 ring-1 ring-slate-200 hover:bg-slate-200">
                                <i class="fa-solid fa-xmark text-slate-500"></i> Metode: {{ strtoupper($methodQ) }}
                            </a>
                        @endif
                        @if ($statusQ)
                            <a href="{{ qurl([], ['status']) }}"
                                class="h-8 px-3 rounded-full bg-slate-100 text-slate-700 text-xs inline-flex items-center justify-center gap-2 ring-1 ring-slate-200 hover:bg-slate-200">
                                <i class="fa-solid fa-xmark text-slate-500"></i> Status: {{ ucfirst($statusQ) }}
                            </a>
                        @endif
                        <a href="{{ route('admin.transactions.index') }}"
                            class="h-8 px-3 rounded-full bg-rose-50 text-rose-600 text-xs inline-flex items-center justify-center gap-2 ring-1 ring-rose-200 hover:bg-rose-100">
                            <i class="fa-solid fa-broom"></i> Bersihkan semua
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- LIST --}}
    @if ($transactions->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-6">
            @foreach ($transactions as $t)
                @php
                    $wib = optional(Carbon::parse($t->paid_at))->timezone('Asia/Jakarta')->format('d M Y H:i');
                    $status = strtolower($t->status ?? '');
                    $statusChip = match ($status) {
                        'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                        'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
                        'refunded' => 'bg-sky-50 text-sky-700 ring-sky-200',
                        default => 'bg-slate-100 text-slate-600 ring-slate-200',
                    };
                    $accentBar = match ($status) {
                        'paid' => 'bg-gradient-to-r from-emerald-400 to-emerald-600',
                        'pending' => 'bg-gradient-to-r from-amber-400 to-amber-600',
                        'refunded' => 'bg-gradient-to-r from-sky-400 to-sky-600',
                        default => 'bg-gradient-to-r from-slate-300 to-slate-400',
                    };
                    $method = strtoupper($t->method ?? '-');
                    $customer = $t->customer_name ?? '—';
                    $tableCode = $t->table_code ?? '—';
                    $detailUrl = route('admin.transactions.show', $t->id);
                @endphp
                <article
                    class="group relative bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-2xl hover:border-slate-300 transition-all duration-300 cursor-pointer"
                    onclick="window.location='{{ $detailUrl }}'" role="button"
                    aria-label="Lihat detail transaksi {{ $t->ref_no }}">
                    <div class="absolute inset-x-0 top-0 h-1 rounded-t-2xl {{ $accentBar }}"></div>
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs text-slate-500">Ref</div>
                                <div class="font-mono font-semibold text-slate-900 truncate">{{ $t->ref_no }}</div>
                            </div>
                            <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-xs font-semibold ring-1 {{ $statusChip }}">
                                {{ ucfirst($t->status ?? '-') }}
                            </span>
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                            <div class="rounded-lg bg-slate-50 p-3">
                                <div class="text-slate-500 flex items-center gap-1"><i class="fa-regular fa-clock"></i> <span>Tanggal (WIB)</span></div>
                                <div class="text-slate-800 leading-tight">{{ $wib }}</div>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <div class="text-slate-500 flex items-center gap-1"><i class="fa-solid fa-money-check-dollar"></i> <span>Metode</span></div>
                                <div class="text-slate-800 leading-tight">{{ $method }}</div>
                            </div>
                        </div>
                        <div class="mt-4 flex items-end justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-10 w-10 rounded-xl bg-amber-50 text-amber-600 grid place-items-center ring-1 ring-amber-100">
                                    <i class="fa-regular fa-user"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-medium text-slate-900 truncate">{{ $customer }}</div>
                                    <div class="text-xs text-slate-500">Meja: {{ $tableCode }}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-xs text-slate-500">Total</div>
                                <div class="text-lg font-bold text-emerald-600">Rp {{ number_format((float) $t->amount, 0, ',', '.') }}</div>
                            </div>
                        </div>
                        <div class="mt-4 flex justify-end">
                            <a href="{{ $detailUrl }}" onclick="event.stopPropagation()"
                                class="h-9 px-4 rounded-lg bg-slate-800 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-800">
                                <i class="fa-regular fa-eye"></i>
                                <span>Detail</span>
                            </a>
                        </div>
                    </div>
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-slate-50/0 to-slate-50/0 group-hover:from-slate-50/30 group-hover:to-slate-50/0 pointer-events-none transition-colors"></div>
                </article>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="mt-8 flex items-center justify-between bg-white rounded-xl border border-slate-200 shadow-sm p-4">
            <div class="text-sm text-slate-600">
                Menampilkan <span class="font-semibold text-slate-900">{{ $transactions->firstItem() }}</span>–<span class="font-semibold text-slate-900">{{ $transactions->lastItem() }}</span> dari <span class="font-semibold text-slate-900">{{ $transactions->total() }}</span> transaksi
            </div>
            <div>
                {{ $transactions->onEachSide(1)->withQueryString()->links() }}
            </div>
        </div>
    @else
        {{-- Empty State --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-12 text-center">
            <img src="{{ asset('assets/404-notFound.jpg') }}" class="h-28 mx-auto opacity-60 mb-4" alt="">
            <p class="text-slate-600">Tidak ada transaksi yang cocok.</p>
        </div>
    @endif
@endsection
