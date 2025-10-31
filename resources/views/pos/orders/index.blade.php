@extends('layouts.pos')
@section('title', 'Daftar Pesanan')
@section('header', 'POS • Daftar Pesanan')

@section('content')
    {{-- BARIS 1: KARTU STATISTIK YANG LEBIH BERWARNA --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        {{-- Total Order --}}
        <div class="relative overflow-hidden rounded-xl border border-sky-200 bg-sky-50 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <h3 class="text-xs uppercase tracking-wide text-sky-700 font-semibold">Total Order</h3>
                <i class="fa-solid fa-layer-group text-sky-400 text-2xl"></i>
            </div>
            <div class="mt-2 text-3xl font-bold text-slate-800">{{ number_format($summary['count_all']) }}</div>
        </div>
        {{-- Belum Dibayar --}}
        <div class="relative overflow-hidden rounded-xl border border-amber-200 bg-amber-50 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <h3 class="text-xs uppercase tracking-wide text-amber-700 font-semibold">Belum Dibayar</h3>
                <i class="fa-solid fa-hourglass-half text-amber-400 text-2xl"></i>
            </div>
            <div class="mt-2 text-3xl font-bold text-slate-800">{{ number_format($summary['count_unpaid']) }}</div>
        </div>
        {{-- Order Hari Ini --}}
        <div class="relative overflow-hidden rounded-xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <h3 class="text-xs uppercase tracking-wide text-emerald-700 font-semibold">Order Hari Ini</h3>
                <i class="fa-solid fa-calendar-day text-emerald-400 text-2xl"></i>
            </div>
            <div class="mt-2 text-3xl font-bold text-slate-800">{{ number_format($summary['count_today']) }}</div>
        </div>
    </div>

    {{-- FORM FILTER --}}
    <form method="GET" class="mb-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <input type="text" name="q" value="{{ $kw }}" placeholder="Cari no. order / meja…"
                class="lg:col-span-2 h-11 rounded-xl bg-white border border-slate-300 px-4 text-sm focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
            <select name="status"
                class="h-11 rounded-xl bg-white border border-slate-300 px-3 text-sm focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                @php
                    $opts = [
                        'all' => 'Semua Status',
                        'unpaid' => 'Belum Bayar',
                        'paid' => 'Sudah Bayar',
                        'draft' => 'Draft',
                        'in_progress' => 'In Progress',
                        'ready' => 'Ready',
                        'cancelled' => 'Batal',
                    ];
                @endphp
                @foreach ($opts as $k => $label)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ $from }}"
                class="h-11 rounded-xl bg-white border border-slate-300 px-3 text-sm focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
            <input type="date" name="to" value="{{ $to }}"
                class="h-11 rounded-xl bg-white border border-slate-300 px-3 text-sm focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
            {{-- TOMBOL FILTER DENGAN TEKS TENGAH --}}
            <button
                class="h-11 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800 transition inline-flex items-center justify-center gap-2">
                <i class="fa-solid fa-filter text-xs"></i>
                <span>Filter</span>
            </button>
        </div>
    </form>

    {{-- TABEL DATA --}}
    <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="text-left px-4 py-3 font-semibold">Order</th>
                    <th class="text-left px-4 py-3 font-semibold">Meja</th>
                    <th class="text-left px-4 py-3 font-semibold">Dibuat</th>
                    <th class="text-left px-4 py-3 font-semibold">Status</th>
                    <th class="text-right px-4 py-3 font-semibold">Total Dibayar</th>
                    <th class="text-center px-4 py-3 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $o)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $o->order_no ?? '#' . $o->id }}</td>
                        <td class="px-4 py-3">{{ $o->table_code ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ \Carbon\Carbon::parse($o->ordered_at)->format('d M Y, H:i') }}
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $statusColors = [
                                    'draft' => 'bg-slate-100 text-slate-700',
                                    'in_progress' => 'bg-blue-100 text-blue-700',
                                    'ready' => 'bg-green-100 text-green-700',
                                    'paid' => 'bg-emerald-100 text-emerald-700',
                                    'cancelled' => 'bg-rose-100 text-rose-700',
                                ];
                                $color = $statusColors[$o->status] ?? 'bg-slate-100 text-slate-700';
                            @endphp
                            <span
                                class="inline-block px-3 py-1 rounded-full text-xs font-bold capitalize {{ $color }}">
                                {{ str_replace('_', ' ', $o->status) ?? '-' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="font-semibold text-slate-800">
                                Rp {{ number_format($o->paid_total ?? 0, 0, ',', '.') }}
                            </div>
                            <div class="text-xs text-slate-500">{{ $o->tx_count }} transaksi</div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="inline-flex items-center gap-2">
                                {{-- TOMBOL AKSI DENGAN TEKS TENGAH --}}
                                <a href="{{ route('pos.orders.show', $o->id) }}" title="Lihat Detail Order"
                                    class="h-9 w-9 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 transition inline-flex items-center justify-center">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                @if ($o->tx_count === 0)
                                    <a href="{{ route('pos.orders.summary', $o->id) }}" title="Lakukan Pembayaran"
                                        class="h-9 px-4 rounded-lg bg-amber-500 text-white hover:bg-amber-600 text-xs font-bold transition inline-flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-money-bill-wave"></i>
                                        <span>Bayar</span>
                                    </a>
                                @else
                                    <a href="{{ route('pos.transactions.receipt.html', $o->last_paid_at ? DB::table('transactions')->where('order_id', $o->id)->latest('paid_at')->value('id') : '#') }}"
                                        title="Lihat Struk"
                                        class="h-9 w-9 rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition inline-flex items-center justify-center">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            <i class="fa-solid fa-folder-open text-3xl mb-2"></i>
                            <p>Tidak ada data pesanan yang ditemukan.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($orders->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                {{ $orders->onEachSide(1)->links() }}
            </div>
        @endif
    </div>
@endsection
