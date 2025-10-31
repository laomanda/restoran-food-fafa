@extends('layouts.waiter')

@section('title','Waiter Dashboard')
@section('header','Waiter • Dashboard')

@section('content')

{{-- Omzet Hari Ini (Full Width) --}}
<div class="mb-6">
  <div class="bg-emerald-50 rounded-2xl border border-emerald-200 shadow-sm p-6">
    <div class="flex items-center justify-between mb-2">
      <div class="text-sm font-medium text-slate-600">Omzet Hari Ini</div>
      <div class="h-10 w-10 rounded-xl grid place-items-center bg-emerald-100 text-emerald-600">
        <i class="fa-solid fa-sack-dollar"></i>
      </div>
    </div>
    <div class="text-4xl font-bold text-emerald-700 break-words">
      Rp {{ number_format((float)$omzetToday, 0, ',', '.') }}
    </div>
  </div>
</div>

{{-- KPI Cards (3 cols) --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
  {{-- Orders Today --}}
  <div class="bg-blue-50 rounded-2xl border border-blue-200 shadow-sm p-5">
    <div class="flex items-center justify-between">
      <div class="text-sm font-medium text-slate-600">Pesanan Hari Ini</div>
      <div class="h-9 w-9 rounded-xl grid place-items-center bg-blue-100 text-blue-600 flex-shrink-0">
        <i class="fa-solid fa-receipt"></i>
      </div>
    </div>
    <div class="mt-3 text-3xl font-bold text-blue-700">{{ number_format($ordersToday ?? 0) }}</div>
  </div>

  {{-- Open Orders --}}
  <div class="bg-orange-50 rounded-2xl border border-orange-200 shadow-sm p-5">
    <div class="flex items-center justify-between">
      <div class="text-sm font-medium text-slate-600">Pesanan Aktif</div>
      <div class="h-9 w-9 rounded-xl grid place-items-center bg-orange-100 text-orange-600 flex-shrink-0">
        <i class="fa-solid fa-fire-burner"></i>
      </div>
    </div>
    <div class="mt-3 text-3xl font-bold text-orange-700">{{ number_format($openOrders ?? 0) }}</div>
  </div>

  {{-- Avg Prep Time --}}
  <div class="bg-amber-50 rounded-2xl border border-amber-200 shadow-sm p-5">
    <div class="flex items-center justify-between">
      <div class="text-sm font-medium text-slate-600">Rata2 Masak (24j)</div>
      <div class="h-9 w-9 rounded-xl grid place-items-center bg-amber-100 text-amber-600 flex-shrink-0">
        <i class="fa-regular fa-clock"></i>
      </div>
    </div>
    <div class="mt-3 text-3xl font-bold text-amber-700">
      {{ $avgPrepMin ?? 0 }} <span class="text-base font-semibold">mnt</span>
    </div>
  </div>
</div>

{{-- Charts row 1 --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
  <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <div class="flex items-center justify-between mb-4">
      <div class="font-semibold text-slate-900">Omzet per Jam (Hari Ini)</div>
      <div class="text-xs font-medium text-slate-500">WIB</div>
    </div>
    <div class="relative" style="height:300px;">
      <canvas id="chartHourly"></canvas>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <div class="font-semibold text-slate-900 mb-4">Status Pesanan (Top 5 • Hari Ini)</div>
    <div class="relative" style="height:300px;">
      <canvas id="chartOrderStatus"></canvas>
    </div>
  </div>
</div>

{{-- Charts row 2 --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <div class="font-semibold text-slate-900 mb-4">Top 5 Menu (30 Hari)</div>
    <div class="relative" style="height:280px;">
      <canvas id="chartTopMenu"></canvas>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <div class="font-semibold text-slate-900 mb-4">SLA Dapur (24 Jam)</div>
    <div class="relative" style="height:280px;">
      <canvas id="chartSla"></canvas>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <div class="font-semibold text-slate-900 mb-4">Metode Pembayaran (Hari Ini)</div>
    <div class="relative" style="height:280px;">
      <canvas id="chartPayMix"></canvas>
    </div>
  </div>
</div>

{{-- Recent Orders --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
    <div class="font-semibold text-slate-900">Order Terbaru</div>
    <div class="text-xs font-medium text-slate-500">8 terakhir</div>
  </div>
  <div class="hidden md:grid grid-cols-12 gap-4 px-6 py-3 text-xs font-semibold text-slate-500 bg-slate-50">
    <div class="col-span-3">Order</div>
    <div class="col-span-2">Meja</div>
    <div class="col-span-2">Status</div>
    <div class="col-span-3">Waktu (WIB)</div>
    <div class="col-span-2 text-right">Total</div>
  </div>
  <div id="recentOrders"></div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>
<script>
(function() {
  'use strict';

  const formatRp = (n) => {
    try {
      return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
      }).format(Number(n) || 0);
    } catch (e) {
      return 'Rp 0';
    }
  };

  const chartDefaults = {
    responsive: true,
    maintainAspectRatio: false,
    font: {
      family: 'Poppins, ui-sans-serif, system-ui'
    }
  };

  const colors = {
    yellow: '#ECC000',
    orange: '#E06234',
    blue: '#3b82f6',
    green: '#22c55e',
    red: '#ef4444'
  };

  const gridColor = 'rgba(15,23,42,0.08)';
  let chartInstances = [];

  const destroyCharts = () => {
    chartInstances.forEach(chart => {
      if (chart && typeof chart.destroy === 'function') {
        try {
          chart.destroy();
        } catch (e) {
          console.warn('Error destroying chart:', e);
        }
      }
    });
    chartInstances = [];
  };

  const uHourly = @json(route('waiter.dashboard.salesHourly') ?? '');
  const uTopMenu = @json(route('waiter.dashboard.topMenus') ?? '');
  const uSla = @json(route('waiter.dashboard.kdsSla') ?? '');
  const uStatus = @json(route('waiter.dashboard.orderStatus') ?? '');
  const uPayMix = @json(route('waiter.dashboard.paymentMix') ?? '');
  const uRecent = @json(route('waiter.dashboard.recentOrders') ?? '');

  const initCharts = () => {
    destroyCharts();

    // Hourly line chart
    if (uHourly) {
      fetch(uHourly)
        .then(r => {
          if (!r.ok) throw new Error('Network response not ok');
          return r.json();
        })
        .then(j => {
          const ctx = document.getElementById('chartHourly');
          if (!ctx) return;

          const labels = (j.labels || []).map(h => String(h).padStart(2, '0') + ':00');
          const data = (j.series || []).map(v => Number(v) || 0);

          const chart = new Chart(ctx, {
            type: 'line',
            data: {
              labels: labels,
              datasets: [{
                label: 'Omzet',
                data: data,
                borderColor: colors.orange,
                backgroundColor: 'rgba(224, 98, 52, 0.12)',
                borderWidth: 2,
                tension: 0.35,
                fill: true,
                pointRadius: 4,
                pointBackgroundColor: colors.orange,
                pointBorderColor: '#fff',
                pointBorderWidth: 2
              }]
            },
            options: {
              ...chartDefaults,
              plugins: {
                legend: { display: false },
                tooltip: {
                  backgroundColor: 'rgba(0, 0, 0, 0.8)',
                  padding: 12,
                  titleFont: { size: 13 },
                  bodyFont: { size: 12 },
                  callbacks: {
                    label: (ctx) => formatRp(ctx.parsed.y)
                  }
                }
              },
              scales: {
                y: {
                  beginAtZero: true,
                  grid: { color: gridColor },
                  ticks: {
                    callback: (v) => formatRp(v)
                  }
                },
                x: {
                  grid: { display: false }
                }
              }
            }
          });
          chartInstances.push(chart);
        })
        .catch(e => console.warn('Error loading hourly chart:', e));
    }

    // Order status doughnut
    if (uStatus) {
      fetch(uStatus)
        .then(r => {
          if (!r.ok) throw new Error('Network response not ok');
          return r.json();
        })
        .then(j => {
          const ctx = document.getElementById('chartOrderStatus');
          if (!ctx) return;

          const labels = j.labels || [];
          const data = (j.series || []).map(v => Number(v) || 0);

          const chart = new Chart(ctx, {
            type: 'doughnut',
            data: {
              labels: labels,
              datasets: [{
                data: data,
                backgroundColor: [colors.yellow, colors.orange, colors.blue, colors.green, colors.red],
                borderWidth: 2,
                borderColor: '#fff'
              }]
            },
            options: {
              ...chartDefaults,
              cutout: '60%',
              plugins: {
                legend: {
                  position: 'bottom',
                  labels: {
                    usePointStyle: true,
                    pointStyle: 'circle',
                    padding: 15,
                    font: { size: 12 }
                  }
                },
                tooltip: {
                  backgroundColor: 'rgba(0, 0, 0, 0.8)',
                  padding: 12
                }
              }
            }
          });
          chartInstances.push(chart);
        })
        .catch(e => console.warn('Error loading order status chart:', e));
    }

    // Top menu bar
    if (uTopMenu) {
      fetch(uTopMenu)
        .then(r => {
          if (!r.ok) throw new Error('Network response not ok');
          return r.json();
        })
        .then(j => {
          const ctx = document.getElementById('chartTopMenu');
          if (!ctx) return;

          const labels = j.labels || [];
          const data = (j.qty || []).map(v => Number(v) || 0);

          const chart = new Chart(ctx, {
            type: 'bar',
            data: {
              labels: labels,
              datasets: [{
                label: 'Qty',
                data: data,
                backgroundColor: colors.yellow,
                borderRadius: 6,
                borderSkipped: false
              }]
            },
            options: {
              ...chartDefaults,
              indexAxis: 'y',
              plugins: {
                legend: { display: false },
                tooltip: {
                  backgroundColor: 'rgba(0, 0, 0, 0.8)',
                  padding: 12
                }
              },
              scales: {
                x: {
                  beginAtZero: true,
                  grid: { color: gridColor },
                  ticks: {
                    precision: 0
                  }
                },
                y: {
                  grid: { display: false }
                }
              }
            }
          });
          chartInstances.push(chart);
        })
        .catch(e => console.warn('Error loading top menu chart:', e));
    }

    // SLA pie
    if (uSla) {
      fetch(uSla)
        .then(r => {
          if (!r.ok) throw new Error('Network response not ok');
          return r.json();
        })
        .then(j => {
          const ctx = document.getElementById('chartSla');
          if (!ctx) return;

          const labels = j.labels || [];
          const data = (j.series || []).map(v => Number(v) || 0);

          const chart = new Chart(ctx, {
            type: 'pie',
            data: {
              labels: labels,
              datasets: [{
                data: data,
                backgroundColor: [colors.green, colors.red],
                borderWidth: 2,
                borderColor: '#fff'
              }]
            },
            options: {
              ...chartDefaults,
              plugins: {
                legend: {
                  position: 'bottom',
                  labels: {
                    usePointStyle: true,
                    pointStyle: 'circle',
                    padding: 15,
                    font: { size: 12 }
                  }
                },
                tooltip: {
                  backgroundColor: 'rgba(0, 0, 0, 0.8)',
                  padding: 12
                }
              }
            }
          });
          chartInstances.push(chart);
        })
        .catch(e => console.warn('Error loading SLA chart:', e));
    }

    // Payment mix doughnut
    if (uPayMix) {
      fetch(uPayMix)
        .then(r => {
          if (!r.ok) throw new Error('Network response not ok');
          return r.json();
        })
        .then(j => {
          const ctx = document.getElementById('chartPayMix');
          if (!ctx) return;

          const labels = j.labels || [];
          const data = (j.series || []).map(v => Number(v) || 0);

          const chart = new Chart(ctx, {
            type: 'doughnut',
            data: {
              labels: labels,
              datasets: [{
                data: data,
                backgroundColor: [colors.yellow, colors.orange, colors.blue, colors.green, colors.red],
                borderWidth: 2,
                borderColor: '#fff'
              }]
            },
            options: {
              ...chartDefaults,
              cutout: '60%',
              plugins: {
                legend: {
                  position: 'bottom',
                  labels: {
                    usePointStyle: true,
                    pointStyle: 'circle',
                    padding: 15,
                    font: { size: 12 }
                  }
                },
                tooltip: {
                  backgroundColor: 'rgba(0, 0, 0, 0.8)',
                  padding: 12,
                  callbacks: {
                    label: (ctx) => `${ctx.label}: ${formatRp(ctx.parsed)}`
                  }
                }
              }
            }
          });
          chartInstances.push(chart);
        })
        .catch(e => console.warn('Error loading payment mix chart:', e));
    }

    // Recent orders
    if (uRecent) {
      fetch(uRecent)
        .then(r => {
          if (!r.ok) throw new Error('Network response not ok');
          return r.json();
        })
        .then(response => {
          const wrap = document.getElementById('recentOrders');
          if (!wrap) return;

          const data = response.data || [];

          if (!data || !data.length) {
            wrap.innerHTML = '<div class="p-10 text-center text-slate-500 text-sm">Belum ada data.</div>';
            return;
          }

          wrap.innerHTML = data.map(r => {
            try {
              const wib = r.created_at
                ? new Date(r.created_at).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' })
                : '-';
              const amt = r.amount ? formatRp(r.amount) : '—';
              const chipClass = r.paid_at
                ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                : 'bg-slate-100 text-slate-600 ring-slate-200';
              const status = (r.status || '-').toUpperCase();
              const orderNo = r.order_no || ('#' + (r.id || '?'));
              const tableCode = r.table_code || '—';

              return `
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 px-6 py-4 border-t border-slate-100 hover:bg-slate-50 transition-colors duration-150">
                  <div class="md:col-span-3">
                    <div class="font-semibold text-slate-900 text-sm">${orderNo}</div>
                  </div>
                  <div class="md:col-span-2 text-slate-700 text-sm">${tableCode}</div>
                  <div class="md:col-span-2">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold ring-1 ${chipClass}">
                      ${status}
                    </span>
                  </div>
                  <div class="md:col-span-3 text-slate-700 text-sm">${wib}</div>
                  <div class="md:col-span-2 text-right font-semibold text-slate-900 text-sm">${amt}</div>
                </div>`;
            } catch (e) {
              console.warn('Error rendering order row:', e);
              return '';
            }
          }).join('');
        })
        .catch(e => console.warn('Error loading recent orders:', e));
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCharts);
  } else {
    initCharts();
  }

  // Cleanup on page unload
  window.addEventListener('beforeunload', destroyCharts);
})();
</script>
@endpush
@endsection
