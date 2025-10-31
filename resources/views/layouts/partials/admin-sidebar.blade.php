{{-- resources/views/layouts/partials/admin-sidebar.blade.php --}}
@php
    // Deteksi ketersediaan route opsional (biar nggak 404 kalau modul belum ada)
    $hasMenus = Route::has('admin.menus.index');
    $hasTransactions = Route::has('admin.transactions.index');
    $hasReservations = Route::has('admin.reservations.index');
    $hasQrTokens = Route::has('admin.qr-tokens.index');
    $hasAuditLogs = Route::has('admin.audit-logs.index');
    $hasStoreStatus = Route::has('admin.settings.store');
    $hasKds = Route::has('admin.kds.index');
    $hasFinance = Route::has('admin.finance.index');

    $openSections = [
        'operational' => request()->routeIs(['admin.menus.*', 'admin.tables.*', 'admin.customers.*', 'admin.users.*']),
        'marketing' => request()->routeIs(['admin.promos.*', 'admin.price-rules.*']),
        'sales' => request()->routeIs(['admin.transactions.*']),
        'finance' => request()->routeIs(['admin.finance.*']),
        'kds' => request()->routeIs(['admin.kds.*']),
        'qr' => request()->routeIs(['admin.qr-tokens.*', 'admin.reservations.*']),
        'settings' => request()->routeIs(['admin.settings.*', 'admin.audit-logs.*']),
    ];
@endphp

