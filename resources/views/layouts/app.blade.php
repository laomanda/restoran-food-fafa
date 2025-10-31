{{-- resources/views/layouts/app.blade.php --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/FoodFafa.png') }}"/>

    <title>@yield('title', 'Food Fafa')</title>

    {{-- Aset CSS dan JS utama Anda (misalnya dari Vite) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="font-sans antialiased bg-slate-50">
    {{-- Inisialisasi AlpineJS untuk sidebar expand/collapse --}}
    <div class="flex h-screen bg-slate-50" x-data="{ isSidebarExpanded: true }">

        {{-- ======================================================== --}}
        {{--          SIDEBAR - DENGAN FIX UNTUK COLUMN ROLE           --}}
        {{-- ======================================================== --}}
        <aside class="w-64 flex-shrink-0 bg-white border-r transition-all duration-300"
               :class="isSidebarExpanded ? 'w-64' : 'w-20'">
            @auth
                {{-- Gunakan column 'role' bukan hasRole() --}}
                @if (auth()->user()->role === 'administrator')
                    @include('layouts.partials.admin-sidebar')

                @elseif (auth()->user()->role === 'kasir')
                    @include('layouts.partials.pos-sidebar')

                @elseif (auth()->user()->role === 'waiter')
                    @include('layouts.partials.waiter-sidebar')

                @elseif (auth()->user()->role === 'owner')
                    @include('layouts.partials.owner-sidebar')

                @else
                    {{-- Fallback jika ada peran lain yang belum didefinisikan --}}
                    <div class="p-4 text-sm text-slate-600">
                        <p class="mb-2">Sidebar tidak tersedia untuk peran ini.</p>
                        <p class="text-xs">Role Anda: <strong>{{ auth()->user()->role ?? 'N/A' }}</strong></p>
                    </div>
                @endif
            @endauth
        </aside>

        {{-- Konten Utama Halaman --}}
        <div class="flex-1 flex flex-col overflow-hidden">
            {{-- Anda bisa include header umum di sini jika ada --}}
            {{-- @include('layouts.partials.header') --}}

            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-100">
                <div class="container mx-auto px-4 sm:px-6 py-6">

                    {{-- Header Konten (jika ada) --}}
                    @hasSection('header')
                        <div class="mb-6">
                            <h1 class="text-2xl font-bold text-slate-800">@yield('header')</h1>
                        </div>
                    @endif

                    {{-- Slot untuk konten utama dari setiap halaman --}}
                    @yield('content')

                </div>
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
