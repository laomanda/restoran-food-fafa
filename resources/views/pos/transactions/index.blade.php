@extends('layouts.pos')

@section('title','Transaksi')
@section('header','POS • Transaksi')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

  {{-- =================================================================================== --}}
  {{-- Filter Bar - Diubah menggunakan Flexbox untuk layout yang lebih responsif dan rapi --}}
  {{-- =================================================================================== --}}
  <form method="GET" class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4">
    <div class="flex flex-wrap items-end gap-4">
      {{-- Filter Dari --}}
      <div class="flex-grow" style="min-width: 150px;">
        <label for="filter-from" class="text-xs font-semibold text-slate-600 block">Dari</label>
        <input type="date" id="filter-from" name="from" value="{{ $filters['from'] }}"
               class="mt-1 w-full h-10 rounded-lg border-slate-300 focus:border-yellow-400 focus:ring focus:ring-yellow-400 focus:ring-opacity-50">
      </div>
      {{-- Filter Sampai --}}
      <div class="flex-grow" style="min-width: 150px;">
        <label for="filter-to" class="text-xs font-semibold text-slate-600 block">Sampai</label>
        <input type="date" id="filter-to" name="to" value="{{ $filters['to'] }}"
               class="mt-1 w-full h-10 rounded-lg border-slate-300 focus:border-yellow-400 focus:ring focus:ring-yellow-400 focus:ring-opacity-50">
      </div>
      {{-- Filter Metode --}}
      <div class="flex-grow" style="min-width: 150px;">
        <label for="filter-method" class="text-xs font-semibold text-slate-600 block">Metode</label>
        <select id="filter-method" name="method" class="mt-1 w-full h-10 rounded-lg border-slate-300 focus:border-yellow-400 focus:ring focus:ring-yellow-400 focus:ring-opacity-50">
          <option value="">Semua</option>
          @foreach($methods as $m)
            <option value="{{ $m }}" @selected($filters['method']===$m)>{{ strtoupper($m) }}</option>
          @endforeach
        </select>
      </div>
      {{-- Filter Pencarian (dibuat lebih lebar) --}}
      <div class="flex-grow" style="min-width: 250px;">
        <label for="filter-q" class="text-xs font-semibold text-slate-600 block">Pencarian</label>
        <input type="text" id="filter-q" name="q" placeholder="Order No / Meja / Kasir" value="{{ $filters['q'] }}"
               class="mt-1 w-full h-10 rounded-lg border-slate-300 focus:border-yellow-400 focus:ring focus:ring-yellow-400 focus:ring-opacity-50">
      </div>

      {{-- GRUP TOMBOL AKSI - Semua tombol digabung di sini --}}
      <div class="flex items-center gap-2 flex-wrap">
        <button class="h-10 px-4 inline-flex items-center justify-center rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition-colors font-semibold">Terapkan</button>
        <a href="{{ route('pos.transactions.index') }}" class="h-10 px-4 inline-flex items-center justify-center rounded-lg border border-slate-300 hover:bg-slate-50 transition-colors font-semibold">Reset</a>
        <a href="{{ route('pos.transactions.export.pdf', request()->query()) }}" target="_blank"
           class="h-10 px-4 inline-flex items-center justify-center gap-2 rounded-lg bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 transition">
           <i class="fa-solid fa-file-pdf"></i>
           <span>Export PDF</span>
        </a>
      </div>
    </div>
  </form>

  {{-- KPI Cards (dengan BG dan Ikon) --}}
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-blue-100 border border-blue-200 rounded-2xl p-4 shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <div class="text-sm text-blue-700 font-semibold">Omzet</div>
                <div class="mt-1 text-2xl font-bold text-blue-900">Rp {{ number_format($kpi['total'],0,',','.') }}</div>
                <div class="text-xs text-slate-500 mt-1">
                    Periode: {{ \Carbon\Carbon::parse($filters['from'])->format('d M') }} – {{ \Carbon\Carbon::parse($filters['to'])->format('d M Y') }}
                </div>
            </div>
            <div class="h-12 w-12 rounded-lg bg-blue-200 flex items-center justify-center">
                <i class="fa-solid fa-sack-dollar text-blue-600 text-xl"></i>
            </div>
        </div>
    </div>
    <div class="bg-emerald-100 border border-emerald-200 rounded-2xl p-4 shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <div class="text-sm text-emerald-700 font-semibold">Jumlah Transaksi</div>
                <div class="mt-1 text-2xl font-bold text-emerald-900">{{ number_format($kpi['count']) }}</div>
            </div>
            <div class="h-12 w-12 rounded-lg bg-emerald-200 flex items-center justify-center">
                <i class="fa-solid fa-receipt text-emerald-600 text-xl"></i>
            </div>
        </div>
    </div>
    <div class="bg-amber-100 border border-amber-200 rounded-2xl p-4 shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <div class="text-sm text-amber-700 font-semibold">Rata-rata Tiket</div>
                <div class="mt-1 text-2xl font-bold text-amber-900">Rp {{ number_format($kpi['avg'],0,',','.') }}</div>
            </div>
            <div class="h-12 w-12 rounded-lg bg-amber-200 flex items-center justify-center">
                <i class="fa-solid fa-file-invoice-dollar text-amber-600 text-xl"></i>
            </div>
        </div>
    </div>
    <div class="bg-indigo-100 border border-indigo-200 rounded-2xl p-4 shadow-sm">
        @php $top = $kpi['by_method'][0] ?? null; @endphp
        <div class="flex items-start justify-between">
            <div>
                <div class="text-sm text-indigo-700 font-semibold">Metode Teratas</div>
                <div class="mt-1 text-2xl font-bold text-indigo-900">{{ $top? strtoupper($top->m) : '—' }}</div>
                <div class="text-xs text-slate-500 mt-1">
                    {{ $top ? 'Rp '.number_format($top->amt,0,',','.') : '—' }}
                </div>
            </div>
            <div class="h-12 w-12 rounded-lg bg-indigo-200 flex items-center justify-center">
                <i class="fa-solid fa-credit-card text-indigo-600 text-xl"></i>
            </div>
        </div>
    </div>
  </div>

  {{-- Komposisi Metode --}}
  <div class="bg-white border border-slate-200 rounded-2xl p-4">
    <div class="text-sm font-semibold mb-3">Komposisi Metode Pembayaran</div>
    <div class="space-y-3">
      @php $tot = max(1, (float)$kpi['total']); @endphp
      @forelse($kpi['by_method'] as $row)
        @php $pct = round(($row->amt / $tot) * 100, 1); @endphp
        <div>
          <div class="flex items-center justify-between text-sm">
            <div class="font-medium">{{ strtoupper($row->m) }}</div>
            <div class="text-slate-600">{{ $pct }}% • Rp {{ number_format($row->amt,0,',','.') }}</div>
          </div>
          <div class="mt-1 h-2 rounded-full bg-slate-200 overflow-hidden">
            <div class="h-2 bg-yellow-400" style="width: {{ $pct }}%"></div>
          </div>
        </div>
      @empty
        <div class="text-slate-500 text-sm p-4 text-center">Tidak ada data.</div>
      @endforelse
    </div>
  </div>

  {{-- Tabel --}}
   <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
      <div class="font-semibold">Daftar Transaksi</div>
      <div class="text-sm text-slate-500">Total: {{ number_format($rows->total()) }}</div>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-slate-600 font-semibold">
          <tr>
            <th class="text-left px-4 py-3">Waktu</th>
            <th class="text-left px-4 py-3">Order</th>
            <th class="text-left px-4 py-3">Meja</th>
            <th class="text-left px-4 py-3">Kasir</th>
            <th class="text-left px-4 py-3">Metode</th>
            <th class="text-right px-4 py-3">Total</th>
            <th class="text-center px-4 py-3">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @forelse($rows as $r)
            <tr>
              <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($r->paid_at)->format('d M Y H:i') }}</td>
              <td class="px-4 py-3">{{ $r->order_no ?? ('#'.$r->id) }}</td>
              <td class="px-4 py-3">{{ $r->table_code ?? '—' }}</td>
              <td class="px-4 py-3">{{ $r->cashier ?? '—' }}</td>
              <td class="px-4 py-3">{{ strtoupper($r->method ?? '—') }}</td>
              <td class="px-4 py-3 text-right font-semibold">Rp {{ number_format($r->total,0,',','.') }}</td>
              <td class="px-4 py-3 text-center">
                <a class="inline-flex items-center justify-center gap-2 h-9 px-3 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold transition"
                   href="{{ route('pos.transactions.receipt.html', $r->id) }}" target="_blank">
                  <i class="fa-regular fa-file-lines text-slate-500"></i> Struk
                </a>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">Tidak ada transaksi pada rentang ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($rows->hasPages())
    <div class="px-4 py-3 border-t border-slate-100">{{ $rows->onEachSide(1)->links() }}</div>
    @endif
  </div>

</div>
@endsection
