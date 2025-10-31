@extends('layouts.waiter')

@section('title', 'Laporan Waiter')
@section('header', 'Laporan • Ringkasan')

@php
    $df = $from->toDateString();
    $dt = $to->toDateString();
    $prettyRange = $from->isSameDay($to)
        ? $from->timezone('Asia/Jakarta')->format('d M Y')
        : $from->timezone('Asia/Jakarta')->format('d M Y') . ' — ' . $to->timezone('Asia/Jakarta')->format('d M Y');
@endphp

@section('content')
    <div class="max-w-[1600px] mx-auto px-3 sm:px-4 lg:px-6 py-4 space-y-4">

        {{-- ===== FILTER BAR ===== --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <h2 class="text-base font-bold text-slate-900">Filter Laporan</h2>
                <p class="text-xs text-slate-600 mt-0.5">Pilih rentang tanggal untuk melihat laporan penjualan</p>
            </div>

            <form method="GET" action="{{ route('waiter.reports.index') }}" class="p-4 space-y-3">
                {{-- Date Range --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="relative">
                        <label class="block text-xs font-bold text-slate-600 mb-1.5 uppercase tracking-wide">Dari Tanggal</label>
                        <i class="fa-solid fa-calendar-day absolute left-3 top-[34px] text-slate-400 text-sm"></i>
                        <input type="date" name="date_from" value="{{ $df }}"
                            class="w-full h-9 pl-10 pr-3 text-sm rounded-lg border border-slate-200 bg-white focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 transition">
                    </div>
                    <div class="relative">
                        <label class="block text-xs font-bold text-slate-600 mb-1.5 uppercase tracking-wide">Sampai Tanggal</label>
                        <i class="fa-solid fa-calendar-week absolute left-3 top-[34px] text-slate-400 text-sm"></i>
                        <input type="date" name="date_to" value="{{ $dt }}"
                            class="w-full h-9 pl-10 pr-3 text-sm rounded-lg border border-slate-200 bg-white focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 transition">
                    </div>
                </div>

                {{-- Quick Filters & Actions --}}
                <div class="flex flex-col sm:flex-row items-stretch gap-2">
                    {{-- Quick Links --}}
                    @php $q = fn($a,$b)=>'?date_from='.$a.'&date_to='.$b; @endphp
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-semibold text-slate-600 hidden sm:block">Quick:</span>
                        <a href="{{ route('waiter.reports.index') . $q(now()->toDateString(), now()->toDateString()) }}"
                            class="h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 inline-flex items-center justify-center transition-colors">
                            Hari ini
                        </a>
                        <a href="{{ route('waiter.reports.index') . $q(now()->subDays(6)->toDateString(), now()->toDateString()) }}"
                            class="h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 inline-flex items-center justify-center transition-colors">
                            7 hari
                        </a>
                        <a href="{{ route('waiter.reports.index') . $q(now()->startOfMonth()->toDateString(), now()->toDateString()) }}"
                            class="h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 inline-flex items-center justify-center transition-colors">
                            Bulan ini
                        </a>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex items-center gap-2 sm:ml-auto">
                        <button type="submit"
                            class="h-9 px-4 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 inline-flex items-center justify-center gap-1.5 transition-colors shadow-sm">
                            <i class="fa-solid fa-filter"></i>
                            <span>Terapkan</span>
                        </button>
                        <a href="{{ route('waiter.reports.print') . $q($df, $dt) }}"
                            class="h-9 w-9 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 inline-flex items-center justify-center transition-colors"
                            target="_blank" title="Print">
                            <i class="fa-solid fa-print"></i>
                        </a>
                        <a href="{{ route('waiter.reports.exportCsv') . $q($df, $dt) }}"
                            class="h-9 w-9 rounded-lg bg-amber-400 text-slate-900 hover:bg-amber-500 inline-flex items-center justify-center transition-colors"
                            title="Export CSV">
                            <i class="fa-solid fa-file-csv"></i>
                        </a>
                    </div>
                </div>

                {{-- Date Range Info --}}
                <div class="pt-3 border-t border-slate-100 flex items-center gap-2 text-xs text-slate-600">
                    <i class="fa-solid fa-info-circle text-slate-400"></i>
                    <span>Menampilkan laporan untuk: <strong class="text-slate-900">{{ $prettyRange }} (WIB)</strong></span>
                </div>
            </form>
        </div>

        {{-- ===== KPI CARDS ===== --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 gap-4">
            <div class="bg-gradient-to-br from-emerald-500 to-emerald-600 text-white rounded-xl shadow-sm overflow-hidden">
                <div class="p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                            <i class="fa-solid fa-wallet text-sm"></i>
                        </div>
                        <span class="text-xs font-semibold text-emerald-50 uppercase tracking-wide">Omzet Bruto</span>
                    </div>
                    <div class="text-2xl font-bold" x-data x-init="$el.textContent = ff.formatRupiah({{ (float) $gross }})"></div>
                </div>
                <div class="h-1 bg-gradient-to-r from-emerald-400 to-emerald-300"></div>
            </div>

            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-xl shadow-sm overflow-hidden">
                <div class="p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                            <i class="fa-solid fa-receipt text-sm"></i>
                        </div>
                        <span class="text-xs font-semibold text-blue-50 uppercase tracking-wide">Total Order</span>
                    </div>
                    <div class="text-2xl font-bold">{{ $orders }}</div>
                </div>
                <div class="h-1 bg-gradient-to-r from-blue-400 to-blue-300"></div>
            </div>

            <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white rounded-xl shadow-sm overflow-hidden">
                <div class="p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                            <i class="fa-solid fa-box-archive text-sm"></i>
                        </div>
                        <span class="text-xs font-semibold text-indigo-50 uppercase tracking-wide">Item Terjual</span>
                    </div>
                    <div class="text-2xl font-bold">{{ $items }}</div>
                </div>
                <div class="h-1 bg-gradient-to-r from-indigo-400 to-indigo-300"></div>
            </div>

            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-xl shadow-sm overflow-hidden">
                <div class="p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                            <i class="fa-solid fa-chart-line text-sm"></i>
                        </div>
                        <span class="text-xs font-semibold text-purple-50 uppercase tracking-wide">AOV</span>
                    </div>
                    <div class="text-2xl font-bold" x-data x-init="$el.textContent = ff.formatRupiah({{ (float) $aov }})"></div>
                </div>
                <div class="h-1 bg-gradient-to-r from-purple-400 to-purple-300"></div>
            </div>

            <div class="bg-gradient-to-br from-teal-500 to-teal-600 text-white rounded-xl shadow-sm overflow-hidden">
                <div class="p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                            <i class="fa-solid fa-tags text-sm"></i>
                        </div>
                        <span class="text-xs font-semibold text-teal-50 uppercase tracking-wide">Diskon</span>
                    </div>
                    <div class="text-2xl font-bold" x-data x-init="$el.textContent = '- ' + ff.formatRupiah({{ (float) $discount }})"></div>
                </div>
                <div class="h-1 bg-gradient-to-r from-teal-400 to-teal-300"></div>
            </div>

            <div class="bg-gradient-to-br from-slate-600 to-slate-700 text-white rounded-xl shadow-sm overflow-hidden">
                <div class="p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                            <i class="fa-solid fa-hand-holding-dollar text-sm"></i>
                        </div>
                        <span class="text-xs font-semibold text-slate-200 uppercase tracking-wide">Gratuity</span>
                    </div>
                    <div class="text-2xl font-bold" x-data x-init="$el.textContent = ff.formatRupiah({{ (float) $gratuity }})"></div>
                </div>
                <div class="h-1 bg-gradient-to-r from-slate-500 to-slate-400"></div>
            </div>
        </div>

        {{-- ===== CHARTS SECTION ===== --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 lg:col-span-2">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center">
                        <i class="fa-solid fa-chart-line text-emerald-600 text-sm"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Omzet per Hari</h3>
                </div>
                <div id="chart-sales-line" class="h-64"></div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center">
                        <i class="fa-solid fa-credit-card text-blue-600 text-sm"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Metode Pembayaran</h3>
                </div>
                <div id="chart-methods" class="h-64"></div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 flex items-center justify-center">
                        <i class="fa-solid fa-trophy text-amber-600 text-sm"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Top Menu (Qty)</h3>
                </div>
                <div id="chart-top-menus" class="h-80"></div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-purple-50 flex items-center justify-center">
                        <i class="fa-solid fa-chair text-purple-600 text-sm"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Performa Meja</h3>
                </div>
                <div id="chart-tables" class="h-80"></div>
            </div>
        </div>

        @if ($from->isSameDay($to))
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center">
                        <i class="fa-solid fa-clock text-indigo-600 text-sm"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Omzet per Jam
                        <span class="text-slate-500 font-normal">({{ $from->timezone('Asia/Jakarta')->format('d M Y') }})</span>
                    </h3>
                </div>
                <div id="chart-hourly" class="h-64"></div>
            </div>
        @endif

    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        window.ff = window.ff || {};
        ff.formatRupiah = ff.formatRupiah || function(n) {
            try {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0
                }).format(+n || 0);
            } catch (e) {
                return 'Rp ' + (+n || 0).toLocaleString('id-ID');
            }
        };
        (function() {
            const qs = new URLSearchParams({
                date_from: @json($df),
                date_to: @json($dt),
            });
            const els = {
                sales: document.querySelector('#chart-sales-line'),
                hourly: document.querySelector('#chart-hourly'),
                methods: document.querySelector('#chart-methods'),
                tops: document.querySelector('#chart-top-menus'),
                tables: document.querySelector('#chart-tables'),
            };
            const palette = ['#0f172a', '#f59e0b', '#0891b2', '#10b981', '#8b5cf6', '#ef4444', '#6366f1', '#14b8a6'];

            function make(id, opts) {
                if (!id) return null;
                const chart = new ApexCharts(id, Object.assign({
                    chart: {
                        type: 'line',
                        height: id.clientHeight || 320,
                        toolbar: {
                            show: false
                        },
                        fontFamily: 'Inter, ui-sans-serif'
                    },
                    colors: palette,
                    grid: {
                        borderColor: '#e5e7eb',
                        strokeDashArray: 4
                    },
                    dataLabels: {
                        enabled: false
                    },
                    stroke: {
                        width: 3,
                        curve: 'smooth'
                    },
                    tooltip: {
                        theme: 'light',
                        y: {
                            formatter: (v) => ff.formatRupiah(v)
                        }
                    }
                }, opts));
                chart.render();
                return chart;
            }
            fetch(`{{ route('waiter.reports.salesLine') }}?${qs.toString()}`, {
                headers: {
                    'Accept': 'application/json'
                }
            }).then(r => r.json()).then(j => {
                make(els.sales, {
                    series: [{
                        name: 'Omzet',
                        data: (j.series || [])
                    }],
                    xaxis: {
                        categories: (j.labels || []),
                        labels: {
                            rotate: 0
                        }
                    },
                    yaxis: {
                        labels: {
                            formatter: (v) => (v >= 1000 ? (v / 1000) + 'k' : v)
                        }
                    }
                });
            }).catch(() => {});
            fetch(`{{ route('waiter.reports.paymentMethods') }}?${qs.toString()}`, {
                headers: {
                    'Accept': 'application/json'
                }
            }).then(r => r.json()).then(j => {
                new ApexCharts(els.methods, {
                    chart: {
                        type: 'donut',
                        height: els.methods.clientHeight || 260,
                        toolbar: {
                            show: false
                        },
                        fontFamily: 'Inter, ui-sans-serif'
                    },
                    labels: j.labels || [],
                    series: (j.series || []).map(Number),
                    colors: palette,
                    dataLabels: {
                        enabled: false
                    },
                    legend: {
                        position: 'bottom',
                        fontSize: '12px'
                    },
                    tooltip: {
                        y: {
                            formatter: (v) => ff.formatRupiah(v)
                        }
                    },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '70%'
                            }
                        }
                    }
                }).render();
            }).catch(() => {});
            fetch(`{{ route('waiter.reports.topMenus') }}?${qs.toString()}`, {
                headers: {
                    'Accept': 'application/json'
                }
            }).then(r => r.json()).then(j => {
                new ApexCharts(els.tops, {
                    chart: {
                        type: 'bar',
                        height: els.tops.clientHeight || 320,
                        toolbar: {
                            show: false
                        },
                        fontFamily: 'Inter, ui-sans-serif'
                    },
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            borderRadius: 6,
                            dataLabels: {
                                position: 'top'
                            }
                        }
                    },
                    series: [{
                        name: 'Qty',
                        data: (j.qty || [])
                    }],
                    xaxis: {
                        categories: j.labels || []
                    },
                    colors: ['#f59e0b'],
                    dataLabels: {
                        enabled: true,
                        offsetX: 30,
                        style: {
                            fontSize: '11px',
                            fontWeight: 'bold'
                        }
                    },
                    grid: {
                        borderColor: '#e5e7eb',
                        strokeDashArray: 4
                    }
                }).render();
            }).catch(() => {});
            fetch(`{{ route('waiter.reports.tables') }}?${qs.toString()}`, {
                headers: {
                    'Accept': 'application/json'
                }
            }).then(r => r.json()).then(j => {
                new ApexCharts(els.tables, {
                    chart: {
                        type: 'bar',
                        height: els.tables.clientHeight || 320,
                        toolbar: {
                            show: false
                        },
                        fontFamily: 'Inter, ui-sans-serif'
                    },
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            borderRadius: 6,
                            dataLabels: {
                                position: 'top'
                            }
                        }
                    },
                    series: [{
                        name: 'Orders',
                        data: (j.orders || [])
                    }],
                    xaxis: {
                        categories: j.labels || []
                    },
                    colors: ['#8b5cf6'],
                    dataLabels: {
                        enabled: true,
                        offsetX: 30,
                        style: {
                            fontSize: '11px',
                            fontWeight: 'bold'
                        }
                    },
                    grid: {
                        borderColor: '#e5e7eb',
                        strokeDashArray: 4
                    },
                    tooltip: {
                        y: {
                            formatter: (v) => v + ' orders'
                        }
                    }
                }).render();
            }).catch(() => {});
            @if ($from->isSameDay($to))
                fetch(`{{ route('waiter.reports.hourly') }}?${qs.toString()}`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                }).then(r => r.json()).then(j => {
                    if (!els.hourly) return;
                    make(els.hourly, {
                        series: [{
                            name: 'Omzet',
                            data: (j.series || [])
                        }],
                        xaxis: {
                            categories: (j.labels || []).map(h => h + ':00')
                        },
                        yaxis: {
                            labels: {
                                formatter: (v) => (v >= 1000 ? (v / 1000) + 'k' : v)
                            }
                        }
                    });
                }).catch(() => {});
            @endif
        })();
    </script>
@endpush
