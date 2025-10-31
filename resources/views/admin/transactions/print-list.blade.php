<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Print – Laporan Transaksi</title>
  @vite(['resources/css/app.css'])
  <style>
    @media print {
      @page { size: A4 portrait; margin: 14mm; }
      .no-print { display:none !important; }
      body { background: #fff !important; }
    }
  </style>
</head>
<body class="bg-white text-slate-800">
  <div class="max-w-4xl mx-auto my-8">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-xl font-bold">Food Fafa — Laporan Transaksi</h1>
        <p class="text-sm text-slate-600">Dicetak: {{ $printedAt->format('d M Y H:i') }} WIB</p>
      </div>
      <button onclick="window.print()" class="no-print h-10 px-4 rounded-lg bg-slate-800 text-white inline-flex items-center justify-center">Print</button>
    </div>

    @if($q || $dateFrom || $dateTo || $methodQ || $statusQ)
      <div class="mt-4 text-sm">
        <div class="font-semibold">Filter:</div>
        <div class="text-slate-600">
          {{ $q ? "Kata kunci: $q; " : '' }}
          {{ $dateFrom ? "Dari: $dateFrom; " : '' }}
          {{ $dateTo ? "Sampai: $dateTo; " : '' }}
          {{ $methodQ ? "Metode: ".strtoupper($methodQ)."; " : '' }}
          {{ $statusQ ? "Status: ".ucfirst($statusQ)."; " : '' }}
        </div>
      </div>
    @endif

    <div class="mt-6 overflow-hidden rounded-xl border border-slate-200">
      <div class="grid grid-cols-12 gap-3 px-4 py-2 text-xs font-semibold text-slate-500 bg-slate-50">
        <div class="col-span-2">Ref</div>
        <div class="col-span-3">Tanggal (WIB)</div>
        <div class="col-span-3">Pelanggan</div>
        <div class="col-span-2">Metode</div>
        <div class="col-span-2 text-right">Total</div>
      </div>
      @php $grand = 0; @endphp
      @forelse($rows as $r)
        @php
          $wib = optional(\Carbon\Carbon::parse($r->paid_at))->timezone('Asia/Jakarta')->format('d M Y H:i');
          $grand += (float)$r->amount;
        @endphp
        <div class="grid grid-cols-12 gap-3 px-4 py-2 border-t border-slate-100">
          <div class="col-span-2 font-mono">{{ $r->ref_no }}</div>
          <div class="col-span-3">{{ $wib }}</div>
          <div class="col-span-3">{{ $r->customer_name ?? '—' }}</div>
          <div class="col-span-2 uppercase">{{ $r->method ?? '-' }}</div>
          <div class="col-span-2 text-right">Rp {{ number_format((float)$r->amount,0,',','.') }}</div>
        </div>
      @empty
        <div class="px-4 py-6 text-center text-slate-600">Tidak ada data.</div>
      @endforelse
      <div class="grid grid-cols-12 gap-3 px-4 py-3 border-t bg-slate-50 font-semibold">
        <div class="col-span-10 text-right">Grand Total</div>
        <div class="col-span-2 text-right">Rp {{ number_format((float)$grand,0,',','.') }}</div>
      </div>
    </div>
  </div>

  <script>window.addEventListener('load', ()=>setTimeout(()=>window.print(), 200));</script>
</body>
</html>
