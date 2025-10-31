@extends('layouts.admin')

@section('title', 'Keuangan')
@section('header', 'Laporan Keuangan')

@section('content')
    @php
        $fmt = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    @endphp

    {{-- FILTER BAR --}}
    <div class="mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg">
            <div class="p-6">
                <form method="GET" action="{{ route('admin.finance.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Dari</label>
                        <input type="date" name="date_from" value="{{ $from }}"
                            class="h-11 w-full rounded-xl border-2 border-slate-200 bg-white px-3">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Sampai</label>
                        <input type="date" name="date_to" value="{{ $to }}"
                            class="h-11 w-full rounded-xl border-2 border-slate-200 bg-white px-3">
                    </div>

                    <div class="md:col-span-3 flex items-end justify-end gap-3">
                        <a href="{{ route('admin.finance.print', request()->query()) }}" target="_blank"
                            class="h-11 px-5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-700 inline-flex items-center justify-center gap-2">
                            <i class="fa-solid fa-print"></i><span>Print</span>
                        </a>
                        <a href="{{ route('admin.finance.index') }}"
                            class="h-11 w-11 rounded-xl border border-slate-300 bg-white grid place-items-center hover:bg-slate-50"
                            title="Reset">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                        <button
                            class="h-11 px-6 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 inline-flex items-center justify-center gap-2">
                            <i class="fa-solid fa-filter"></i><span>Terapkan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ===== KPI CARDS (Versi Berwarna) ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-6">
        {{-- Card Omzet --}}
        <div class="bg-emerald-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div>
                <p class="text-emerald-100 text-sm">Omzet</p>
                <span class="text-1xl font-bold">{{ $fmt($kpi->omzet ?? 0) }}</span>
            </div>
        </div>

        {{-- Card Transaksi --}}
        <div class="bg-blue-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-receipt"></i>
            </div>
            <div>
                <p class="text-blue-100 text-sm">Transaksi</p>
                <span class="text-3xl font-bold">{{ number_format((int) ($kpi->trx_count ?? 0), 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- Card Rata-rata Order --}}
        <div class="bg-indigo-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-chart-line"></i>
            </div>
            <div>
                <p class="text-indigo-100 text-sm">Rata-rata Order</p>
                <span class="text-1xl font-bold">{{ $fmt($aov) }}</span>
            </div>
        </div>

        {{-- Card Pajak + Service --}}
        <div class="bg-slate-700 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-percent"></i>
            </div>
            <div>
                <p class="text-slate-200 text-sm">Pajak + Service</p>
                <span class="text-1xl font-bold">{{ $fmt(($kpi->tax ?? 0) + ($kpi->service_charge ?? 0) + ($kpi->gratuity ?? 0)) }}</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- BY METHOD --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-semibold text-slate-900">Pembayaran per Metode</h3>
            </div>
            <div class="p-6">
                @if (($methods ?? collect())->count())
                    <div class="space-y-3">
                        @foreach ($methods as $m)
                            <div class="flex items-center justify-between rounded-xl border border-slate-200 p-3">
                                <div class="font-medium text-slate-800">{{ $m->label }}</div>
                                <div class="text-right">
                                    <div class="text-slate-900 font-semibold">{{ $fmt($m->amount) }}</div>
                                    <div class="text-xs text-slate-500">{{ number_format((int) $m->cnt, 0, ',', '.') }} trx
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-8 text-center text-slate-600">Belum ada data metode pembayaran pada rentang ini.</div>
                @endif
            </div>
        </div>

        {{-- TOP MENU --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
            <div class="p-5 border-b border-slate-100">
                <h3 class="text-base font-semibold text-slate-900">Top Menu (5 Terlaris)</h3>
                <p class="text-sm text-slate-600">Periode {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} –
                    {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}</p>
            </div>
            <div class="p-5 space-y-4">
                @forelse($topMenus as $i => $m)
                    @php
                        $rank = $i + 1;
                        $qty = (int) ($m->sold_qty ?? 0);
                        $rev = (float) ($m->revenue ?? 0);
                    @endphp
                    <div class="flex items-center gap-4">
                        <div class="w-9 h-9 rounded-xl bg-slate-900 text-white grid place-items-center text-sm font-bold">
                            {{ $rank }}</div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <div class="font-medium text-slate-900 truncate">{{ $m->name }}</div>
                                <div class="text-sm text-slate-600 whitespace-nowrap">{{ $qty }}x</div>
                            </div>
                            <div class="mt-1 text-xs text-slate-500">Pendapatan: Rp {{ number_format($rev, 0, ',', '.') }}
                            </div>
                            <div class="mt-2 h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-2 rounded-full bg-yellow-400" style="width: {{ min(100, $qty * 10) }}%"></div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-sm text-slate-500">Belum ada data penjualan pada periode ini.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- DAILY TABLE --}}
    <div class="mt-6 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-semibold text-slate-900">Ringkasan Harian</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="text-left text-xs text-slate-500">
                        <th class="px-6 py-3">Tanggal</th>
                        <th class="px-6 py-3">Transaksi</th>
                        <th class="px-6 py-3 text-right">Omzet</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($daily as $d)
                        @php
                            $tgl = \Carbon\Carbon::parse($d->d)->timezone('Asia/Jakarta')->format('d M Y');
                        @endphp
                        <tr>
                            <td class="px-6 py-3 text-slate-800">{{ $tgl }} WIB</td>
                            <td class="px-6 py-3 text-slate-800">{{ number_format((int) $d->trx, 0, ',', '.') }}</td>
                            <td class="px-6 py-3 text-right font-semibold text-slate-900">{{ $fmt($d->omzet) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-slate-600">Tidak ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
