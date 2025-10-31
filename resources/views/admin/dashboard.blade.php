@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('header', 'Dashboard Admin')

@php
    use Illuminate\Support\Facades\Route as R;

    $firstRoute = function (array $names, string $fallback) {
        foreach ($names as $n) {
            if (R::has($n)) {
                return route($n);
            }
        }
        return url($fallback);
    };

    $routes = [
        'salesLine' => $firstRoute(['admin.dashboard.salesLine', 'admin.salesLine'], '/admin/dashboard/sales-line'),
        'paymentPie' => $firstRoute(['admin.dashboard.paymentPie', 'admin.paymentPie'], '/admin/dashboard/payment-pie'),
        'topMenuBar' => $firstRoute(
            ['admin.dashboard.topMenuBar', 'admin.topMenuBar'],
            '/admin/dashboard/top-menu-bar',
        ),
        'categoryStacked' => $firstRoute(
            ['admin.dashboard.categoryStacked', 'admin.categoryStacked'],
            '/admin/dashboard/category-stacked',
        ),
        'kdsSla' => $firstRoute(['admin.dashboard.kdsSla', 'admin.kdsSla'], '/admin/dashboard/kds-sla'),
        'lastTransactions' => $firstRoute(
            ['admin.dashboard.lastTransactions', 'admin.lastTransactions'],
            '/admin/dashboard/last-transactions',
        ),
        'newCustomers' => $firstRoute(['admin.dashboard.newCustomers', 'admin.newCustomers'], '/admin/new-customers'),
    ];
@endphp

