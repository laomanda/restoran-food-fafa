@extends('layouts.waiter')

@section('title','Daftar Pesanan')
@section('header','Pesanan • Daftar')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">

  {{-- Filter Bar --}}
  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <form method="GET" class="p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
      <div class="md:col-span-2">
        <input type="text" name="q" value="{{ $q ?? '' }}"
               placeholder="Cari no. order / kode meja…"
               class="w-full h-11 rounded-xl border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 px-3 transition-colors">
      </div>
      <div>
        <select name="status"
                class="w-full h-11 rounded-xl border-2 border-slate-200 bg-white px-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
          <option value="">Semua status</option>
          @if(isset($statuses) && is_array($statuses))
            @foreach($statuses as $st)
              <option value="{{ $st ?? '' }}" @if(isset($statusQ) && $statusQ === $st) selected @endif>
                {{ Str::of($st ?? '-')->title() }}
              </option>
            @endforeach
          @endif
        </select>
      </div>
      <div class="flex items-center justify-end gap-2">
        <a href="{{ route('waiter.orders.index') }}"
           class="h-11 w-11 rounded-xl border border-slate-300 bg-white grid place-items-center hover:bg-slate-50 transition-colors"
           title="Reset">
          <i class="fa-solid fa-rotate-left text-slate-600"></i>
        </a>
        <button type="submit"
          class="h-11 px-5 rounded-xl bg-orange-500 text-white font-bold hover:bg-orange-400 transition-colors inline-flex items-center gap-2">
          <i class="fa-solid fa-filter"></i><span>Terapkan</span>
        </button>
      </div>
    </form>
  </div>

  {{-- Stat Cards --}}
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    {{-- Total Pesanan --}}
    <div class="p-5 bg-slate-50 rounded-2xl border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between">
        <div>
          <div class="text-slate-600 text-sm font-medium">Total Pesanan</div>
          <div class="text-3xl font-bold text-slate-900 mt-2">
            {{ number_format($totalOrders ?? 0, 0, ',', '.') }}
          </div>
        </div>
        <div class="h-11 w-11 rounded-xl bg-slate-900 text-white grid place-items-center flex-shrink-0">
          <i class="fa-solid fa-list"></i>
        </div>
      </div>
    </div>

    {{-- Draft --}}
    <div class="p-5 bg-amber-50 rounded-2xl border border-amber-200 shadow-sm">
      <div class="flex items-center justify-between">
        <div>
          <div class="text-slate-600 text-sm font-medium">Pesanan Draft</div>
          <div class="text-3xl font-bold text-amber-700 mt-2">
            {{ number_format($draftOrders ?? 0, 0, ',', '.') }}
          </div>
        </div>
        <div class="h-11 w-11 rounded-xl bg-amber-100 text-amber-700 grid place-items-center ring-1 ring-amber-200 flex-shrink-0">
          <i class="fa-solid fa-pen"></i>
        </div>
      </div>
    </div>

    {{-- Paid --}}
    <div class="p-5 bg-emerald-50 rounded-2xl border border-emerald-200 shadow-sm">
      <div class="flex items-center justify-between">
        <div>
          <div class="text-slate-600 text-sm font-medium">Pesanan Paid</div>
          <div class="text-3xl font-bold text-emerald-700 mt-2">
            {{ number_format($paidOrders ?? 0, 0, ',', '.') }}
          </div>
          @php
            $totalOrders = (int) ($totalOrders ?? 0);
            $paidOrders = (int) ($paidOrders ?? 0);
            $pct = $totalOrders > 0 ? round(($paidOrders * 100) / $totalOrders) : 0;
          @endphp
          <div class="mt-2 text-xs text-slate-500">{{ $pct }}% dari total</div>
        </div>
        <div class="h-11 w-11 rounded-xl bg-emerald-100 text-emerald-700 grid place-items-center ring-1 ring-emerald-200 flex-shrink-0">
          <i class="fa-solid fa-check-circle"></i>
        </div>
      </div>
    </div>
  </div>

  {{-- List --}}
  @if(isset($orders) && $orders->count() > 0)
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
      <div class="hidden md:grid grid-cols-12 gap-4 px-6 py-3 text-xs font-semibold text-slate-500 border-b border-slate-100 bg-slate-50">
        <div class="col-span-3">Order</div>
        <div class="col-span-2">Meja</div>
        <div class="col-span-3">Dibuat / Dikirim</div>
        <div class="col-span-2">Status</div>
        <div class="col-span-2 text-right">Aksi</div>
      </div>

      @foreach($orders as $o)
        @php
          try {
            $created = $o->created_at
              ? $o->created_at->timezone('Asia/Jakarta')->format('d M Y H:i')
              : '—';
          } catch (\Exception $e) {
            $created = '—';
          }

          try {
            $ordered = $o->ordered_at
              ? \Carbon\Carbon::parse($o->ordered_at)->timezone('Asia/Jakarta')->format('d M Y H:i')
              : '—';
          } catch (\Exception $e) {
            $ordered = '—';
          }

          $statusValue = $o->status ?? 'pending';
          $chip = match($statusValue) {
            'draft' => 'bg-slate-100 text-slate-700 ring-slate-200',
            'in_progress' => 'bg-sky-50 text-sky-700 ring-sky-200',
            'done' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200',
            default => 'bg-amber-50 text-amber-700 ring-amber-200',
          };

          $tableCode = $o->table && isset($o->table->code) ? $o->table->code : '—';
          $orderNo = $o->order_no ?? ('#' . ($o->id ?? '?'));
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 px-6 py-4 border-t border-slate-100 hover:bg-slate-50 transition-colors">
          <div class="md:col-span-3">
            <div class="font-semibold text-slate-900 text-sm">{{ $orderNo }}</div>
            <div class="text-xs text-slate-600 mt-0.5">ID: {{ $o->id ?? '?' }}</div>
          </div>
          <div class="md:col-span-2 text-slate-800 text-sm">
            {{ $tableCode }}
          </div>
          <div class="md:col-span-3 text-slate-800">
            <div class="text-sm">Dibuat: {{ $created }} WIB</div>
            <div class="text-xs text-slate-500 mt-0.5">Dikirim: {{ $ordered }} WIB</div>
          </div>
          <div class="md:col-span-2">
            <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-xs font-semibold ring-1 {{ $chip }}">
              {{ Str::of($statusValue)->replace('_', ' ')->title() }}
            </span>
          </div>
          <div class="md:col-span-2 flex items-center justify-end gap-2">
            <a href="{{ route('waiter.orders.edit', $o->id ?? '') }}"
               class="h-9 px-3 rounded-lg bg-orange-600 text-white hover:bg-orange-500 transition-colors inline-flex items-center gap-2 text-sm font-medium">
              <i class="fa-regular fa-pen-to-square"></i> <span>Edit</span>
            </a>
          </div>
        </div>
      @endforeach
    </div>

    @if($orders instanceof \Illuminate\Pagination\Paginator && $orders->lastPage() > 1)
      <div class="mt-6 flex items-center justify-between bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
        <div class="text-sm text-slate-600">
          Menampilkan <span class="font-semibold text-slate-900">{{ $orders->firstItem() ?? 0 }}</span>–<span class="font-semibold text-slate-900">{{ $orders->lastItem() ?? 0 }}</span>
          dari <span class="font-semibold text-slate-900">{{ $orders->total() ?? 0 }}</span> pesanan
        </div>
        <div class="overflow-x-auto">
          {{ $orders->onEachSide(1)->links() }}
        </div>
      </div>
    @endif
  @else
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-12 text-center">
      @if(isset($orders))
        <div class="text-slate-600 text-sm">Belum ada pesanan yang cocok.</div>
      @else
        <div class="text-slate-600 text-sm">Data tidak tersedia.</div>
      @endif
    </div>
  @endif
</div>
@endsection
