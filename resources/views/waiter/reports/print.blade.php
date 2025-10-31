<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Print Laporan Waiter</title>
  @vite(['resources/css/app.css'])
  <style>
    @media print {
      .no-print { display:none !important; }
      body { background: #fff !important; }
    }
  </style>
</head>
<body class="bg-slate-50 text-slate-800">
  <div class="max-w-5xl mx-auto py-6">
    <div class="no-print mb-4 flex items-center justify-between">
      <h1 class="text-2xl font-bold">Laporan Transaksi</h1>
      <button onclick="window.print()" class="h-10 px-4 rounded-lg bg-slate-900 text-white hover:bg-slate-800">
        <i class="fa-solid fa-print mr-2"></i> Print
      </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-4">
      <div class="text-sm text-slate-600">
        Rentang:
        <span class="font-semibold text-slate-900">
        {{ $from->timezone('Asia/Jakarta')->format('d M Y H:i') }} — {{ $to->timezone('Asia/Jakarta')->format('d M Y H:i') }} (WIB)
        </span>
      </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
      <table class="min-w-full text-sm">
        <thead class="bg-slate-50 border-b border-slate-200">
          <tr class="text-slate-600">
            <th class="text-left px-4 py-2">Waktu Bayar</th>
            <th class="text-left px-4 py-2">Order No</th>
            <th class="text-left px-4 py-2">Meja</th>
            <th class="text-right px-4 py-2">Total</th>
            <th class="text-left px-4 py-2">Metode</th>
            <th class="text-right px-4 py-2">Diskon</th>
            <th class="text-right px-4 py-2">Tax</th>
            <th class="text-right px-4 py-2">Service</th>
            <th class="text-right px-4 py-2">Gratuity</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($tx as $t)
            <tr class="border-b border-slate-100">
              <td class="px-4 py-2">{{ \Carbon\Carbon::parse($t->paid_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
              <td class="px-4 py-2">{{ $t->order_no }}</td>
              <td class="px-4 py-2">{{ $t->table_code }}</td>
              <td class="px-4 py-2 text-right">Rp {{ number_format($t->total,0,',','.') }}</td>
              <td class="px-4 py-2">{{ strtoupper($t->payment_method ?? '-') }}</td>
              <td class="px-4 py-2 text-right">Rp {{ number_format($t->discount ?? 0,0,',','.') }}</td>
              <td class="px-4 py-2 text-right">Rp {{ number_format($t->tax ?? 0,0,',','.') }}</td>
              <td class="px-4 py-2 text-right">Rp {{ number_format($t->service_charge ?? 0,0,',','.') }}</td>
              <td class="px-4 py-2 text-right">Rp {{ number_format($t->gratuity ?? 0,0,',','.') }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="px-4 py-6 text-center text-slate-500">Tidak ada data pada rentang ini.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/js/all.min.js"></script>
</body>
</html>