<div class="flex flex-col h-full" x-data="{ openSections: {{ json_encode($openSections) }} }">
    {{-- Header + collapse --}}
    <div class="h-16 flex items-center justify-between px-3 border-b border-slate-200">
        <div class="flex items-center gap-2" x-show="isSidebarExpanded" x-transition>
            <img src="{{ asset('assets/FoodFafa.png') }}" class="h-8 w-8 rounded-md ring-1 ring-slate-200" alt="Food Fafa">
            <div class="font-semibold">Food Fafa</div>
        </div>
        <button class="h-9 w-9 grid place-items-center rounded-md border border-slate-200 hover:bg-slate-50"
            @click="isSidebarExpanded=!isSidebarExpanded" aria-label="Collapse">
            <i class="fa-solid" :class="isSidebarExpanded ? 'fa-angles-left' : 'fa-angles-right'"></i>
        </button>
    </div>

    {{-- NAV (scrollable) --}}
    <nav class="flex-1 px-2 py-2 space-y-2 overflow-y-auto pr-1 scrollbar-luxe">
        {{-- Dashboard --}}
        <a href="{{ route('admin.dashboard') }}"
            class="flex items-center p-3 rounded-lg border
                 {{ request()->routeIs('admin.dashboard*')
                     ? 'border-[#ECC000] bg-yellow-50/70 text-slate-900 font-medium'
                     : 'border-transparent hover:border-slate-300 text-slate-700' }}">
            <i class="fa-solid fa-gauge-high w-5 text-center"></i>
            <span class="ml-3" x-show="isSidebarExpanded" x-transition>Dashboard</span>
        </a>

        {{-- OPERASIONAL --}}
        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.operational=!openSections.operational">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-layer-group w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded"
                        x-transition>Operasional</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                    :class="{ 'rotate-180': openSections.operational }"></i>
            </button>
            <div x-show="openSections.operational" x-collapse class="pl-5 pt-1 space-y-1">
                @if ($hasMenus)
                    <a href="{{ route('admin.menus.index') }}"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.menus.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-utensils w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Menu</span>
                    </a>
                @endif

                <a href="{{ route('admin.tables.index') }}"
                    class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.tables.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-table-cells-large w-5 text-center"></i>
                    <span class="ml-3" x-show="isSidebarExpanded" x-transition>Meja</span>
                </a>

                <a href="{{ route('admin.customers.index') }}"
                    class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.customers.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-user-group w-5 text-center"></i>
                    <span class="ml-3" x-show="isSidebarExpanded" x-transition>Pelanggan</span>
                </a>

                <a href="{{ route('admin.users.index') }}"
                    class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.users.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-user-shield w-5 text-center"></i>
                    <span class="ml-3" x-show="isSidebarExpanded" x-transition>Pengguna & Peran</span>
                </a>
            </div>
        </div>

        {{-- PROMO & DISKON --}}
        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.marketing=!openSections.marketing">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-bullhorn w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded"
                        x-transition>Promo & Diskon</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                    :class="{ 'rotate-180': openSections.marketing }"></i>
            </button>
            <div x-show="openSections.marketing" x-collapse class="pl-5 pt-1 space-y-1">
                <a href="{{ route('admin.promos.index') }}"
                    class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.promos.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-tags w-5 text-center"></i>
                    <span class="ml-3" x-show="isSidebarExpanded" x-transition>Daftar Promo</span>
                </a>

                <a href="{{ route('admin.price-rules.index') }}"
                    class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.price-rules.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-scale-balanced w-5 text-center"></i>
                    <span class="ml-3" x-show="isSidebarExpanded" x-transition>Aturan Harga</span>
                </a>
            </div>
        </div>

        {{-- PENJUALAN --}}
        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.sales=!openSections.sales">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-clipboard-list w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded"
                        x-transition>Penjualan</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                    :class="{ 'rotate-180': openSections.sales }"></i>
            </button>
            <div x-show="openSections.sales" x-collapse class="pl-5 pt-1 space-y-1">
                @if ($hasTransactions)
                    <a href="{{ route('admin.transactions.index') }}"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.transactions.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-file-invoice-dollar w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Transaksi</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- KEUANGAN --}}
        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.finance=!openSections.finance">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-sack-dollar w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded"
                        x-transition>Keuangan</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                    :class="{ 'rotate-180': openSections.finance }"></i>
            </button>
            <div x-show="openSections.finance" x-collapse class="pl-5 pt-1 space-y-1">
                @if ($hasFinance)
                    <a href="{{ route('admin.finance.index') }}"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.finance.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-money-check-dollar w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Keuangan</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- KDS & DAPUR --}}
        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.kds=!openSections.kds">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-fire-burner w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded"
                        x-transition>KDS & Dapur</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                    :class="{ 'rotate-180': openSections.kds }"></i>
            </button>
            <div x-show="openSections.kds" x-collapse class="pl-5 pt-1 space-y-1">
                    <a href="{{ route('admin.kds.index') }}"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.kds.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-fire-burner w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>KDS</span>
                    </a>
            </div>
        </div>

        {{-- QR & RESERVASI --}}
        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.qr=!openSections.qr">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-qrcode w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded"
                        x-transition>QR & Reservasi</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                    :class="{ 'rotate-180': openSections.qr }"></i>
            </button>
            <div x-show="openSections.qr" x-collapse class="pl-5 pt-1 space-y-1">
                @if ($hasQrTokens)
                    <a href="{{ route('admin.qr-tokens.index') }}"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.qr-tokens.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-qrcode w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>QR Meja</span>
                    </a>
                @endif

                @if ($hasReservations)
                    <a href="{{ route('admin.reservations.index') }}"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.reservations.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-calendar-check w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Reservasi</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- SETTINGS --}}
        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.settings=!openSections.settings">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-gear w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded"
                        x-transition>Settings</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                    :class="{ 'rotate-180': openSections.settings }"></i>
            </button>
            <div x-show="openSections.settings" x-collapse class="pl-5 pt-1 space-y-1">
                @if ($hasStoreStatus)
                    <a href="{{ route('admin.settings.store') }}"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.settings.store') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-store w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Status Toko</span>
                    </a>
                @endif

                @if ($hasAuditLogs)
                    <a href="{{ route('admin.audit-logs.index') }}"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('admin.audit-logs.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-clipboard-list w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Log Aktivitas</span>
                    </a>
                @endif
            </div>
        </div>
    </nav>
</div>
