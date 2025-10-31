@php
    $isActive = fn($pat) => request()->routeIs($pat)
        ? 'border-[#ECC000] bg-yellow-50/70 text-slate-900 font-medium'
        : 'border-transparent hover:border-slate-300 text-slate-700';

    $openSections = [
        'dashboard' => request()->routeIs('owner.dashboard*'),
        'reports'   => request()->routeIs('owner.reports.*'),
        'store'     => false,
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
    <a href="{{ route('owner.dashboard') }}"
       class="flex items-center p-3 rounded-lg border {{ $isActive('owner.dashboard*') }}">
      <i class="fa-solid fa-gauge-high w-5 text-center"></i>
      <span class="ml-3" x-show="isSidebarExpanded" x-transition>Dashboard</span>
    </a>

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
        <a href="{{ route('owner.reports.sales') }}"
           class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs('owner.reports.*') ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
          <i class="fa-solid fa-file-invoice-dollar w-5 text-center"></i>
          <span class="ml-3" x-show="isSidebarExpanded" x-transition>Laporan Penjualan</span>
        </a>
      </div>
    </div>

    <div class="rounded-lg">
      <div class="p-3 text-xs font-semibold uppercase tracking-wide text-slate-600" x-show="isSidebarExpanded" x-transition>Operasional</div>
      <div class="pl-3 space-y-2" x-show="isSidebarExpanded" x-transition>
        <form action="{{ route('owner.store.open') }}" method="POST">@csrf
          <button class="w-full flex items-center gap-3 px-3 py-2 rounded-lg border border-emerald-200 text-emerald-700 hover:bg-emerald-50">
            <i class="fa-solid fa-store"></i><span>Buka Toko</span>
          </button>
        </form>
        <form action="{{ route('owner.store.close') }}" method="POST">@csrf
          <input type="hidden" name="reason" value="Ditutup oleh owner">
          <button class="w-full flex items-center gap-3 px-3 py-2 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50">
            <i class="fa-solid fa-store-slash"></i><span>Tutup Toko</span>
          </button>
        </form>
      </div>
    </div>
  </nav>
</div>
