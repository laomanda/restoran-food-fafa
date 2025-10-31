@extends('layouts.owner')
@section('title','Laporan Penjualan')
@section('header','Laporan Penjualan')

@push('styles')
{{-- Sedikit style tambahan untuk loading-spinner agar di tengah --}}
<style>.chart-loading{ display: grid; place-items: center; min-height: 320px; }</style>
@endpush

@section('content')
@php
  // Mengambil nilai tanggal dari request untuk ditampilkan di filter
  $from = request('from', $start->toDateString());
  $to   = request('to', $end->toDateString());
@endphp

<div x-data="reportsPage()" x-init="init()" class="max-w-7xl mx-auto space-y-6">

  {{-- =================================================================================== --}}
  {{-- Filter Bar & Aksi Utama --}}
  {{-- =================================================================================== --}}
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4">
    <form class="flex flex-wrap items-end gap-4">
      {{-- Filter Dari --}}
      <div class="flex-grow min-w-[200px]">
        <label for="filter-from" class="text-xs font-semibold text-slate-600 block mb-1">Dari Tanggal</label>
        <input type="date" id="filter-from" name="from" value="{{ $from }}"
               class="w-full h-10 rounded-lg border-slate-300 focus:border-slate-800 focus:ring-2 focus:ring-slate-800/50">
      </div>
      {{-- Filter Sampai --}}
      <div class="flex-grow min-w-[200px]">
        <label for="filter-to" class="text-xs font-semibold text-slate-600 block mb-1">Sampai Tanggal</label>
        <input type="date" id="filter-to" name="to" value="{{ $to }}"
               class="w-full h-10 rounded-lg border-slate-300 focus:border-slate-800 focus:ring-2 focus:ring-slate-800/50">
      </div>
      {{-- Tombol Aksi --}}
      <div class="flex items-center gap-2 flex-wrap">
        <button type="submit" class="h-10 px-6 inline-flex items-center justify-center rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition-colors font-semibold">
          <i class="fa-solid fa-filter text-xs mr-2"></i> Terapkan
        </button>
        <a href="{{ route('owner.reports.print', request()->query()) }}" target="_blank"
           class="h-10 px-4 inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold transition">
           <i class="fa-solid fa-print"></i>
           <span>Cetak</span>
        </a>
      </div>
    </form>
  </div>

  {{-- =================================================================================== --}}
  {{-- KPI Cards - Didesain ulang dengan 6 kartu dalam 2 baris --}}
  {{-- =================================================================================== --}}
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    {{-- KPI UTAMA --}}
    <div class="relative overflow-hidden bg-blue-50 border border-blue-200 rounded-2xl p-5 shadow-sm">
        <i class="fa-solid fa-sack-dollar text-blue-200 text-6xl absolute -right-4 -bottom-4"></i>
        <div class="relative">
            <div class="text-sm text-blue-700 font-semibold">Total Omzet</div>
            <div class="mt-1 text-3xl font-bold text-blue-900" x-text="kpi.amount">Rp 0</div>
        </div>
    </div>
    <div class="relative overflow-hidden bg-emerald-50 border border-emerald-200 rounded-2xl p-5 shadow-sm">
        <i class="fa-solid fa-receipt text-emerald-200 text-6xl absolute -right-4 -bottom-4"></i>
        <div class="relative">
            <div class="text-sm text-emerald-700 font-semibold">Jumlah Transaksi</div>
            <div class="mt-1 text-3xl font-bold text-emerald-900" x-text="kpi.count">0</div>
        </div>
    </div>
    <div class="relative overflow-hidden bg-amber-50 border border-amber-200 rounded-2xl p-5 shadow-sm">
        <i class="fa-solid fa-file-invoice-dollar text-amber-200 text-6xl absolute -right-4 -bottom-4"></i>
        <div class="relative">
            <div class="text-sm text-amber-700 font-semibold">Rata-rata Tiket</div>
            <div class="mt-1 text-3xl font-bold text-amber-900" x-text="kpi.avg">Rp 0</div>
        </div>
    </div>
    {{-- KARTU STATISTIK BARU --}}
    <div class="relative overflow-hidden bg-purple-50 border border-purple-200 rounded-2xl p-5 shadow-sm">
        <i class="fa-solid fa-trophy text-purple-200 text-6xl absolute -right-4 -bottom-4"></i>
        <div class="relative">
            <div class="text-sm text-purple-700 font-semibold">Menu Terlaris (Qty)</div>
            <div class="mt-1 text-xl font-bold text-purple-900 truncate" x-text="bestMenuByQty.name" title="Menu Terlaris"> — </div>
            <div class="text-xs text-slate-500 mt-1"><span x-text="bestMenuByQty.value">0</span> Pcs Terjual</div>
        </div>
    </div>
    <div class="relative overflow-hidden bg-teal-50 border border-teal-200 rounded-2xl p-5 shadow-sm">
        <i class="fa-solid fa-star text-teal-200 text-6xl absolute -right-4 -bottom-4"></i>
        <div class="relative">
            <div class="text-sm text-teal-700 font-semibold">Menu Paling Cuan</div>
            <div class="mt-1 text-xl font-bold text-teal-900 truncate" x-text="bestMenuByRev.name" title="Menu Paling Cuan"> — </div>
            <div class="text-xs text-slate-500 mt-1">Omzet <span x-text="bestMenuByRev.value">Rp 0</span></div>
        </div>
    </div>
    <div class="relative overflow-hidden bg-pink-50 border border-pink-200 rounded-2xl p-5 shadow-sm">
        <i class="fa-solid fa-tag text-pink-200 text-6xl absolute -right-4 -bottom-4"></i>
        <div class="relative">
            <div class="text-sm text-pink-700 font-semibold">Kategori Terlaris</div>
            <div class="mt-1 text-xl font-bold text-pink-900 truncate" x-text="bestCategory.name" title="Kategori Terlaris"> — </div>
            <div class="text-xs text-slate-500 mt-1">Omzet <span x-text="bestCategory.value">Rp 0</span></div>
        </div>
    </div>
  </div>

  {{-- =================================================================================== --}}
  {{-- Chart Interaktif (tidak ada perubahan di sini) --}}
  {{-- =================================================================================== --}}
  <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    {{-- Chart Tren Pendapatan Harian --}}
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <header class="p-4 border-b border-slate-100"><h3 class="font-semibold text-slate-800">Tren Pendapatan Harian</h3></header>
      <div class="p-4">
        <div x-show="loading.daily" class="chart-loading"><i class="fa-solid fa-spinner fa-spin text-2xl text-slate-300"></i></div>
        <div x-show="!loading.daily" id="chart-daily"></div>
      </div>
    </section>

    {{-- Chart Komposisi Pembayaran --}}
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <header class="p-4 border-b border-slate-100"><h3 class="font-semibold text-slate-800">Komposisi Pembayaran</h3></header>
      <div class="p-4">
        <div x-show="loading.mix" class="chart-loading"><i class="fa-solid fa-spinner fa-spin text-2xl text-slate-300"></i></div>
        <div x-show="!loading.mix" id="chart-mix"></div>
      </div>
    </section>

    {{-- Chart Top Menu Terlaris --}}
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <header class="p-4 border-b border-slate-100"><h3 class="font-semibold text-slate-800">Top 10 Menu Terlaris (berdasarkan Kuantitas)</h3></header>
      <div class="p-4">
        <div x-show="loading.top" class="chart-loading"><i class="fa-solid fa-spinner fa-spin text-2xl text-slate-300"></i></div>
        <div x-show="!loading.top" id="chart-top"></div>
      </div>
    </section>

    {{-- Chart Pendapatan per Kategori --}}
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <header class="p-4 border-b border-slate-100"><h3 class="font-semibold text-slate-800">Pendapatan per Kategori</h3></header>
      <div class="p-4">
        <div x-show="loading.cat" class="chart-loading"><i class="fa-solid fa-spinner fa-spin text-2xl text-slate-300"></i></div>
        <div x-show="!loading.cat" id="chart-cat"></div>
      </div>
    </section>
  </div>
