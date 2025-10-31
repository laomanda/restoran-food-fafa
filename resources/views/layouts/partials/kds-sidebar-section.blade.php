{{-- resources/views/layouts/partials/kds-sidebar-section.blade.php --}}

@php
  // Tentukan route KDS berdasarkan role user
  $userRole = auth()->user()->role;
  $kdsRoute = match($userRole) {
    'administrator' => route('admin.kds.index'),
    'waiter' => route('waiter.kds.index'),
    'kasir' => route('pos.kds.index'),
    default => null,
  };

  // Tentukan pattern routeIs sesuai role
  $routePattern = match($userRole) {
    'administrator' => 'admin.kds.*',
    'waiter' => 'waiter.kds.*',
    'kasir' => 'pos.kds.*',
    default => 'admin.kds.*',
  };
@endphp

@if ($kdsRoute)
<div class="rounded-lg">
    <button class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-slate-50"
            @click="openSections.kds=!openSections.kds"
            :aria-expanded="openSections.kds"
            aria-controls="kds-menu">
        <div class="flex items-center text-slate-600">
            <i class="fa-solid fa-fire-burner w-5 text-center"></i>
            <span class="ml-3 text-xs font-semibold uppercase tracking-wide"
                  x-show="isSidebarExpanded"
                  x-transition>KDS</span>
        </div>
        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200"
           x-show="isSidebarExpanded"
           :class="{ 'rotate-180': openSections.kds }"></i>
    </button>

    <div id="kds-menu"
         x-show="openSections.kds"
         x-collapse
         class="pl-5 pt-1 space-y-1">
        <a href="{{ $kdsRoute }}"
           title="Layar KDS"
           class="flex items-center py-2.5 px-3 rounded-lg text-sm {{ request()->routeIs($routePattern) ? 'bg-yellow-50/80 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
            <i class="fa-solid fa-display w-5 text-center"></i>
            <span class="ml-3" x-show="isSidebarExpanded" x-transition>Layar KDS</span>
        </a>
    </div>
</div>
@endif
