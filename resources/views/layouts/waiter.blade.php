{{-- resources/views/layouts/waiter.blade.php --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Waiter Dashboard') - Food Fafa</title>

    {{-- Polyfill ringan (biar aman kalau komponen JS lain referensi globalSearch) --}}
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
            @include('layouts.partials.waiter-sidebar')
        </aside>

        {{-- Main --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header
                class="sticky top-0 z-40 h-16 flex items-center justify-between bg-white/85 backdrop-blur border-b border-slate-200 px-4">
                <h1 class="text-lg sm:text-xl font-semibold">@yield('header', 'Dashboard')</h1>

                <div class="flex items-center gap-4">
                    {{-- Global Search (opsional, sama seperti admin) --}}
                    {{-- Global Search (khusus waiter: Orders & Tables) --}}
                    <div class="relative hidden md:block w-[26rem]" x-data="waiterSearch()">
                        <div class="relative">
                            <input x-model="q" @input.debounce.300ms="search()"
                                @focus="open=true; if(q.trim().length>=2) search()" @keydown.escape="open=false"
                                @keydown.enter.prevent="goFirst()" type="text" autocomplete="off"
                                class="w-full pl-10 pr-10 py-2 rounded-full bg-slate-100 border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-400"
                                placeholder="Cari order/meja…">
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
                            <div class="p-4 text-sm text-slate-500" x-show="loading">Mencari…</div>

                            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100" x-show="!loading">
                                {{-- Orders --}}
                                <div class="p-3" x-show="results.orders.length">
                                    <div class="px-1 pb-2 text-xs uppercase tracking-wide text-slate-500">Pesanan</div>
                                    <template x-for="o in results.orders" :key="'o' + o.id">
                                        <a :href="o.url"
                                            class="flex items-center justify-between gap-3 px-2 py-2 rounded-lg hover:bg-slate-50">
                                            <div class="min-w-0">
                                                <div class="font-medium text-slate-800">
                                                    <i class="fa-solid fa-receipt mr-2 text-slate-500"></i>
                                                    <span x-text="o.order_no"></span>
                                                </div>
                                                <div class="text-xs text-slate-500">
                                                    <i class="fa-solid fa-chair mr-1"></i>
                                                    <span x-text="o.table_code"></span>
                                                    <span class="mx-1">•</span>
                                                    <span x-text="(o.status||'-').toUpperCase()"></span>
                                                </div>
                                            </div>
                                            <i class="fa-solid fa-arrow-right text-slate-400"></i>
                                        </a>
                                    </template>
                                </div>

                                {{-- Tables --}}
                                <div class="p-3" x-show="results.tables.length">
                                    <div class="px-1 pb-2 text-xs uppercase tracking-wide text-slate-500">Meja</div>
                                    <template x-for="t in results.tables" :key="'t' + t.id">
                                        <a :href="t.url"
                                            class="flex items-center justify-between gap-3 px-2 py-2 rounded-lg hover:bg-slate-50">
                                            <div class="min-w-0">
                                                <div class="font-medium text-slate-800">
                                                    <i class="fa-solid fa-table-cells-large mr-2 text-slate-500"></i>
                                                    Meja <span x-text="t.code"></span>
                                                </div>
                                                <div class="text-xs text-slate-500"
                                                    x-text="(t.status||'-').toUpperCase()"></div>
                                            </div>
                                            <i class="fa-solid fa-arrow-right text-slate-400"></i>
                                        </a>
                                    </template>
                                </div>

                                <div class="p-4 text-sm text-slate-500"
                                    x-show="!results.orders.length && !results.tables.length">
                                    Tidak ada hasil.
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- STATUS TOKO: read-only badge (tidak bisa di-klik) --}}
                    <div x-data="storeBadge()" x-cloak class="hidden sm:block">
                        <span
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full border text-sm font-medium pointer-events-none select-none"
                            :class="isOpen
                                ?
                                'bg-emerald-100 text-emerald-700 border-emerald-200' :
                                'bg-rose-100 text-rose-700 border-rose-200'">
                            <span class="inline-block h-2 w-2 rounded-full"
                                :class="isOpen ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                            <span x-text="isOpen ? 'Buka' : 'Tutup'"></span>
                            <i class="fa-solid" :class="isOpen ? 'fa-store' : 'fa-store-slash'"></i>
                        </span>
                    </div>

                    {{-- User & Logout --}}
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-full bg-yellow-400 grid place-items-center text-dark font-bold">
                            {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                        </div>
                        <div class="hidden sm:block">
                            <div class="text-sm font-semibold">{{ auth()->user()->name ?? 'Waiter' }}</div>
                            <div class="text-xs text-slate-500">{{ auth()->user()->role ?? 'waiter' }}</div>
                        </div>
                        <form action="{{ route('logout') }}" method="POST">@csrf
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

    {{-- Global flash messages (SweetAlert) --}}
    @if (session('success'))
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                Swal.fire({
                    icon: 'success',
                    title: @json(session('success')),
                    timer: 1600,
                    showConfirmButton: false
                });
            });
        </script>
    @endif
    @if (session('error'))
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: @json(session('error'))
                });
            });
        </script>
    @endif
    @if ($errors->any())
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi gagal',
                    html: `<div class="text-left"><ul style="margin:0;padding-left:18px;">
          @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul></div>`
                });
            });
        </script>
    @endif

    @stack('scripts')
    <script>
        // Routes yang dipakai komponen
        window.appRoutes = Object.assign({}, window.appRoutes || {}, {
            waiterSearch: "{{ route('waiter.search') }}",
            storeStatus: "{{ route('public.store.status') }}",
        });

        // Util sederhana
        window.ff = window.ff || {
            noop() {}
        };

        // Registrasi komponen Alpine yang aman (kalau Alpine sudah ter-load ataupun belum)
        (function registerAlpineComponents() {
            function defineAll() {
                // Badge status toko (read-only)
                window.Alpine.data('storeBadge', () => ({
                    isOpen: false,
                    init() {
                        const url = window.appRoutes?.storeStatus;
                        if (!url) return;
                        fetch(url, {
                                headers: {
                                    'Accept': 'application/json'
                                },
                                cache: 'no-store'
                            })
                            .then(r => r.ok ? r.json() : Promise.reject())
                            .then(j => {
                                this.isOpen = !!(j.open ?? j.is_open ?? (j.status === 'open'));
                            })
                            .catch(() => {
                                this.isOpen = false;
                            });
                    }
                }));

                // Pencarian waiter (orders + tables saja)
                window.Alpine.data('waiterSearch', () => ({
                    q: '',
                    open: false,
                    loading: false,
                    ctl: null,
                    results: {
                        orders: [],
                        tables: []
                    },

                    search() {
                        const kw = (this.q || '').trim();
                        if (kw.length < 2) {
                            this.results = {
                                orders: [],
                                tables: []
                            };
                            return;
                        }
                        this.loading = true;
                        if (this.ctl) this.ctl.abort();
                        this.ctl = new AbortController();

                        const url = window.appRoutes?.waiterSearch;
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
                            orders: [],
                            tables: []
                        };
                        this.open = false;
                    },

                    goFirst() {
                        const first = this.results.orders[0]?.url || this.results.tables[0]?.url;
                        if (first) window.location = first;
                    }
                }));
            }

            if (window.Alpine) {
                defineAll();
            } else {
                document.addEventListener('alpine:init', defineAll);
            }
        })();
    </script>

</body>

</html>