</div>
@endsection

@push('scripts')
{{-- Library ApexCharts --}}
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<script>
function reportsPage() {
  return {
    // Data untuk KPI cards utama
    kpi: { amount: 'Rp 0', count: 0, avg: 'Rp 0' },

    // === DATA BARU UNTUK KARTU STATISTIK TAMBAHAN ===
    bestMenuByQty: { name: '—', value: 0 },
    bestMenuByRev: { name: '—', value: 'Rp 0' },
    bestCategory: { name: '—', value: 'Rp 0' },

    // State untuk loading spinner
    loading: { daily: true, mix: true, top: true, cat: true },
    charts: {},

    formatCurrency(num) {
      return 'Rp ' + (Math.round(num || 0)).toLocaleString('id-ID');
    },

    init() {
      this.fetchAll();
    },

    async fetchAll() {
      const params = new URLSearchParams({ from: @json($from), to: @json($to) });
      const fetchJson = (url) => fetch(url + '?' + params.toString(), { headers: { 'Accept': 'application/json' } }).then(res => res.json());

      const [dailyData, mixData, topData, catData] = await Promise.all([
        fetchJson(@json(route('owner.reports.revenueDaily'))),
        fetchJson(@json(route('owner.reports.paymentMix'))),
        fetchJson(@json(route('owner.reports.topMenus'))),
        fetchJson(@json(route('owner.reports.categoryRevenue')))
      ]);

      // 1. Update KPI cards utama
      this.kpi.amount = this.formatCurrency(mixData.total);
      this.kpi.count = (mixData.count || 0).toLocaleString('id-ID');
      const avg = mixData.count > 0 ? mixData.total / mixData.count : 0;
      this.kpi.avg = this.formatCurrency(avg);

      // === LOGIKA BARU UNTUK MENGISI KARTU STATISTIK TAMBAHAN ===
      // 2. Proses data Top Menu
      if (topData.labels && topData.labels.length > 0) {
          // Berdasarkan Kuantitas (Qty)
          const maxQty = Math.max(...topData.qty);
          const maxQtyIndex = topData.qty.indexOf(maxQty);
          this.bestMenuByQty.name = topData.labels[maxQtyIndex];
          this.bestMenuByQty.value = maxQty.toLocaleString('id-ID');

          // Berdasarkan Omzet (Revenue)
          const maxRev = Math.max(...topData.rev);
          const maxRevIndex = topData.rev.indexOf(maxRev);
          this.bestMenuByRev.name = topData.labels[maxRevIndex];
          this.bestMenuByRev.value = this.formatCurrency(maxRev);
      }

      // 3. Proses data Kategori
      if (catData.labels && catData.labels.length > 0) {
          const maxCatRev = Math.max(...catData.series);
          const maxCatIndex = catData.series.indexOf(maxCatRev);
          this.bestCategory.name = catData.labels[maxCatIndex];
          this.bestCategory.value = this.formatCurrency(maxCatRev);
      }
      // === BATAS LOGIKA BARU ===

      // Render semua chart
      this.loading.daily = false; this.renderDailyChart(dailyData);
      this.loading.mix = false; this.renderMixChart(mixData);
      this.loading.top = false; this.renderTopChart(topData);
      this.loading.cat = false; this.renderCatChart(catData);
    },

    // --- FUNGSI-FUNGSI RENDER CHART (TETAP SAMA) ---
    renderDailyChart(data) { /* ... (kode tidak berubah) ... */ },
    renderMixChart(data) { /* ... (kode tidak berubah) ... */ },
    renderTopChart(data) { /* ... (kode tidak berubah) ... */ },
    renderCatChart(data) { /* ... (kode tidak berubah) ... */ },
  }
}
// Salin fungsi render chart dari jawaban sebelumnya ke sini
reportsPage().renderDailyChart = function(data) {
  if (this.charts.daily) this.charts.daily.destroy();
  const options = { series: [{ name: 'Omzet', data: data.series }], chart: { type: 'area', height: 320, toolbar: { show: false } }, dataLabels: { enabled: false }, stroke: { curve: 'smooth', width: 3 }, xaxis: { type: 'category', categories: data.labels }, yaxis: { labels: { formatter: (val) => this.formatCurrency(val) } }, tooltip: { y: { formatter: (val) => this.formatCurrency(val) } } };
  this.charts.daily = new ApexCharts(document.querySelector("#chart-daily"), options);
  this.charts.daily.render();
};
reportsPage().renderMixChart = function(data) {
  if (this.charts.mix) this.charts.mix.destroy();
  const options = { series: data.series, labels: data.labels, chart: { type: 'donut', height: 320 }, legend: { position: 'bottom' }, plotOptions: { pie: { donut: { labels: { show: true, total: { show: true, formatter: () => this.formatCurrency(data.total) } } } } } };
  this.charts.mix = new ApexCharts(document.querySelector("#chart-mix"), options);
  this.charts.mix.render();
};
reportsPage().renderTopChart = function(data) {
  if (this.charts.top) this.charts.top.destroy();
  const options = { series: [{ name: 'Qty Terjual', data: data.qty }], chart: { type: 'bar', height: 320, toolbar: { show: false } }, plotOptions: { bar: { borderRadius: 4, horizontal: true } }, dataLabels: { enabled: true, style: { colors: ['#333'] }, offsetX: 20 }, xaxis: { categories: data.labels }, yaxis: { labels: { show: true, style: { fontSize: '11px' } } }, tooltip: { y: { formatter: (val) => `${val.toLocaleString('id-ID')} Pcs` } } };
  this.charts.top = new ApexCharts(document.querySelector("#chart-top"), options);
  this.charts.top.render();
};
reportsPage().renderCatChart = function(data) {
  if (this.charts.cat) this.charts.cat.destroy();
  const options = { series: [{ name: 'Pendapatan', data: data.series }], chart: { type: 'bar', height: 320, toolbar: { show: false } }, plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } }, dataLabels: { enabled: false }, xaxis: { categories: data.labels }, yaxis: { labels: { formatter: (val) => this.formatCurrency(val) } }, tooltip: { y: { formatter: (val) => this.formatCurrency(val) } } };
  this.charts.cat = new ApexCharts(document.querySelector("#chart-cat"), options);
  this.charts.cat.render();
};
</script>
@endpush