@section('content')
    <div class="space-y-6 mb-8">
        <div>
            <div class="p-6 bg-orange-100 rounded-2xl border border-orange-200 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-slate-600 text-sm font-medium">Penjualan (Hari Ini)</h3>
                    <i class="fa-solid fa-dollar-sign text-[var(--brand-orange,#E06234)] text-xl"></i>
                </div>
                {{-- Dengan lebar penuh, angka besar tidak akan meluber --}}
                <p id="kpi-sales-today" class="text-3xl font-bold text-[var(--brand-dark,#1D2225)] mt-2 truncate">Rp 0</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {{-- Transaksi Hari Ini --}}
            <div class="p-6 bg-blue-50 rounded-2xl border border-blue-200 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-slate-600 text-sm font-medium">Transaksi (Hari Ini)</h3>
                    <i class="fa-solid fa-receipt text-blue-500 text-xl"></i>
                </div>
                <p id="kpi-tx-today" class="text-3xl font-bold text-[var(--brand-dark,#1D2225)] mt-2">—</p>
            </div>

            {{-- Pelanggan Baru --}}
            <div class="p-6 bg-purple-50 rounded-2xl border border-purple-200 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-slate-600 text-sm font-medium">Pelanggan Baru</h3>
                    <i class="fa-solid fa-users text-purple-500 text-xl"></i>
                </div>
                <p id="kpi-new-cust" class="text-3xl font-bold text-[var(--brand-dark,#1D2225)] mt-2">
                    {{ number_format($kpiNewCustomers ?? 0, 0, ',', '.') }}
                </p>
            </div>

            {{-- SLA Dapur --}}
            <div class="p-6 bg-emerald-50 rounded-2xl border border-emerald-200 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-slate-600 text-sm font-medium">Kinerja Dapur (SLA)</h3>
                    <i class="fa-solid fa-kitchen-set text-emerald-600 text-xl"></i>
                </div>
                <div id="kpi-kds" class="mt-2 text-[var(--brand-dark,#1D2225)]">
                    @php
                        $on = (int) ($kpiKds['ontime'] ?? 0);
                        $lt = (int) ($kpiKds['late'] ?? 0);
                        $tot = $on + $lt;
                    @endphp
                    @if ($tot > 0)
                        <span class="font-semibold text-emerald-600">{{ round(($on * 100) / $tot) }}% on-time</span>
                        <span class="text-slate-500 text-sm">dari {{ $tot }} tiket</span>
                    @else
                        <span class="text-slate-500">Belum ada tiket.</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ================= Charts & Transaksi ================= --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
        {{-- Sales Line --}}
        <div class="lg:col-span-2 p-6 bg-white rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="font-semibold text-[var(--brand-dark,#1D2225)] mb-3">Penjualan (30 Hari Terakhir)</h3>
            <div class="h-72"><canvas id="chartSalesLine"></canvas></div>
        </div>

        {{-- Transaksi Terbaru (5 item) --}}
        <div class="p-6 bg-white rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="font-semibold text-[var(--brand-dark,#1D2225)] mb-4">Transaksi Terbaru</h3>
            <div id="recentTx" class="space-y-2">
                {{-- skeleton 5 baris --}}
                @for ($i = 0; $i < 5; $i++)
                    <div class="p-3 rounded-lg bg-slate-50 animate-pulse">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="h-10 w-10 rounded-full bg-slate-200 flex-shrink-0"></div>
                                <div class="min-w-0 flex-1">
                                    <div class="h-4 w-full bg-slate-200 rounded"></div>
                                    <div class="h-3 w-2/3 bg-slate-200 rounded mt-1.5"></div>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="h-4 w-20 bg-slate-200 rounded ml-auto"></div>
                                <div class="h-3 w-16 bg-slate-200 rounded mt-1.5 ml-auto"></div>
                            </div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- ================= Detail Charts ================= --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-8">
        {{-- Top Menu (Qty) --}}
        <div class="p-6 bg-white rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="font-semibold text-[var(--brand-dark,#1D2225)] mb-3">Menu Terlaris (Qty)</h3>
            <div class="h-80"><canvas id="chartTopMenuBar"></canvas></div>
        </div>

        {{-- Payment Pie --}}
        <div class="p-6 bg-white rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="font-semibold text-[var(--brand-dark,#1D2225)] mb-3">Metode Pembayaran</h3>
            <div class="h-80"><canvas id="chartPaymentPie"></canvas></div>
        </div>

        {{-- Category Stacked --}}
        <div class="p-6 bg-white rounded-2xl border border-slate-200 shadow-sm xl:col-span-1">
            <h3 class="font-semibold text-[var(--brand-dark,#1D2225)] mb-3">Pendapatan per Kategori</h3>
            <div class="h-80"><canvas id="chartCategoryStacked"></canvas></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/axios@1.6.8/dist/axios.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>

    <script>
        /* ====== ROUTES ====== */
        window.appRoutes = @json($routes);
        const urlOf = (key) => {
            const u = (window.appRoutes || {})[key];
            return (typeof u === 'string' && u.length) ? u : '';
        };

        /* ====== HELPERS ====== */
        const rp = (n) => new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(+n || 0);

        const toDate = (val) => {
            if (!val) return new Date();
            const s = typeof val === 'string' ? val.replace(' ', 'T') : val;
            const d = new Date(s);
            return isNaN(d.getTime()) ? new Date() : d;
        };

        const timeAgo = (iso) => {
            const d = toDate(iso);
            const sec = Math.floor((Date.now() - d.getTime()) / 1000);
            const map = [
                [31536000, 'tahun'],
                [2592000, 'bulan'],
                [86400, 'hari'],
                [3600, 'jam'],
                [60, 'menit']
            ];
            for (const [u, nm] of map) {
                const v = Math.floor(sec / u);
                if (v >= 1) return `${v} ${nm} lalu`;
            }
            return 'Baru saja';
        };

        const onReady = (fn) => (document.readyState === 'loading') ? document.addEventListener('DOMContentLoaded', fn) :
            fn();

        /* ====== CHART DEFAULTS ====== */
        Chart.defaults.font.family = 'Poppins, ui-sans-serif, system-ui';
        Chart.defaults.plugins.legend.labels.boxWidth = 12;
        Chart.defaults.plugins.legend.labels.padding = 12;
        const C = {
            yellow: '#ECC000',
            orange: '#E06234',
            dark: '#1D2225',
            blue: '#3b82f6',
            green: '#22c55e',
            red: '#ef4444'
        };
        const gridColor = 'rgba(15,23,42,0.08)';

        onReady(() => {
            axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

            /* ====== INIT CHARTS (kosong) ====== */
            const salesLine = new Chart(document.getElementById('chartSalesLine'), {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Penjualan',
                        data: [],
                        borderColor: C.orange,
                        backgroundColor: 'rgba(224,98,52,.12)',
                        tension: .35,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            grid: {
                                color: gridColor
                            },
                            ticks: {
                                callback: v => rp(v)
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

            const paymentPie = new Chart(document.getElementById('chartPaymentPie'), {
                type: 'doughnut',
                data: {
                    labels: [],
                    datasets: [{
                        data: [],
                        backgroundColor: [C.yellow, C.orange, C.blue, C.green, C.red],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '60%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
                        }
                    }
                }
            });

            const topMenuBar = new Chart(document.getElementById('chartTopMenuBar'), {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        data: [],
                        backgroundColor: C.yellow
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                color: gridColor
                            },
                            ticks: {
                                precision: 0
                            }
                        },
                        y: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

            const categoryStacked = new Chart(document.getElementById('chartCategoryStacked'), {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: []
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            stacked: true,
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            stacked: true,
                            grid: {
                                color: gridColor
                            },
                            ticks: {
                                callback: v => rp(v)
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            /* ====== FETCH & RENDER ====== */

            // Sales line
            (() => {
                const u = urlOf('salesLine');
                if (!u) return;
                axios.get(u, {
                    headers: {
                        Accept: 'application/json'
                    }
                }).then(r => {
                    const labels = (r.data.labels || []).map(s => toDate(s).toLocaleDateString(
                        'id-ID', {
                            day: '2-digit',
                            month: 'short'
                        }));
                    const data = (r.data.data || []);
                    salesLine.data.labels = labels;
                    salesLine.data.datasets[0].data = data;
                    salesLine.update();
                    document.getElementById('kpi-sales-today').textContent = rp(data.length ? data[data
                        .length - 1] : 0);
                    document.getElementById('kpi-tx-today').textContent = data.length && data[data
                        .length - 1] > 0 ? '≥ 1' : '0';
                }).catch(() => {
                    /* silent */
                });
            })();

            (() => {
                const el = document.getElementById('kpi-new-cust');
                if (!el) return;

                const candidates = Array.from(new Set([
                    urlOf('newCustomers'),
                    '/admin/dashboard/new-customers',
                    '/admin/new-customers'
                ])).filter(Boolean);

                (async () => {
                    for (const u of candidates) {
                        try {
                            console.debug('[KPI newCustomers] try:', u);
                            const r = await axios.get(u, {
                                headers: {
                                    Accept: 'application/json'
                                },
                                params: {
                                    _t: Date.now()
                                }
                            });
                            if (r && r.status === 200 && r.data && (typeof r.data.today !==
                                    'undefined')) {
                                const today = Number(r.data.today) || 0;
                                el.textContent = today.toLocaleString('id-ID');
                                return;
                            }
                        } catch (e) {
                            // lanjut coba URL berikutnya
                        }
                    }
                    // fallback terakhir: jangan biarin "—"
                    if (!/^\d/.test(el.textContent)) el.textContent = '0';
                })();
            })();

            // Payment pie
            (() => {
                const u = urlOf('paymentPie');
                if (!u) return;
                axios.get(u, {
                    headers: {
                        Accept: 'application/json'
                    }
                }).then(r => {
                    paymentPie.data.labels = r.data.labels || [];
                    paymentPie.data.datasets[0].data = (r.data.data || []).map(v => +v || 0);
                    paymentPie.update();
                }).catch(() => {});
            })();

            // Top menu
            (() => {
                const u = urlOf('topMenuBar');
                if (!u) return;
                axios.get(u, {
                    headers: {
                        Accept: 'application/json'
                    }
                }).then(r => {
                    topMenuBar.data.labels = r.data.labels || [];
                    topMenuBar.data.datasets[0].data = (r.data.data || []).map(v => +v || 0);
                    topMenuBar.update();
                }).catch(() => {});
            })();

            // Category stacked
            (() => {
                const u = urlOf('categoryStacked');
                if (!u) return;
                axios.get(u, {
                    headers: {
                        Accept: 'application/json'
                    }
                }).then(r => {
                    const labels = (r.data.labels || []).map(s => toDate(s).toLocaleDateString(
                        'id-ID', {
                            weekday: 'short'
                        }));
                    const ds = (r.data.datasets || []).map((d, i) => ({
                        label: d.label || ['Makanan', 'Minuman', 'Dessert'][i % 3],
                        data: (d.data || []).map(v => +v || 0),
                        backgroundColor: [C.orange, C.yellow, C.dark][i % 3]
                    }));
                    categoryStacked.data.labels = labels;
                    categoryStacked.data.datasets = ds;
                    categoryStacked.update();
                }).catch(() => {});
            })();

            (() => {
                const el = document.getElementById('kpi-kds');
                const u1 = urlOf('kdsSla');
                const candidates = Array.from(new Set([u1, '/admin/dashboard/kds-sla', '/admin/kds-sla']))
                    .filter(Boolean);

                (async () => {
                    for (const u of candidates) {
                        try {
                            console.debug('[KDS SLA] try:', u);
                            const r = await axios.get(u, {
                                headers: {
                                    Accept: 'application/json'
                                },
                                params: {
                                    hours: 24,
                                    _t: Date.now()
                                }
                            });
                            if (r && r.status === 200 && r.data) {
                                const on = +r.data.ontime || 0,
                                    late = +r.data.late || 0,
                                    total = on + late;
                                el.innerHTML = total ?
                                    `<span class="font-semibold text-emerald-600">${Math.round(on*100/total)}% on-time</span> <span class="text-slate-500 text-sm">dari ${total} tiket</span>` :
                                    `<span class="text-slate-500">Belum ada tiket.</span>`;
                                return;
                            }
                        } catch (_) {}
                    }
                })();
            })();

            // Last transactions (5)
            (function() {
                const wrap = document.getElementById('recentTx');
                if (!wrap) return;

                const u = (window.appRoutes && window.appRoutes.lastTransactions) ||
                    '/admin/dashboard/last-transactions';

                const rp = (n) => new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0
                }).format(+n || 0);

                const timeAgo = (iso) => {
                    const d = new Date(iso);
                    const s = Math.floor((Date.now() - d.getTime()) / 1000);
                    const tab = [
                        [31536000, 'tahun'],
                        [2592000, 'bulan'],
                        [86400, 'hari'],
                        [3600, 'jam'],
                        [60, 'menit']
                    ];
                    for (const [u, n] of tab) {
                        const v = Math.floor(s / u);
                        if (v >= 1) return `${v} ${n} lalu`;
                    }
                    return 'Baru saja';
                };

                const showEmpty = (msg = 'Belum ada transaksi.') => {
                    wrap.innerHTML = `<p class="text-center text-slate-500 py-8 text-sm">${msg}</p>`;
                };

                let finished = false;
                setTimeout(() => {
                    if (!finished) showEmpty('Gagal memuat transaksi.');
                }, 2000);

                const render = (items = []) => {
                    finished = true;
                    if (!items.length) return showEmpty();
                    wrap.innerHTML = '';
                    items.slice(0, 5).forEach(tx => {
                        const who = (tx.customer && tx.customer.trim() !== '' ? tx.customer :
                            'Pelanggan');
                        const method = tx.method || '-';
                        const meta = [who, method].filter(Boolean).join(' • ');

                        wrap.insertAdjacentHTML('beforeend', `
                        <div class="p-3 rounded-lg bg-orange-50 hover:bg-orange-100 transition-colors duration-200">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div class="h-10 w-10 rounded-full bg-orange-100 text-orange-600 grid place-items-center flex-shrink-0">
                                        <i class="fa-solid fa-cash-register text-sm"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-medium text-slate-800 truncate text-sm">${tx.ref || '—'}</div>
                                        <div class="text-xs text-slate-500 truncate">${meta}</div>
                                    </div>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <div class="font-semibold text-emerald-600 text-sm">${rp(tx.total||0)}</div>
                                    <div class="text-xs text-slate-500">${timeAgo(tx.time || new Date())}</div>
                                </div>
                            </div>
                        </div>
                        `);
                    });
                };

                const headers = {
                    'Accept': 'application/json'
                };

                if (window.axios) {
                    window.axios.get(u, {
                            headers,
                            params: {
                                _ts: Date.now()
                            }
                        })
                        .then(r => render(r.data && r.data.items || []))
                        .catch(() => fetch(u, {
                                headers,
                                cache: 'no-store'
                            })
                            .then(res => res.ok ? res.json() : Promise.reject())
                            .then(j => render(j.items || []))
                            .catch(() => showEmpty('Gagal memuat transaksi.')));
                } else {
                    fetch(u, {
                            headers,
                            cache: 'no-store'
                        })
                        .then(res => res.ok ? res.json() : Promise.reject())
                        .then(j => render(j.items || []))
                        .catch(() => showEmpty('Gagal memuat transaksi.'));
                }
            })();
        });
    </script>
@endsection
