
{{-- resources/views/layouts/partials/waiter-sidebar.blade.php --}}
@php
    // Cegah 404 jika modul/route belum ada
    $hasFloor = Route::has('waiter.floor');
    $hasOrders = Route::has('waiter.orders.index');
    $hasReports = Route::has('waiter.reports.index');
    $hasKds = Route::has('kds.stations');
    $hasMenus = Route::has('waiter.menus.index');

    $openSections = [
        'operational' => request()->routeIs(['waiter.floor', 'waiter.orders.*', 'waiter.menus.*']),
        'kds' => request()->routeIs(['kds.*']),
        'reports' => request()->routeIs(['waiter.reports.*']),
    ];

    $isActive = fn($pat) => request()->routeIs($pat)
        ? 'border-[#ECC000] bg-yellow-50/70 text-slate-900 font-medium'
        : 'border-transparent hover:border-slate-300 text-slate-700';
@endphp

<div class="flex flex-col h-full" x-data="{ openSections: {{ json_encode($openSections) }} }">
    {{-- Header --}}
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
        <a href="{{ route('waiter.dashboard') }}" title="Dashboard"
            class="flex items-center p-3 rounded-lg border {{ $isActive('waiter.dashboard*') }}">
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

                @if ($hasOrders)
                    <a href="{{ route('waiter.orders.index') }}" title="Pesanan Aktif"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('waiter.orders.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-receipt w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Pesanan Aktif</span>
                    </a>
                @endif

                {{-- Shortcut buat pesanan baru (bisa arahkan ke floor) --}}
                @if ($hasFloor)
                    <a href="{{ route('waiter.floor') }}" title="Buat Pesanan"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm text-slate-700 hover:bg-slate-50">
                        <i class="fa-solid fa-plus w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Buat Pesanan</span>
                    </a>
                @endif

                {{-- Kelola Menu --}}
                @if ($hasMenus)
                    <a href="{{ route('waiter.menus.index') }}"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('waiter.menus.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}"
                        title="Kelola Menu">
                        <i class="fa-solid fa-utensils w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Kelola Menu</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- KDS --}}
        <div class="rounded-lg">
            @include('layouts.partials.kds-sidebar-section', ['hasKds' => true])
        </div>

        {{-- Laporan --}}
        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.reports=!openSections.reports">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-chart-line w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded"
                        x-transition>Laporan</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                    :class="{ 'rotate-180': openSections.reports }"></i>
            </button>
            <div x-show="openSections.reports" x-collapse class="pl-5 pt-1 space-y-1">
                @if ($hasReports)
                    <a href="{{ route('waiter.reports.index') }}" title="Laporan Waiter"
                        class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('waiter.reports.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-file-lines w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Laporan Waiter</span>
                    </a>
                @endif
            </div>
        </div>
    </nav>
</div>
