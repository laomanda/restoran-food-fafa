@extends('layouts.print')
@section('title','Ringkasan Order')

@section('content')
  <div class="p-0">
    <div class="mb-5 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <img src="{{ asset('assets/FoodFafa.png') }}" class="h-10 w-10 rounded-md ring-1 ring-slate-200" alt="Food Fafa">
        <div>
          <div class="text-xs text-slate-500">POS • Ringkasan Order</div>
          <div class="text-lg font-bold">Food Fafa</div>
        </div>
      </div>
      <div class="text-right text-sm">
        <div class="text-slate-500">Tanggal</div>
        <div class="font-semibold">
          {{ $order->ordered_at ? \Carbon\Carbon::parse($order->ordered_at)->format('d M Y H:i') : '—' }}
        </div>
      </div>
    </div>

    <div class="mb-4 p-4 border border-slate-200 rounded-xl">
      <div class="text-sm text-slate-500">Order</div>
      <div class="text-2xl font-bold tracking-tight">{{ $order->order_no ?? ('#'.$order->id) }}</div>
      <div class="text-sm text-slate-600 mt-1">
        <i class="fa-solid fa-chair mr-1"></i>Meja {{ $order->table_code ?? '—' }}
        <span class="mx-2">•</span>
        <i class="fa-regular fa-user mr-1"></i>Waiter: {{ $order->waiter_name ?? '—' }}
      </div>
    </div>

    <table class="w-full text-sm">
      <thead class="border-b border-slate-200 text-slate-600">
        <tr>
          <th class="py-2 text-left">Menu</th>
          <th class="py-2 text-right">Qty</th>
          <th class="py-2 text-right">Harga</th>
          <th class="py-2 text-right">Subtotal</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        @foreach($items as $it)
          <tr>
            <td class="py-2">{{ $it->menu_name }}</td>
            <td class="py-2 text-right">{{ (int)$it->qty }}</td>
            <td class="py-2 text-right">{{ number_format((float)$it->price,0,',','.') }}</td>
            <td class="py-2 text-right">{{ number_format((float)$it->qty*(float)$it->price,0,',','.') }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr>
          <td colspan="3" class="pt-3 text-right text-slate-600">Subtotal</td>
          <td class="pt-3 text-right font-semibold">{{ number_format($subtotal,0,',','.') }}</td>
        </tr>
        <tr>
          <td colspan="3" class="text-right text-slate-600">Diskon</td>
          <td class="text-right font-semibold text-rose-600">-{{ number_format($discount,0,',','.') }}</td>
        </tr>
        <tr>
          <td colspan="3" class="pt-2 border-t border-slate-200 text-right font-bold">Grand Total</td>
          <td class="pt-2 border-t border-slate-200 text-right font-bold">{{ number_format($grand,0,',','.') }}</td>
        </tr>
      </tfoot>
    </table>
  </div>
@endsection
