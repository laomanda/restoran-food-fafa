<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') - Food Fafa</title>

    {{-- Polyfill ringan supaya x-data="globalSearch()" aman sebelum app.js siap --}}
    <script>
        window.globalSearch = window.globalSearch || (() => ({
            q: '',
            open: false,
            loading: false,
            results: {
                menus: [],
                customers: [],
                transactions: []
            },
            search() {},
            clear() {
                this.q = '';
                this.open = false;
                this.results = {
                    menus: [],
                    customers: [],
                    transactions: []
                };
            },
            goFirst() {}
        }));
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="icon" type="image/png" href="{{ asset('assets/FoodFafa.png') }}" />

    <style>
        [x-cloak] {
            display: none !important
        }
    </style>
</head>

<body class="bg-slate-100 font-sans text-slate-800 antialiased">
    <div class="flex h-screen overflow-hidden" x-data="{ isSidebarExpanded: true }">
        {{-- Sidebar (sticky) --}}
        <aside :class="isSidebarExpanded ? 'w-64' : 'w-20'"
            class="sticky top-0 h-screen flex-shrink-0 bg-white border-r border-slate-200 transition-all duration-300">
            @include('layouts.partials.admin-sidebar')
        </aside>

        {{-- Main --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Topbar --}}
            <header
                class="sticky top-0 z-40 h-16 flex items-center justify-between bg-white/85 backdrop-blur border-b border-slate-200 px-4">
                <h1 class="text-lg sm:text-xl font-semibold">@yield('header', 'Dashboard')</h1>

                <div class="flex items-center gap-4">
                    {{-- Global Search --}}
                    <div class="relative hidden md:block w-[26rem]" x-data="globalSearch()">
                        <div class="relative">
                            <input x-model="q" @input.debounce.300ms="search()"
                                @focus="open=true; if(q.trim().length>=2) search()" @keydown.escape="open=false"
                                @keydown.enter.prevent="goFirst()" type="text" autocomplete="off"
                                class="w-full pl-10 pr-10 py-2 rounded-full bg-slate-100 border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-400"
                                placeholder="Cari menu, pelanggan, transaksi...">
                            <span class="absolute inset-y-0 left-0 w-10 grid place-items-center text-slate-400">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </span>
                            <button x-show="q" @click="clear()"
                                class="absolute inset-y-0 right-0 w-10 grid place-items-center text-slate-400 hover:text-slate-600"
                                aria-label="Clear">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        {{-- Dropdown results --}}
                        <div x-show="open" x-transition @click.outside="open=false" 
                            class="absolute z-50 mt-2 w-full rounded-xl border border-slate-200 bg-white shadow-xl overflow-hidden">
                            <template x-if="loading">
                                <div class="p-4 text-sm text-slate-500">Mencari…</div>
                            </template>

                            <template x-if="!loading">
                                <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                    {{-- Menus --}}
                                    <div class="p-3" x-show="results.menus.length">
                                        <div class="px-1 pb-2 text-xs uppercase tracking-wide text-slate-500">Menus
                                        </div>
                                        <template x-for="m in results.menus" :key="'m' + m.id">
                                            <a :href="m.url"
                                                class="flex items-center gap-3 px-2 py-2 rounded-lg hover:bg-slate-50">
                                                <img :src="m.photo_url"
                                                    class="h-9 w-9 rounded object-cover ring-1 ring-slate-200">
                                                <div class="min-w-0">
                                                    <div class="font-medium text-slate-800" x-text="m.name"></div>
                                                    <div class="text-xs text-slate-500"
                                                        x-text="ff.formatRupiah(m.price)"></div>
                                                </div>
                                            </a>
                                        </template>
                                    </div>

                                    {{-- Customers --}}
                                    <div class="p-3" x-show="results.customers.length">
                                        <div class="px-1 pb-2 text-xs uppercase tracking-wide text-slate-500">Customers
                                        </div>
                                        <template x-for="c in results.customers" :key="'c' + c.id">
                                            <a :href="c.url"
                                                class="flex items-center gap-3 px-2 py-2 rounded-lg hover:bg-slate-50">
                                                <i class="fa-solid fa-user w-6 text-center text-slate-500"></i>
                                                <div class="min-w-0">
                                                    <div class="font-medium text-slate-800" x-text="c.name"></div>
                                                    <div class="text-xs text-slate-500" x-text="c.phone"></div>
                                                </div>
                                            </a>
                                        </template>
                                    </div>

                                    {{-- Payments --}}
                                    <div class="p-3" x-show="results.transactions.length">
                                        <div class="px-1 pb-2 text-xs uppercase tracking-wide text-slate-500">Payments
                                        </div>
                                        <template x-for="p in results.transactions" :key="'p' + p.id">
                                            <div class="flex items-center justify-between gap-3 px-2 py-2 rounded-lg">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <i class="fa-solid fa-receipt w-6 text-center text-slate-500"></i>
                                                    <div class="font-medium text-slate-800 truncate" x-text="p.ref">
                                                    </div>
                                                </div>
                                                <div class="text-xs text-slate-500" x-text="ff.formatRupiah(p.amount)">
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="p-4 text-sm text-slate-500"
                                        x-show="!results.menus.length && !results.customers.length && !results.transactions.length">
                                        Tidak ada hasil.
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Toggle Buka/Tutup Restoran --}}
                    <div x-data="storeToggle()" x-cloak class="hidden sm:block">
                        <template x-if="available">
                            <button @click="toggle" :disabled="busy"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full border text-sm font-medium transition-colors"
                                :class="isOpen
                                    ?
                                    'bg-emerald-100 text-emerald-700 border-emerald-200 hover:bg-emerald-200' :
                                    'bg-rose-100 text-rose-700 border-rose-200 hover:bg-rose-200'">
                                <span class="inline-block h-2 w-2 rounded-full"
                                    :class="isOpen ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                <span x-text="isOpen ? 'Buka' : 'Tutup'"></span>
                                <i class="fa-solid" :class="isOpen ? 'fa-store' : 'fa-store-slash'"></i>
                            </button>
                        </template>
                    </div>

                    {{-- User & Logout --}}
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-full bg-yellow-400 grid place-items-center text-dark font-bold">
                            {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                        </div>
                        <div class="hidden sm:block">
                            <div class="text-sm font-semibold">{{ auth()->user()->name ?? 'Administrator' }}</div>
                            <div class="text-xs text-slate-500">{{ auth()->user()->role ?? 'Admin' }}</div>
                        </div>
                        <form id="global-logout-form" action="{{ route('logout') }}" method="POST">@csrf
                            <button type="submit"
                                class="ml-2 px-3 py-2 rounded-lg hover:border-rose-400 hover:text-rose-600">
                                <i class="fa-solid fa-right-from-bracket"></i> <span
                                    class="hidden md:inline">Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            {{-- Content --}}
            <main class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-6">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Routes untuk JS --}}
    <script>
        window.appRoutes = {
            search: "{{ route('admin.search') }}",
            kdsSla: "{{ route('admin.dashboard.kdsSla') }}",
            lastTx: "{{ route('admin.dashboard.lastTransactions') }}",
            salesLine: "{{ route('admin.dashboard.salesLine') }}",
            paymentPie: "{{ route('admin.dashboard.paymentPie') }}",
            topMenuBar: "{{ route('admin.dashboard.topMenuBar') }}",
            categoryStacked: "{{ route('admin.dashboard.categoryStacked') }}",

            // Tambahan untuk status toko:
            storeStatus: "{{ route('public.store.status') }}",
            storeOpen: "{{ route('owner.store.open') }}",
            storeClose: "{{ route('owner.store.close') }}",
        };

        window.ff = window.ff || {
            formatRupiah(n) {
                try {
                    return new Intl.NumberFormat('id-ID', {
                        style: 'currency',
                        currency: 'IDR',
                        minimumFractionDigits: 0
                    }).format(+n || 0);
                } catch (e) {
                    return 'Rp ' + (+n || 0);
                }
            }
        };

        // Alpine components
        document.addEventListener('alpine:init', () => {
            // Global Search (sudah ada di projectmu, ini versi aman)
            Alpine.data('globalSearch', () => ({
                q: '',
                open: false,
                loading: false,
                results: {
                    menus: [],
                    customers: [],
                    transactions: []
                },
                ctl: null,
                search() {
                    const kw = (this.q || '').trim();
                    if (kw.length < 2) {
                        this.results = {
                            menus: [],
                            customers: [],
                            transactions: []
                        };
                        return;
                    }
                    this.loading = true;
                    if (this.ctl) this.ctl.abort();
                    this.ctl = new AbortController();
                    const url = (window.appRoutes && window.appRoutes.search) ||
                        '{{ route('admin.search') }}';
                    fetch(`${url}?q=${encodeURIComponent(kw)}`, {
                            headers: {
                                'Accept': 'application/json'
                            },
                            signal: this.ctl.signal,
                            cache: 'no-store'
                        })
                        .then(r => r.ok ? r.json() : Promise.reject(r))
                        .then(j => {
                            this.results = j;
                            this.open = true;
                        })
                        .catch(() => {})
                        .finally(() => {
                            this.loading = false;
                        });
                },
                clear() {
                    this.q = '';
                    this.results = {
                        menus: [],
                        customers: [],
                        transactions: []
                    };
                    this.open = false;
                },
                goFirst() {
                    const {
                        menus,
                        customers,
                        transactions
                    } = this.results;
                    const first = (menus[0]?.url && menus[0]) || (customers[0]?.url && customers[0]) ||
                        (transactions[0]?.url && transactions[0]);
                    if (first && first.url && first.url !== '#') window.location = first.url;
                }
            }));

            // Toggle Buka/Tutup Restoran
            Alpine.data('storeToggle', () => ({
                available: !!(window.appRoutes && window.appRoutes.storeStatus),
                isOpen: null,
                busy: false,
                init() {
                    if (!this.available) return;
                    fetch(window.appRoutes.storeStatus, {
                            headers: {
                                'Accept': 'application/json'
                            },
                            cache: 'no-store'
                        })
                        .then(r => r.ok ? r.json() : Promise.reject())
                        .then(j => {
                            // terima { open:bool } atau { is_open:bool } atau { status:'open' }
                            this.isOpen = !!(j.open ?? j.is_open ?? (j.status === 'open'));
                        })
                        .catch(() => {
                            this.isOpen = false;
                        });
                },
                toggle() {
                    if (this.busy || this.isOpen === null) return;
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute(
                        'content') || '';
                    const url = this.isOpen ? (window.appRoutes.storeClose || '') : (window.appRoutes
                        .storeOpen || '');
                    if (!url) return;
                    this.busy = true;
                    fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json'
                            },
                            credentials: 'same-origin'
                        })
                        .then(r => r.ok ? r.json().catch(() => ({})) : Promise.reject(r))
                        .then(() => {
                            this.isOpen = !this.isOpen;
                        })
                        .catch(() => {
                            if (window.Swal) Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: 'Tidak bisa mengubah status toko.'
                            });
                        })
                        .finally(() => {
                            this.busy = false;
                        });
                }
            }));
        });
    </script>

    @stack('scripts')
</body>

</html>
