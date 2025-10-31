@extends('layouts.owner')
@section('title', 'Owner • Dashboard')
@section('header', 'Owner • Dashboard')

@section('content')
    @php $nf = fn($n)=>number_format((float)$n,0,',','.'); @endphp
        {{-- ===== Kartu Statistik KPI (Versi Berwarna dengan Ikon) ===== --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-6">

            {{-- 1. Omzet Hari Ini --}}
            @php
                // Logika untuk menentukan style & teks badge pertumbuhan
                $growthText = '— vs kemarin';
                $growthClass = 'bg-slate-100 text-slate-600'; // Default
                if (is_numeric($kpi['growthPct'])) {
                    $growthText = ($kpi['growthPct'] >= 0 ? '+' : '') . $kpi['growthPct'] . '% vs Kemarin';
                    $growthClass =
                        $kpi['growthPct'] >= 0
                            ? 'bg-emerald-100 text-emerald-800' // Positif
                            : 'bg-rose-100 text-rose-800'; // Negatif
                }
            @endphp
            <div
                class="relative flex items-center gap-5 rounded-2xl p-6 text-white overflow-hidden
                    bg-gradient-to-br from-emerald-600 to-emerald-500 shadow-lg shadow-emerald-500/30">
                {{-- Ikon --}}
                <div class="h-16 w-16 grid place-items-center rounded-full bg-white/20 shrink-0">
                    <i class="fa-solid fa-sack-dollar text-3xl"></i>
                </div>
                {{-- Konten Teks --}}
                <div>
                    <div class="text-sm uppercase tracking-wide text-emerald-100 font-semibold">Omzet Hari Ini</div>
                    <div class="mt-1 text-3xl font-black tracking-tight">Rp {{ $nf($kpi['todayAmt']) }}</div>
                    <div class="mt-2 text-xs font-bold px-2.5 py-1 rounded-full inline-block {{ $growthClass }}">
                        {{ $growthText }}
                    </div>
                </div>
            </div>

            {{-- 2. Jumlah Transaksi --}}
            <div
                class="relative flex items-center gap-5 rounded-2xl p-6 text-white overflow-hidden
                    bg-gradient-to-br from-sky-600 to-sky-500 shadow-lg shadow-sky-500/30">
                {{-- Ikon --}}
                <div class="h-16 w-16 grid place-items-center rounded-full bg-white/20 shrink-0">
                    <i class="fa-solid fa-receipt text-3xl"></i>
                </div>
                {{-- Konten Teks --}}
                <div>
                    <div class="text-sm uppercase tracking-wide text-sky-100 font-semibold">Jumlah Transaksi</div>
                    <div class="mt-1 text-3xl font-black tracking-tight">{{ $kpi['txCount'] }}</div>
                    <div class="mt-2 text-sm text-sky-200 font-medium">Avg ticket Rp {{ $nf($kpi['avgTicket']) }}</div>
                </div>
            </div>

            {{-- 3. Order Belum Bayar --}}
            <div
                class="relative flex items-center gap-5 rounded-2xl p-6 text-white overflow-hidden
                    bg-gradient-to-br from-amber-600 to-amber-500 shadow-lg shadow-amber-500/30">
                {{-- Ikon --}}
                <div class="h-16 w-16 grid place-items-center rounded-full bg-white/20 shrink-0">
                    <i class="fa-solid fa-hourglass-half text-3xl"></i>
                </div>
                {{-- Konten Teks --}}
                <div>
                    <div class="text-sm uppercase tracking-wide text-amber-100 font-semibold">Order Belum Bayar</div>
                    <div class="mt-1 text-3xl font-black tracking-tight">{{ $kpi['unpaidOrders'] }}</div>
                    <div class="mt-2 text-sm text-amber-200 font-medium">Butuh penagihan segera</div>
                </div>
            </div>

            {{-- 4. Omzet Kemarin --}}
            <div
                class="relative flex items-center gap-5 rounded-2xl p-6 text-white overflow-hidden
                    bg-gradient-to-br from-slate-700 to-slate-600 shadow-lg shadow-slate-600/30">
                {{-- Ikon --}}
                <div class="h-16 w-16 grid place-items-center rounded-full bg-white/20 shrink-0">
                    <i class="fa-solid fa-calendar-day text-3xl"></i>
                </div>
                {{-- Konten Teks --}}
                <div>
                    <div class="text-sm uppercase tracking-wide text-slate-300 font-semibold">Omzet Kemarin</div>
                    <div class="mt-1 text-3xl font-black tracking-tight">Rp {{ $nf($kpi['ydayAmt']) }}</div>
                    <div class="mt-2 text-sm text-slate-400 font-medium">Sebagai data pembanding</div>
                </div>
            </div>
        </div>

    <div class="mt-6 grid grid-cols-1 xl:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="flex items-center justify-between">
                <div class="font-semibold">Omzet 14 Hari</div>
            </div>
            <div id="chart-sales-line" class="mt-3"></div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="font-semibold">Metode Pembayaran (Hari Ini)</div>
            <div id="chart-payment-pie" class="mt-3"></div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 xl:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="font-semibold">Top Menu (7 hari)</div>
            <div id="chart-top-menu-bar" class="mt-3"></div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="font-semibold">Pendapatan per Kategori (7 hari)</div>
            <div id="chart-category-stacked" class="mt-3"></div>
        </div>
    </div>

    @push('scripts')
        <script>
            (async function() {
                const f = async (u) => {
                    const r = await fetch(u, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                };

                const money = v => 'Rp ' + (Math.round(v || 0)).toLocaleString('id-ID');

                // SALES LINE
                try {
                    const sl = await f(@json(route('owner.dashboard.salesLine')));
                    new ApexCharts(document.querySelector('#chart-sales-line'), {
                        chart: {
                            type: 'line',
                            height: 280,
                            toolbar: {
                                show: false
                            }
                        },
                        series: [{
                            name: 'Omzet',
                            data: Array.isArray(sl.series) ? sl.series : []
                        }],
                        xaxis: {
                            categories: Array.isArray(sl.labels) ? sl.labels : []
                        },
                        stroke: {
                            width: 3,
                            curve: 'smooth'
                        },
                        dataLabels: {
                            enabled: false
                        },
                        yaxis: {
                            labels: {
                                formatter: money
                            }
                        }
                    }).render();
                } catch (e) {
                    document.querySelector('#chart-sales-line').innerHTML =
                        '<div class="py-8 text-center text-rose-600 text-sm">Gagal memuat grafik.</div>';
                }

                // PAYMENT PIE
                try {
                    const pp = await f(@json(route('owner.dashboard.paymentPie')));
                    new ApexCharts(document.querySelector('#chart-payment-pie'), {
                        chart: {
                            type: 'donut',
                            height: 280
                        },
                        labels: Array.isArray(pp.labels) ? pp.labels : [],
                        series: Array.isArray(pp.series) ? pp.series : [],
                        legend: {
                            position: 'bottom'
                        }
                    }).render();
                } catch (e) {
                    document.querySelector('#chart-payment-pie').innerHTML =
                        '<div class="py-8 text-center text-rose-600 text-sm">Gagal memuat grafik.</div>';
                }

                // TOP MENU BAR
                try {
                    const tm = await f(@json(route('owner.dashboard.topMenuBar')));
                    const labels = Array.isArray(tm.labels) ? tm.labels : [];
                    const qty = Array.isArray(tm.qty) ? tm.qty : [];
                    if (!labels.length) {
                        document.querySelector('#chart-top-menu-bar').innerHTML =
                            '<div class="py-8 text-center text-slate-500 text-sm">Belum ada data 7 hari terakhir.</div>';
                    } else {
                        new ApexCharts(document.querySelector('#chart-top-menu-bar'), {
                            chart: {
                                type: 'bar',
                                height: 280,
                                toolbar: {
                                    show: false
                                }
                            },
                            series: [{
                                name: 'Qty',
                                data: qty
                            }],
                            xaxis: {
                                categories: labels
                            },
                            plotOptions: {
                                bar: {
                                    borderRadius: 6,
                                    horizontal: true
                                }
                            },
                            dataLabels: {
                                enabled: false
                            }
                        }).render();
                    }
                } catch (e) {
                    document.querySelector('#chart-top-menu-bar').innerHTML =
                        '<div class="py-8 text-center text-rose-600 text-sm">Gagal memuat grafik.</div>';
                }

                // CATEGORY STACKED
                try {
                    const cs = await f(@json(route('owner.dashboard.categoryStacked')));
                    new ApexCharts(document.querySelector('#chart-category-stacked'), {
                        chart: {
                            type: 'bar',
                            stacked: true,
                            height: 280,
                            toolbar: {
                                show: false
                            }
                        },
                        series: Array.isArray(cs.series) ? cs.series : [],
                        xaxis: {
                            categories: Array.isArray(cs.labels) ? cs.labels : []
                        },
                        plotOptions: {
                            bar: {
                                borderRadius: 4
                            }
                        },
                        dataLabels: {
                            enabled: false
                        },
                        legend: {
                            position: 'bottom'
                        }
                    }).render();
                } catch (e) {
                    document.querySelector('#chart-category-stacked').innerHTML =
                        '<div class="py-8 text-center text-rose-600 text-sm">Gagal memuat grafik.</div>';
                }

            })();
        </script>
    @endpush
@endsection
