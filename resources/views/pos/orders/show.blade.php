@extends('layouts.pos')
@section('title','Detail Order')
@section('header','POS • Detail Order')

@section('content')
<div class="space-y-5">

  {{-- Header --}}
  <div class="bg-white border border-slate-200 rounded-2xl p-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="text-sm text-slate-500">Order No</div>
        <div class="text-2xl font-bold text-slate-900">{{ $order->order_no ?? ('#'.$order->id) }}</div>
        <div class="text-sm text-slate-600 mt-1">
          <i class="fa-solid fa-chair mr-1"></i>Meja {{ $order->table_code ?? '—' }}
          <span class="mx-2">•</span>
          <i class="fa-regular fa-user mr-1"></i>Waiter: {{ $order->waiter_name ?? '—' }}
        </div>
      </div>
      <div class="text-right">
        <div class="text-xs text-slate-500">Tanggal</div>
        <div class="font-semibold">
          {{ $order->ordered_at ? \Carbon\Carbon::parse($order->ordered_at)->format('d M Y H:i') : '—' }}
        </div>
        <div class="mt-2">
          @php
            $pill = $isPaid ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-amber-200';
          @endphp
          <span class="text-xs px-2 py-1 rounded-lg ring-1 {{ $pill }}">
            {{ $isPaid ? 'PAID' : strtoupper($order->status ?? '-') }}
          </span>
        </div>
      </div>
    </div>
  </div>

  {{-- Items + total --}}
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl overflow-hidden">
      <div class="px-5 py-3 border-b border-slate-100 font-semibold">Item Dipesan</div>
      <div class="divide-y divide-slate-100">
        @forelse($items as $it)
          <div class="px-5 py-3 flex items-start justify-between gap-4">
            <div>
              <div class="font-medium text-slate-900">{{ $it->menu_name ?? 'Menu' }}</div>
              @if($it->note)
                <div class="text-xs text-slate-500 mt-0.5">
                  <i class="fa-regular fa-note-sticky mr-1"></i>{{ $it->note }}
                </div>
              @endif
              @if(property_exists($it, 'modifier_total') && $it->modifier_total > 0)
                <div class="text-xs text-slate-500 mt-0.5">
                  + Modifier: Rp {{ number_format((float)$it->modifier_total, 0, ',', '.') }}
                </div>
              @endif
            </div>
            <div class="text-right min-w-[160px]">
              <div class="text-sm text-slate-500">{{ $it->qty }} × Rp {{ number_format((float)$it->price, 0, ',', '.') }}</div>
              @php
                $itemMod = (float) ($it->modifier_total ?? 0);
                $itemTotal = ($it->qty * (float)$it->price) + $itemMod;
              @endphp
              <div class="font-semibold">Rp {{ number_format($itemTotal, 0, ',', '.') }}</div>
            </div>
          </div>
        @empty
          <div class="px-5 py-10 text-center text-slate-500">Tidak ada item.</div>
        @endforelse
      </div>
    </div>

    <aside class="space-y-5">
      <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 font-semibold">Ringkasan</div>
        <div class="p-5 space-y-2 text-sm">
          <div class="flex items-center justify-between">
            <div class="text-slate-600">Subtotal</div>
            <div class="font-semibold">Rp {{ number_format($subtotal, 0, ',', '.') }}</div>
          </div>
          @if ($discount > 0)
            <div class="flex items-center justify-between">
              <div class="text-slate-600">Diskon</div>
              <div class="font-semibold text-rose-600">- Rp {{ number_format($discount, 0, ',', '.') }}</div>
            </div>
          @endif
          <div class="flex items-center justify-between pt-2 border-t border-slate-100">
            <div class="font-bold text-slate-900">Grand Total</div>
            <div class="font-bold text-slate-900">Rp {{ number_format($grand, 0, ',', '.') }}</div>
          </div>
        </div>
      </div>

      {{-- Promos --}}
      @if($promos->count())
      <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 font-semibold">Promo ({{ $promos->count() }})</div>
        <div class="p-5 space-y-2 text-sm">
          @foreach($promos as $p)
            <div class="flex items-center justify-between">
              <div class="text-slate-700">{{ $p->code ?? $p->name ?? 'Promo' }}</div>
              <div class="font-semibold text-rose-600">- Rp {{ number_format((float)$p->discount_amount, 0, ',', '.') }}</div>
            </div>
          @endforeach
        </div>
      </div>
      @endif

      {{-- Pembayaran --}}
      <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 font-semibold">Pembayaran</div>
        <div class="p-5 space-y-3 text-sm">
          @forelse($transactions as $t)
            <div class="flex items-center justify-between">
              <div class="text-slate-700">
                {{ strtoupper($t->method ?? '-') }}
                <div class="text-xs text-slate-500">
                  {{ $t->paid_at ? \Carbon\Carbon::parse($t->paid_at)->format('d M Y H:i') : '—' }}
                </div>
              </div>
              <div class="font-semibold">Rp {{ number_format((float)$t->total, 0, ',', '.') }}</div>
            </div>
          @empty
            <div class="text-slate-500">Belum ada pembayaran.</div>
          @endforelse

          @if ($transactions->count() > 0)
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
              <div class="font-bold text-slate-900">Total Dibayar</div>
              <div class="font-bold text-slate-900">Rp {{ number_format($paidTotal, 0, ',', '.') }}</div>
            </div>
          @endif
        </div>
      </div>

      <div class="flex gap-2">
        <a href="{{ route('pos.orders.index') }}"
           class="flex-1 h-11 rounded-lg border border-slate-300 hover:bg-slate-50 grid place-items-center font-medium">
          Kembali
        </a>
        @if (!$isPaid)
          <a href="{{ route('pos.orders.summary', $order->id) }}"
             class="flex-1 h-11 rounded-lg bg-yellow-500 text-white hover:bg-yellow-600 grid place-items-center font-medium">
            Bayar Sekarang
          </a>
        @else
          <a href="{{ route('pos.transactions.receipt.html', $transactions->first()->id ?? '#') }}"
             class="flex-1 h-11 rounded-lg bg-slate-900 text-white hover:bg-slate-800 grid place-items-center font-medium">
            Lihat Struk
          </a>
        @endif
      </div>
    </aside>
  </div>
</div>
@endsection
