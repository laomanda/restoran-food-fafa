{{-- resources/views/pos/dashboard.blade.php - CLEAN VERSION --}}
@extends('layouts.pos')

@section('title','Dashboard Kasir')
@section('header','Dashboard • Kasir')

@section('content')
<div x-data="posDashboard" x-init="initialize" class="max-w-7xl mx-auto space-y-6">
  {{-- Top Stats --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    {{-- Omzet Hari Ini --}}
    <div class="relative overflow-hidden rounded-2xl border border-amber-200 bg-amber-50 shadow-sm">
      <div class="p-5">
        <div class="flex items-center justify-between">
            <h3 class="text-xs uppercase tracking-wide text-amber-700 font-semibold">Omzet Hari Ini</h3>
            <i class="fa-solid fa-sack-dollar text-amber-500 text-2xl"></i>
        </div>
        <div class="mt-2 flex items-end justify-between gap-3">
          <div class="text-3xl font-extrabold text-slate-900" x-text="formatCurrency(kpi.today_amount)">Rp 0</div>
          <div class="text-xs px-2 py-0.5 rounded-lg whitespace-nowrap"
               :class="kpi.growth_pct >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
               x-show="kpi.growth_pct !== null"
               x-text="(kpi.growth_pct >= 0 ? '+' : '') + kpi.growth_pct + '%'"></div>
        </div>
        <div class="mt-1 text-xs text-amber-800/80">
          vs Kemarin: <span class="font-semibold" x-text="formatCurrency(kpi.yday_amount)">Rp 0</span>
        </div>
      </div>
    </div>

    {{-- Transaksi Hari Ini --}}
    <div class="relative overflow-hidden rounded-2xl border border-sky-200 bg-sky-50 shadow-sm">
      <div class="p-5">
        <div class="flex items-center justify-between">
            <h3 class="text-xs uppercase tracking-wide text-sky-700 font-semibold">Total Transaksi</h3>
            <i class="fa-solid fa-receipt text-sky-500 text-2xl"></i>
        </div>
        <div class="mt-2 text-3xl font-extrabold text-slate-900" x-text="kpi.tx_count">0</div>
        <div class="mt-1 text-xs text-sky-800/80">
          Order Belum Bayar: <span class="font-semibold" x-text="kpi.unpaid_orders">0</span>
        </div>
      </div>
    </div>

    {{-- Rata-rata Nilai Transaksi (AOV) --}}
    <div class="relative overflow-hidden rounded-2xl border border-emerald-200 bg-emerald-50 shadow-sm">
      <div class="p-5">
        <div class="flex items-center justify-between">
            <h3 class="text-xs uppercase tracking-wide text-emerald-700 font-semibold">Rata-rata Transaksi</h3>
            <i class="fa-solid fa-chart-line text-emerald-500 text-2xl"></i>
        </div>
        <div class="mt-2 text-3xl font-extrabold text-slate-900" x-text="formatCurrency(kpi.avg_ticket)">Rp 0</div>
        <div class="mt-1 text-xs text-emerald-800/80">
            Average Order Value
        </div>
      </div>
    </div>

    {{-- Jam Tersibuk --}}
    <div class="relative overflow-hidden rounded-2xl border border-violet-200 bg-violet-50 shadow-sm">
      <div class="p-5">
        <div class="flex items-center justify-between">
            <h3 class="text-xs uppercase tracking-wide text-violet-700 font-semibold">Jam Tersibuk</h3>
            <i class="fa-solid fa-clock text-violet-500 text-2xl"></i>
        </div>
        <div class="mt-2 text-3xl font-extrabold text-slate-900" x-text="busiestHour.label">—</div>
        <div class="mt-1 text-xs text-violet-800/80">
          Omzet: <span class="font-semibold" x-text="formatCurrency(busiestHour.amount)">Rp 0</span>
        </div>
      </div>
    </div>
  </div>

  {{-- Charts Row 1: Hourly & Methods --}}
  <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
    {{-- Omzet per Jam --}}
    <section class="lg:col-span-3 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
      <header class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
        <h3 class="font-semibold text-slate-900">Omzet per Jam (Hari Ini)</h3>
        <button @click="loadHourlyData"
                class="text-xs text-slate-500 hover:text-slate-700"
                :disabled="loading.hourly">
          <i class="fa-solid fa-rotate" :class="{'fa-spin': loading.hourly}"></i>
        </button>
      </header>
      <div class="p-4">
        <div id="chart-hourly" class="h-[300px]"></div>
      </div>
    </section>

    {{-- Metode Pembayaran --}}
    <section class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
      <header class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
        <h3 class="font-semibold text-slate-900">Metode Pembayaran</h3>
        <button @click="loadMethodsData"
                class="text-xs text-slate-500 hover:text-slate-700"
                :disabled="loading.methods">
          <i class="fa-solid fa-rotate" :class="{'fa-spin': loading.methods}"></i>
        </button>
      </header>
      <div class="p-4">
        <div id="chart-methods" class="h-[300px]"></div>
      </div>
    </section>
  </div>

  {{-- Charts Row 2: Top Menus & Categories --}}
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Top 5 Menu Terjual --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
      <header class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
        <h3 class="font-semibold text-slate-900">Top 5 Menu Terjual</h3>
        <button @click="loadTopMenusData"
                class="text-xs text-slate-500 hover:text-slate-700"
                :disabled="loading.topMenus">
          <i class="fa-solid fa-rotate" :class="{'fa-spin': loading.topMenus}"></i>
        </button>
      </header>
      <div class="p-4">
        <div id="chart-top-menus" class="h-[280px]"></div>
      </div>
    </section>

    {{-- Pendapatan per Kategori --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
      <header class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
        <h3 class="font-semibold text-slate-900">Pendapatan per Kategori</h3>
        <button @click="loadCategoriesData"
                class="text-xs text-slate-500 hover:text-slate-700"
                :disabled="loading.categories">
          <i class="fa-solid fa-rotate" :class="{'fa-spin': loading.categories}"></i>
        </button>
      </header>
      <div class="p-4">
        <div id="chart-categories" class="h-[280px]"></div>
      </div>
    </section>
  </div>

  {{-- Recent Transactions --}}
  <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
    <header class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-semibold text-slate-900">Transaksi Terakhir</h3>
      <div class="flex items-center gap-3">
        <button @click="loadRecentData"
                class="text-xs text-slate-500 hover:text-slate-700"
                :disabled="loading.recent">
          <i class="fa-solid fa-rotate" :class="{'fa-spin': loading.recent}"></i>
        </button>
        <a href="{{ route('pos.transactions.index') }}"
           class="text-sm font-semibold text-slate-700 hover:text-slate-900">
          Lihat semua <i class="fa-solid fa-arrow-right ml-1"></i>
        </a>
      </div>
    </header>
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50">
          <tr class="text-left text-xs font-semibold text-slate-600 uppercase">
            <th class="px-5 py-3">Waktu</th>
            <th class="px-5 py-3">Order No</th>
            <th class="px-5 py-3">Meja</th>
            <th class="px-5 py-3">Metode</th>
            <th class="px-5 py-3">Kasir</th>
            <th class="px-5 py-3 text-right">Total</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr x-show="loading.recent">
            <td colspan="6" class="px-5 py-8 text-center text-slate-500 text-sm">
              <i class="fa-solid fa-spinner fa-spin mr-2"></i>Memuat data...
            </td>
          </tr>
          <tr x-show="!loading.recent && recentTx.length === 0">
            <td colspan="6" class="px-5 py-8 text-center text-slate-500 text-sm">
              Belum ada transaksi hari ini
            </td>
          </tr>
          <template x-for="tx in recentTx" :key="tx.id">
            <tr class="hover:bg-slate-50 transition">
              <td class="px-5 py-3 text-sm text-slate-600" x-text="formatDateTime(tx.paid_at)"></td>
              <td class="px-5 py-3 text-sm font-medium text-slate-900" x-text="tx.order_no"></td>
              <td class="px-5 py-3 text-sm text-slate-600" x-text="tx.table_code"></td>
              <td class="px-5 py-3">
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700"
                      x-text="tx.method"></span>
              </td>
              <td class="px-5 py-3 text-sm text-slate-600" x-text="tx.cashier || '—'"></td>
              <td class="px-5 py-3 text-sm font-semibold text-slate-900 text-right" x-text="formatCurrency(tx.total)"></td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </section>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.45.1"></script>
<script>
document.addEventListener('alpine:init', () => {
  Alpine.data('posDashboard', () => ({
    // State Management
    kpi: {
      today_amount: {{ $kpi['today_amount'] ?? 0 }},
      yday_amount: {{ $kpi['yday_amount'] ?? 0 }},
      growth_pct: {{ $kpi['growth_pct'] ?? 'null' }},
      avg_ticket: {{ $kpi['avg_ticket'] ?? 0 }},
      tx_count: {{ $kpi['tx_count'] ?? 0 }},
      unpaid_orders: {{ $kpi['unpaid_orders'] ?? 0 }}
    },

    loading: {
      hourly: false,
      methods: false,
      topMenus: false,
      categories: false,
      recent: false
    },

    chartData: {
      hourly: { labels: [], series: [] },
      methods: { labels: [], series: [], total: 0 },
      topMenus: { labels: [], qty: [], rev: [] },
      categories: { labels: [], series: [] }
    },

    recentTx: [],

    busiestHour: {
      label: '—',
      amount: 0
    },

    chartInstances: {
      hourly: null,
      methods: null,
      topMenus: null,
      categories: null
    },

    // Initialization
    initialize() {
      this.$nextTick(() => {
        this.loadAllData();
      });
    },

    loadAllData() {
      this.loadHourlyData();
      this.loadMethodsData();
      this.loadTopMenusData();
      this.loadCategoriesData();
      this.loadRecentData();
    },

    // Data Loaders
    async loadHourlyData() {
      if (this.loading.hourly) return;
      this.loading.hourly = true;

      try {
        const response = await fetch('{{ route("pos.dashboard.todayHourly") }}');
        if (!response.ok) throw new Error('Failed to load hourly data');

        const data = await response.json();
        this.chartData.hourly = data;

        // Calculate busiest hour
        const maxValue = Math.max(...data.series);
        const maxIndex = data.series.indexOf(maxValue);
        this.busiestHour = {
          label: maxIndex >= 0 ? `${data.labels[maxIndex]}:00` : '—',
          amount: maxValue || 0
        };

        this.renderHourlyChart();
      } catch (error) {
        console.error('Hourly data error:', error);
      } finally {
        this.loading.hourly = false;
      }
    },

    async loadMethodsData() {
      if (this.loading.methods) return;
      this.loading.methods = true;

      try {
        const response = await fetch('{{ route("pos.dashboard.methodsPie") }}');
        if (!response.ok) throw new Error('Failed to load methods data');

        const data = await response.json();
        this.chartData.methods = data;
        this.renderMethodsChart();
      } catch (error) {
        console.error('Methods data error:', error);
      } finally {
        this.loading.methods = false;
      }
    },

    async loadTopMenusData() {
      if (this.loading.topMenus) return;
      this.loading.topMenus = true;

      try {
        const response = await fetch('{{ route("pos.dashboard.topMenusToday") }}');
        if (!response.ok) throw new Error('Failed to load top menus');

        const data = await response.json();
        this.chartData.topMenus = data;
        this.renderTopMenusChart();
      } catch (error) {
        console.error('Top menus error:', error);
      } finally {
        this.loading.topMenus = false;
      }
    },

    async loadCategoriesData() {
      if (this.loading.categories) return;
      this.loading.categories = true;

      try {
        const response = await fetch('{{ route("pos.dashboard.categoryBarToday") }}');
        if (!response.ok) throw new Error('Failed to load categories');

        const data = await response.json();
        this.chartData.categories = data;
        this.renderCategoriesChart();
      } catch (error) {
        console.error('Categories error:', error);
      } finally {
        this.loading.categories = false;
      }
    },

    async loadRecentData() {
      if (this.loading.recent) return;
      this.loading.recent = true;

      try {
        const response = await fetch('{{ route("pos.dashboard.lastTransactions") }}');
        if (!response.ok) throw new Error('Failed to load recent transactions');

        const data = await response.json();
        this.recentTx = data;
      } catch (error) {
        console.error('Recent transactions error:', error);
      } finally {
        this.loading.recent = false;
      }
    },

    // Chart Renderers
    renderHourlyChart() {
      const element = document.getElementById('chart-hourly');
      if (!element) return;

      if (this.chartInstances.hourly) {
        this.chartInstances.hourly.destroy();
      }

      const options = {
        series: [{
          name: 'Omzet',
          data: this.chartData.hourly.series || []
        }],
        chart: {
          type: 'area',
          height: 300,
          toolbar: { show: false },
          zoom: { enabled: false }
        },
        colors: ['#f59e0b'],
        dataLabels: { enabled: false },
        stroke: {
          curve: 'smooth',
          width: 2
        },
        fill: {
          type: 'gradient',
          gradient: {
            shadeIntensity: 1,
            opacityFrom: 0.4,
            opacityTo: 0.1
          }
        },
        xaxis: {
          categories: this.chartData.hourly.labels || [],
          labels: {
            formatter: (val) => val + ':00'
          }
        },
        yaxis: {
          labels: {
            formatter: (val) => this.formatCurrency(val)
          }
        },
        tooltip: {
          y: {
            formatter: (val) => this.formatCurrency(val)
          }
        }
      };

      this.chartInstances.hourly = new ApexCharts(element, options);
      this.chartInstances.hourly.render();
    },

    renderMethodsChart() {
      const element = document.getElementById('chart-methods');
      if (!element) return;

      if (this.chartInstances.methods) {
        this.chartInstances.methods.destroy();
      }

      const options = {
        series: this.chartData.methods.series || [],
        labels: this.chartData.methods.labels || [],
        chart: {
          type: 'donut',
          height: 300
        },
        colors: ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6', '#64748b'],
        legend: {
          position: 'bottom'
        },
        tooltip: {
          y: {
            formatter: (val) => this.formatCurrency(val)
          }
        },
        plotOptions: {
          pie: {
            donut: {
              size: '65%',
              labels: {
                show: true,
                total: {
                  show: true,
                  label: 'Total',
                  formatter: () => this.formatCurrency(this.chartData.methods.total)
                }
              }
            }
          }
        }
      };

      this.chartInstances.methods = new ApexCharts(element, options);
      this.chartInstances.methods.render();
    },

    renderTopMenusChart() {
      const element = document.getElementById('chart-top-menus');
      if (!element) return;

      if (this.chartInstances.topMenus) {
        this.chartInstances.topMenus.destroy();
      }

      const options = {
        series: [{
          name: 'Qty Terjual',
          data: this.chartData.topMenus.qty || []
        }],
        chart: {
          type: 'bar',
          height: 280,
          toolbar: { show: false }
        },
        colors: ['#3b82f6'],
        plotOptions: {
          bar: {
            borderRadius: 4,
            horizontal: true
          }
        },
        dataLabels: {
          enabled: true
        },
        xaxis: {
          categories: this.chartData.topMenus.labels || []
        }
      };

      this.chartInstances.topMenus = new ApexCharts(element, options);
      this.chartInstances.topMenus.render();
    },

    renderCategoriesChart() {
      const element = document.getElementById('chart-categories');
      if (!element) return;

      if (this.chartInstances.categories) {
        this.chartInstances.categories.destroy();
      }

      const options = {
        series: [{
          name: 'Pendapatan',
          data: this.chartData.categories.series || []
        }],
        chart: {
          type: 'bar',
          height: 280,
          toolbar: { show: false }
        },
        colors: ['#10b981'],
        plotOptions: {
          bar: {
            borderRadius: 4,
            columnWidth: '60%'
          }
        },
        dataLabels: {
          enabled: false
        },
        xaxis: {
          categories: this.chartData.categories.labels || []
        },
        yaxis: {
          labels: {
            formatter: (val) => this.formatCurrency(val)
          }
        },
        tooltip: {
          y: {
            formatter: (val) => this.formatCurrency(val)
          }
        }
      };

      this.chartInstances.categories = new ApexCharts(element, options);
      this.chartInstances.categories.render();
    },

    // Utility Functions
    formatCurrency(amount) {
      if (!amount && amount !== 0) return 'Rp 0';
      return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(amount));
    },

    formatDateTime(dateString) {
      if (!dateString) return '—';
      try {
        const date = new Date(dateString);
        return date.toLocaleString('id-ID', {
          day: '2-digit',
          month: 'short',
          hour: '2-digit',
          minute: '2-digit'
        });
      } catch {
        return dateString;
      }
    }
  }));
});
</script>
@endpush
