<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title','Owner Dashboard') - Food Fafa</title>
  @vite(['resources/css/app.css','resources/js/app.js'])
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
  <link rel="icon" type="image/png" href="{{ asset('assets/FoodFafa.png') }}"/>
  <style>[x-cloak]{display:none!important}</style>

  {{-- Routes yg dipakai komponen --}}
  <script>
    window.appRoutes = Object.assign({}, window.appRoutes || {}, {
      storeStatus: "{{ route('public.store.status') }}",
    });
    // Registrasi komponen Alpine: storeBadge()
    (function registerAlpineComponents(){
      function defineAll(){
        window.Alpine.data('storeBadge', () => ({
          isOpen: false,
          init(){
            const url = window.appRoutes?.storeStatus; if(!url) return;
            fetch(url,{ headers:{'Accept':'application/json'}, cache:'no-store' })
              .then(r=>r.ok?r.json():Promise.reject())
              .then(j=>{ this.isOpen = !!(j.open ?? j.is_open ?? (j.status==='open')); })
              .catch(()=>{ this.isOpen = false; });
          }
        }));
      }
      if(window.Alpine){ defineAll(); } else { document.addEventListener('alpine:init', defineAll); }
    })();
  </script>
</head>
<body class="bg-slate-100 font-sans text-slate-800 antialiased">
<div class="flex h-screen overflow-hidden" x-data="{ isSidebarExpanded:true }">
  {{-- Sidebar --}}
  <aside :class="isSidebarExpanded ? 'w-64' : 'w-20'"
         class="sticky top-0 h-screen flex-shrink-0 bg-white border-r border-slate-200 transition-all duration-300">
    @include('layouts.partials.owner-sidebar')
  </aside>

  {{-- Main --}}
  <div class="flex-1 flex flex-col min-w-0">
    <header class="sticky top-0 z-40 h-16 flex items-center justify-between bg-white/85 backdrop-blur border-b border-slate-200 px-4">
      <h1 class="text-lg sm:text-xl font-semibold">@yield('header','Dashboard')</h1>

      <div class="flex items-center gap-4">
        {{-- STATUS TOKO: badge konsisten dgn role lain --}}
        <div x-data="storeBadge()" x-cloak class="hidden sm:block">
          <span
            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full border text-sm font-medium pointer-events-none select-none"
            :class="isOpen
              ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
              : 'bg-rose-100 text-rose-700 border-rose-200'">
            <span class="inline-block h-2 w-2 rounded-full"
                  :class="isOpen ? 'bg-emerald-500' : 'bg-rose-500'"></span>
            <span x-text="isOpen ? 'Buka' : 'Tutup'"></span>
            <i class="fa-solid" :class="isOpen ? 'fa-store' : 'fa-store-slash'"></i>
          </span>
        </div>

        {{-- User & Logout --}}
        <div class="flex items-center gap-3">
          <div class="h-10 w-10 rounded-full bg-yellow-400 grid place-items-center text-dark font-bold">
            {{ strtoupper(substr(auth()->user()->name ?? 'O',0,1)) }}
          </div>
          <div class="hidden sm:block">
            <div class="text-sm font-semibold">{{ auth()->user()->name ?? 'Owner' }}</div>
            <div class="text-xs text-slate-500">{{ auth()->user()->role ?? 'owner' }}</div>
          </div>
          <form action="{{ route('logout') }}" method="POST">@csrf
            <button type="submit" class="ml-2 px-3 py-2 rounded-lg hover:border-rose-400 hover:text-rose-600">
              <i class="fa-solid fa-right-from-bracket"></i> <span class="hidden md:inline">Keluar</span>
            </button>
          </form>
        </div>
      </div>
    </header>

    <main class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-6">
      @yield('content')
    </main>
  </div>
</div>

@if (session('success'))
<script>
  window.addEventListener('DOMContentLoaded',()=>{
    Swal.fire({icon:'success',title:@json(session('success')),timer:1500,showConfirmButton:false});
  });
</script>
@endif

@stack('scripts')
</body>
</html>
