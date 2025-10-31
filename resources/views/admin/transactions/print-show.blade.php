<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Print – Struk {{ $trx->ref_no }}</title>
  @vite(['resources/css/app.css'])
  <style>
    @media print { @page { size: 80mm auto; margin: 6mm; } .no-print{display:none!important;} body{background:#fff!important;} }
  </style>
</head>
<body class="bg-white text-slate-800">
  @php $wib = optional(\Carbon\Carbon::parse($trx->paid_at))->timezone('Asia/Jakarta')->format('d M Y H:i'); @endphp
  <div class="max-w-sm mx-auto my-4">
    <div class="text-center">
      <div class="text-lg font-bold">Food Fafa</div>
      <div class="text-xs text-slate-600">Jl. ———, Telp. ———</div>
    </div>

    <div class="mt-3 border-t border-b py-2 text-sm">
      <div class="flex justify-between"><span>Ref</span><span class="font-mono">{{ $trx->ref_no }}</span></div>
      <div class="flex justify-between"><span>Tanggal</span><span>{{ $wib }} WIB</span></div>
      <div class="flex justify-between"><span>Metode</span><span class="uppercase">{{ $trx->method ?? '-' }}</span></div>
      @if($trx->customer_name)
      <div class="flex justify-between"><span>Pelanggan</span><span>{{ $trx->customer_name }}</span></div>
      @endif
      @if($trx->table_code)
      <div class="flex justify-between"><span>Meja</span><span>{{ $trx->table_code }}</span></div>
      @endif
    </div>

    @if($items->count())
      <div class="mt-2 text-sm">
        @php $sum=0; @endphp
        @foreach($items as $it)
          @php $sub = (float)$it->qty * (float)$it->price; $sum += $sub; @endphp
          <div class="flex justify-between">
            <span class="truncate">{{ $it->menu_name }} × {{ $it->qty }}</span>
            <span>Rp {{ number_format($sub,0,',','.') }}</span>
          </div>
        @endforeach
      </div>
      <div class="mt-2 border-t pt-2 text-sm font-semibold flex justify-between">
        <span>Total</span>
        <span>Rp {{ number_format((float)$trx->amount ?: $sum,0,',','.') }}</span>
      </div>
    @else
      <div class="mt-2 text-center text-sm text-slate-600">Detail item tidak tersedia.</div>
    @endif

    <div class="mt-3 text-center text-xs text-slate-500">Terima kasih 🙏</div>

    <div class="no-print mt-4 flex justify-center">
      <button onclick="window.print()" class="h-10 px-4 rounded-lg bg-slate-800 text-white inline-flex items-center justify-center gap-2">
        <i class="fa-solid fa-print"></i> Print
      </button>
    </div>
  </div>

  <script>window.addEventListener('load', ()=>setTimeout(()=>window.print(), 200));</script>
</body>
</html>
