@extends('layouts.pos')

@section('title','Daftar Transaksi')
@section('header','POS • Daftar Transaksi')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

  {{-- =================================================================================== --}}
  {{-- Filter Bar - Didesain ulang untuk pengalaman pengguna yang lebih baik --}}
  {{-- =================================================================================== --}}
  <form method="GET" class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
      {{-- Pencarian (lebih dominan) --}}
      <div class="lg:col-span-2">
        <label for="filter-q" class="text-xs font-semibold text-slate-600 block mb-1">Cari Transaksi</label>
        <div class="relative">
          <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
          <input type="text" id="filter-q" name="q" placeholder="Order No / Meja / Kasir" value="{{ $filters['q'] }}"
                 class="w-full h-10 rounded-lg border-slate-300 pl-9 focus:border-slate-800 focus:ring-2 focus:ring-slate-800/50">
        </div>
      </div>
      {{-- Filter Dari --}}
      <div>
        <label for="filter-from" class="text-xs font-semibold text-slate-600 block mb-1">Dari Tanggal</label>
        <input type="date" id="filter-from" name="from" value="{{ $filters['from'] }}"
               class="w-full h-10 rounded-lg border-slate-300 focus:border-slate-800 focus:ring-2 focus:ring-slate-800/50">
      </div>
      {{-- Filter Sampai --}}
      <div>
        <label for="filter-to" class="text-xs font-semibold text-slate-600 block mb-1">Sampai Tanggal</label>
        <input type="date" id="filter-to" name="to" value="{{ $filters['to'] }}"
               class="w-full h-10 rounded-lg border-slate-300 focus:border-slate-800 focus:ring-2 focus:ring-slate-800/50">
      </div>
      {{-- Filter Metode --}}
      <div>
        <label for="filter-method" class="text-xs font-semibold text-slate-600 block mb-1">Metode</label>
        <select id="filter-method" name="method" class="w-full h-10 rounded-lg border-slate-300 focus:border-slate-800 focus:ring-2 focus:ring-slate-800/50">
          <option value="">Semua Metode</option>
          @foreach($methods as $m)
            <option value="{{ $m }}" @selected($filters['method']===$m)>{{ strtoupper($m) }}</option>
          @endforeach
        </select>
      </div>
      {{-- Tombol Aksi --}}
      <div class="flex items-end">
        <button class="w-full h-10 px-4 inline-flex items-center justify-center rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition-colors font-semibold">
          Filter
        </button>
      </div>
    </div>
    {{-- Tombol Aksi Tambahan --}}
    <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
      <a href="{{ route('pos.transactions.index') }}" class="h-9 px-4 inline-flex items-center justify-center rounded-lg border border-slate-300 hover:bg-slate-50 transition-colors font-semibold text-sm">
        Reset Filter
      </a>
      <a href="{{ route('pos.transactions.export.pdf', request()->query()) }}" target="_blank"
         class="h-9 px-4 inline-flex items-center justify-center gap-2 rounded-lg bg-rose-600 text-white font-bold hover:bg-rose-700 transition text-sm">
         <i class="fa-solid fa-file-pdf"></i>
         <span>Export PDF</span>
      </a>
    </div>
  </form>

  {{-- =================================================================================== --}}
  {{-- KPI Cards - Didesain ulang dengan warna, ikon, dan layout yang lebih tematik --}}
  {{-- =================================================================================== --}}
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="relative overflow-hidden bg-blue-50 border border-blue-200 rounded-2xl p-5 shadow-sm">
        <i class="fa-solid fa-sack-dollar text-blue-200 text-5xl absolute -right-4 -bottom-4"></i>
        <div class="relative">
            <div class="text-sm text-blue-700 font-semibold">Total Omzet</div>
            <div class="mt-1 text-3xl font-bold text-blue-900">@currency($kpi['total'])</div>
            <div class="text-xs text-slate-500 mt-1">
                {{ \Carbon\Carbon::parse($filters['from'])->format('d M') }} – {{ \Carbon\Carbon::parse($filters['to'])->format('d M Y') }}
            </div>
        </div>
    </div>
    <div class="relative overflow-hidden bg-emerald-50 border border-emerald-200 rounded-2xl p-5 shadow-sm">
        <i class="fa-solid fa-receipt text-emerald-200 text-5xl absolute -right-4 -bottom-4"></i>
        <div class="relative">
            <div class="text-sm text-emerald-700 font-semibold">Jumlah Transaksi</div>
            <div class="mt-1 text-3xl font-bold text-emerald-900">{{ number_format($kpi['count']) }}</div>
        </div>
    </div>
    <div class="relative overflow-hidden bg-amber-50 border border-amber-200 rounded-2xl p-5 shadow-sm">
        <i class="fa-solid fa-file-invoice-dollar text-amber-200 text-5xl absolute -right-4 -bottom-4"></i>
        <div class="relative">
            <div class="text-sm text-amber-700 font-semibold">Rata-rata Tiket</div>
            <div class="mt-1 text-3xl font-bold text-amber-900">@currency($kpi['avg'])</div>
        </div>
    </div>
    <div class="relative overflow-hidden bg-indigo-50 border border-indigo-200 rounded-2xl p-5 shadow-sm">
        @php $top = $kpi['by_method'][0] ?? null; @endphp
        <i class="fa-solid fa-credit-card text-indigo-200 text-5xl absolute -right-4 -bottom-4"></i>
        <div class="relative">
            <div class="text-sm text-indigo-700 font-semibold">Metode Teratas</div>
            <div class="mt-1 text-3xl font-bold text-indigo-900">{{ $top ? strtoupper($top->m) : '—' }}</div>
            <div class="text-xs text-slate-500 mt-1">
                {{ $top ? '('.number_format($top->c).' trx)' : '' }}
            </div>
        </div>
    </div>
  </div>

  {{-- =================================================================================== --}}
  {{-- Tabel - Didesain ulang untuk keterbacaan yang lebih baik --}}
  {{-- =================================================================================== --}}
   <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-semibold text-slate-800">Daftar Transaksi</h3>
      <div class="text-sm text-slate-500">Menampilkan {{ $rows->firstItem() }}-{{ $rows->lastItem() }} dari {{ number_format($rows->total()) }} hasil</div>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-slate-600 font-semibold">
          <tr>
            <th class="text-left px-5 py-3">Waktu</th>
            <th class="text-left px-5 py-3">Order</th>
            <th class="text-left px-5 py-3">Kasir</th>
            <th class="text-left px-5 py-3">Metode</th>
            <th class="text-right px-5 py-3">Total</th>
            <th class="text-center px-5 py-3">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @forelse($rows as $r)
            <tr class="hover:bg-slate-50 transition-colors">
              <td class="px-5 py-3 whitespace-nowrap text-slate-600">{{ \Carbon\Carbon::parse($r->paid_at)->format('d M Y, H:i') }}</td>
              <td class="px-5 py-3 font-semibold text-slate-800">
                <div class="truncate">{{ $r->order_no ?? ('#'.$r->id) }}</div>
                <div class="text-xs font-normal text-slate-500">Meja: {{ $r->table_code ?? '—' }}</div>
              </td>
              <td class="px-5 py-3 text-slate-600">{{ $r->cashier ?? '—' }}</td>
              <td class="px-5 py-3">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ strtoupper($r->method ?? '—') }}</span>
              </td>
              <td class="px-5 py-3 text-right font-bold text-slate-800">@currency($r->total)</td>
              <td class="px-5 py-3 text-center">
                {{-- Tombol dengan teks tengah --}}
                <a class="inline-flex items-center justify-center gap-2 h-9 w-9 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100 font-semibold transition"
                   href="{{ route('pos.transactions.receipt.html', $r->id) }}" target="_blank" title="Lihat Struk">
                  <i class="fa-solid fa-print text-slate-500"></i>
                </a>
              </td>
            </tr>
          @empty
            <tr>
                <td colspan="6" class="px-4 py-12 text-center text-slate-500">
                    <i class="fa-solid fa-folder-open text-4xl text-slate-300 mb-3"></i>
                    <p class="font-semibold">Tidak ada transaksi ditemukan.</p>
                    <p class="text-xs mt-1">Coba ubah filter atau rentang tanggal Anda.</p>
                </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($rows->hasPages())
    <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">{{ $rows->onEachSide(1)->links() }}</div>
    @endif
  </div>

</div>
@endsection
