@extends('layouts.print')
@section('title','Export Transaksi')

@section('content')
  <div class="mb-4">
    <div class="text-xs text-slate-500">POS • Laporan Transaksi</div>
    <div class="text-xl font-bold">Food Fafa</div>
    <div class="text-sm text-slate-600">
      Periode:
      {{ \Carbon\Carbon::parse($filters['from'])->format('d M Y') }}
      – {{ \Carbon\Carbon::parse($filters['to'])->format('d M Y') }}
      @if($filters['method']) • Metode: {{ strtoupper($filters['method']) }} @endif
      @if($filters['q']) • Cari: “{{ $filters['q'] }}” @endif
    </div>
  </div>

  <table class="w-full text-sm">
    <thead class="border-b border-slate-300 text-slate-700">
      <tr>
        <th class="py-2 text-left">Waktu</th>
        <th class="py-2 text-left">Order</th>
        <th class="py-2 text-left">Meja</th>
        <th class="py-2 text-left">Kasir</th>
        <th class="py-2 text-left">Metode</th>
        <th class="py-2 text-right">Total</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      @foreach($rows as $r)
        <tr>
          <td class="py-1.5">{{ \Carbon\Carbon::parse($r->paid_at)->format('d M Y H:i') }}</td>
          <td class="py-1.5">{{ $r->order_no ?? ('#'.$r->id) }}</td>
          <td class="py-1.5">{{ $r->table_code ?? '—' }}</td>
          <td class="py-1.5">{{ $r->cashier ?? '—' }}</td>
          <td class="py-1.5">{{ strtoupper($r->method ?? '—') }}</td>
          <td class="py-1.5 text-right">Rp {{ number_format($r->total,0,',','.') }}</td>
        </tr>
      @endforeach
    </tbody>
    <tfoot class="border-t border-slate-300">
      <tr>
        <td colspan="5" class="pt-2 text-right font-bold">Jumlah Transaksi</td>
        <td class="pt-2 text-right font-bold">{{ number_format($count) }}</td>
      </tr>
      <tr>
        <td colspan="5" class="text-right font-bold">Total Omzet</td>
        <td class="text-right font-bold">Rp {{ number_format($total,0,',','.') }}</td>
      </tr>
      <tr>
        <td colspan="5" class="text-right font-bold">Rata-rata Tiket</td>
        <td class="text-right font-bold">Rp {{ number_format($avg,0,',','.') }}</td>
      </tr>
    </tfoot>
  </table>
@endsection
