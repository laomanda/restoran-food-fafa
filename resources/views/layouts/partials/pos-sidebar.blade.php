@php
    $isActive = fn($pat) => request()->routeIs($pat)
        ? 'border-[#ECC000] bg-yellow-50/70 text-slate-900 font-medium'
        : 'border-transparent hover:border-slate-300 text-slate-700';

    $hasOrders       = Route::has('pos.orders.index');
    $hasTxIndex      = Route::has('pos.transactions.index');
    $hasReportsIndex = Route::has('pos.reports.index');
    $hasReportsPrint = Route::has('pos.reports.print');

    $openSections = [
        'dashboard' => request()->routeIs('pos.dashboard*'),
        'orders'    => request()->routeIs('pos.orders.*'),
        'trx'       => request()->routeIs('pos.transactions.*'),
        'reports'   => request()->routeIs('pos.reports.*'),
    ];
@endphp

<div class="flex flex-col h-full" x-data="{ openSections: {{ json_encode($openSections) }} }">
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

    <nav class="flex-1 px-2 py-2 space-y-2 overflow-y-auto pr-1 scrollbar-luxe">
        <a href="{{ route('pos.dashboard') }}" class="flex items-center p-3 rounded-lg border {{ $isActive('pos.dashboard*') }}">
            <i class="fa-solid fa-gauge-high w-5 text-center"></i>
            <span class="ml-3" x-show="isSidebarExpanded" x-transition>Dashboard</span>
        </a>

        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.orders=!openSections.orders">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-receipt w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded" x-transition>Orders</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                   :class="{ 'rotate-180': openSections.orders }"></i>
            </button>
            <div x-show="openSections.orders" x-collapse class="pl-5 pt-1 space-y-1">
                @if($hasOrders)
                    <a href="{{ route('pos.orders.index') }}"
                       class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('pos.orders.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-list-check w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Daftar Order</span>
                    </a>
                @endif
            </div>
        </div>

        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.trx=!openSections.trx">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-file-invoice-dollar w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded" x-transition>Transaksi</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                   :class="{ 'rotate-180': openSections.trx }"></i>
            </button>
            <div x-show="openSections.trx" x-collapse class="pl-5 pt-1 space-y-1">
                @if($hasTxIndex)
                    <a href="{{ route('pos.transactions.index') }}"
                       class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('pos.transactions.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-receipt w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Riwayat Transaksi</span>
                    </a>
                @endif
            </div>
        </div>

        <div class="rounded-lg">
            <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
                @click="openSections.reports=!openSections.reports">
                <div class="flex items-center text-slate-600">
                    <i class="fa-solid fa-chart-line w-5 text-center"></i>
                    <span class="ml-3 text-xs font-semibold uppercase tracking-wide" x-show="isSidebarExpanded" x-transition>Laporan</span>
                </div>
                <i class="fa-solid fa-chevron-down text-xs transition-transform" x-show="isSidebarExpanded"
                   :class="{ 'rotate-180': openSections.reports }"></i>
            </button>
            <div x-show="openSections.reports" x-collapse class="pl-5 pt-1 space-y-1">
                @if($hasReportsIndex)
                    <a href="{{ route('pos.reports.index') }}"
                       class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('pos.reports.index') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-table-list w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Laporan Kasir</span>
                    </a>
                @endif

                @if($hasReportsPrint)
                    <a href="{{ route('pos.reports.print', request()->only(['from','to'])) }}" target="_blank"
                       class="flex items-center py-2.5 px-3 rounded-lg text-sm text-slate-700 hover:bg-slate-50">
                        <i class="fa-solid fa-print w-5 text-center"></i>
                        <span class="ml-3" x-show="isSidebarExpanded" x-transition>Print Laporan</span>
                    </a>
                @endif
            </div>
        </div>
    </nav>
</div>
