<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Print • Laporan Keuangan</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    *{font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif;}
    body{margin:24px;color:#0f172a;}
    h1{font-size:20px;margin:0 0 8px;}
    h2{font-size:16px;margin:24px 0 8px;}
    table{width:100%;border-collapse:collapse;margin-top:8px;}
    th,td{padding:8px;border-bottom:1px solid #e2e8f0;font-size:12px;vertical-align:top;}
    .muted{color:#64748b;font-size:12px;}
    .right{text-align:right;}
    .bold{font-weight:700;}
  </style>
</head>
<body onload="window.print()">
  @php $fmt = fn($n)=> 'Rp '.number_format((float)$n,0,',','.'); @endphp

  <h1>Laporan Keuangan</h1>
  <div class="muted">Periode: {{ $from }} s/d {{ $to }} • Dicetak: {{ $printedAt->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</div>

  <h2>Ringkasan</h2>
  <table>
    <tbody>
      <tr><td>Omzet</td><td class="right bold">{{ $fmt($kpi->omzet ?? 0) }}</td></tr>
      <tr><td>Transaksi</td><td class="right">{{ number_format((int)($kpi->trx_count ?? 0),0,',','.') }}</td></tr>
      <tr><td>Rata-rata Order</td><td class="right">{{ $fmt($aov ?? 0) }}</td></tr>
      <tr><td>Pajak + Service + Gratuity</td><td class="right">{{ $fmt(($kpi->tax ?? 0)+($kpi->service_charge ?? 0)+($kpi->gratuity ?? 0)) }}</td></tr>
    </tbody>
  </table>

  <h2>Pembayaran per Metode</h2>
  <table>
    <thead><tr><th>Metode</th><th class="right">Transaksi</th><th class="right">Jumlah</th></tr></thead>
    <tbody>
      @forelse($methods as $m)
        <tr>
          <td>{{ $m->label }}</td>
          <td class="right">{{ number_format((int)$m->cnt,0,',','.') }}</td>
          <td class="right bold">{{ $fmt($m->amount) }}</td>
        </tr>
      @empty
        <tr><td colspan="3" class="muted">Tidak ada data.</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2>Top Menu</h2>
  <table>
    <thead><tr><th>Menu</th><th class="right">Terjual</th><th class="right">Pendapatan</th></tr></thead>
    <tbody>
      @forelse($topMenus as $tm)
        <tr>
          <td>{{ $tm->menu_name }}</td>
          <td class="right">{{ number_format((int)$tm->qty_sold,0,',','.') }}</td>
          <td class="right bold">{{ $fmt($tm->revenue) }}</td>
        </tr>
      @empty
        <tr><td colspan="3" class="muted">Tidak ada data.</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2>Ringkasan Harian</h2>
  <table>
    <thead><tr><th>Tanggal (WIB)</th><th class="right">Transaksi</th><th class="right">Omzet</th></tr></thead>
    <tbody>
      @forelse($daily as $d)
        @php $tgl = \Carbon\Carbon::parse($d->d)->timezone('Asia/Jakarta')->format('d M Y'); @endphp
        <tr>
          <td>{{ $tgl }}</td>
          <td class="right">{{ number_format((int)$d->trx,0,',','.') }}</td>
          <td class="right bold">{{ $fmt($d->omzet) }}</td>
        </tr>
      @empty
        <tr><td colspan="3" class="muted">Tidak ada data.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
