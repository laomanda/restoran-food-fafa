@extends('layouts.app')

@section('title','KDS • Pilih Station')
@section('header','KDS • Pilih Station')

@php
  $userRole = auth()->user()->role;
  if ($userRole === 'administrator') {
    $routePrefix = 'admin.kds';
  } elseif ($userRole === 'waiter') {
    $routePrefix = 'waiter.kds';
  } elseif ($userRole === 'kasir') {
    $routePrefix = 'pos.kds';
  } else {
    $routePrefix = 'admin.kds';
  }
@endphp

@section('content')
<div class="max-w-6xl mx-auto">
  <div class="mb-6">
    <h1 class="text-2xl font-bold">KDS • Pilih Station</h1>
    <p class="text-slate-600">Masuk ke layar dapur untuk tiap station.</p>
  </div>

  @if ($stations->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center">
      <p class="text-slate-600">Tidak ada station yang tersedia. Silakan hubungi administrator.</p>
    </div>
  @else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      @foreach ($stations as $s)
        @php
          $c = $counters[$s->id] ?? ['queued'=>0,'in_progress'=>0,'done'=>0];
          $total = $c['queued'] + $c['in_progress'];
        @endphp

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden hover:shadow-lg transition-all duration-300">
          <div class="bg-gradient-to-r from-slate-50 to-slate-100 p-5 border-b border-slate-200">
            <div class="flex items-start justify-between gap-3">
              <div class="flex-1">
                <h3 class="font-semibold text-slate-900 text-lg">{{ $s->name }}</h3>
                @if ($total > 0)
                  <div class="mt-2 inline-block">
                    <span class="text-xs font-medium text-slate-600">{{ $total }} item aktif</span>
                  </div>
                @endif
              </div>
              <a href="{{ route($routePrefix . '.tickets', $s) }}"
                 class="h-10 px-4 rounded-lg bg-slate-800 text-white hover:bg-slate-700 active:bg-slate-900 text-center inline-flex items-center justify-center text-sm font-medium transition-colors shadow-sm">
                <i class="fas fa-arrow-right mr-2"></i>Buka
              </a>
            </div>
          </div>

          <div class="p-5">
            <div class="grid grid-cols-3 gap-3">
              <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3 text-center">
                <div class="flex items-center justify-center h-8 bg-amber-100 rounded-lg mb-2">
                  <i class="fas fa-hourglass-start text-amber-600 text-lg"></i>
                </div>
                <div class="text-2xl font-bold text-amber-700">{{ $c['queued'] }}</div>
                <div class="text-xs text-amber-600 font-medium mt-1">Menunggu</div>
              </div>
              <div class="rounded-xl border border-sky-200 bg-sky-50/50 p-3 text-center">
                <div class="flex items-center justify-center h-8 bg-sky-100 rounded-lg mb-2">
                  <i class="fas fa-fire text-sky-600 text-lg"></i>
                </div>
                <div class="text-2xl font-bold text-sky-700">{{ $c['in_progress'] }}</div>
                <div class="text-xs text-sky-600 font-medium mt-1">Dimasak</div>
              </div>
              <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3 text-center">
                <div class="flex items-center justify-center h-8 bg-emerald-100 rounded-lg mb-2">
                  <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                </div>
                <div class="text-2xl font-bold text-emerald-700">{{ $c['done'] }}</div>
                <div class="text-xs text-emerald-600 font-medium mt-1">Selesai</div>
              </div>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-200">
              @if ($total > 0)
                <div class="flex items-center justify-between text-xs">
                  <span class="text-slate-600">Progress</span>
                  <span class="font-medium text-slate-900">{{ $c['in_progress'] }}/{{ $total }} sedang dimasak</span>
                </div>
                <div class="mt-2 h-2 bg-slate-200 rounded-full overflow-hidden">
                  <div class="h-full bg-gradient-to-r from-sky-500 to-sky-600 rounded-full" style="width: {{ ($c['in_progress'] / max(1,$total)) * 100 }}%"></div>
                </div>
              @else
                <div class="text-center text-sm text-slate-500">
                  <i class="fas fa-check-circle text-emerald-500 mr-1"></i>
                  Semua selesai
                </div>
              @endif
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif
</div>
@endsection
