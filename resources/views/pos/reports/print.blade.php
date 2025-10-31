<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Kasir</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root{ --fg:#0f172a; --muted:#64748b; }
    *{ box-sizing:border-box }
    body{ font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial; color:var(--fg); margin:0; background:#fff; }
    .wrap{ max-width:900px; margin:16px auto; padding:12px; }
    h1{ font-size:18px; margin:0 0 6px }
    .sub{ color:var(--muted); font-size:12px; margin-bottom:10px }
    table{ width:100%; border-collapse: collapse; }
    th, td{ font-size:13px; padding:6px 8px; border-bottom:1px solid #e5e7eb; }
    .right{ text-align:right }
    .card{ border:1px solid #e5e7eb; border-radius:8px; padding:10px; margin:10px 0 }
    .grid{ display:grid; grid-template-columns: repeat(3,1fr); gap:10px }
    @media print {.wrap{ margin:0; padding:0 }}
  </style>
</head>
<body>
  <div class="wrap">
    <h1>Laporan Kasir</h1>
    <div class="sub">Periode: {{ $start->format('d M Y') }} – {{ $end->format('d M Y') }}</div>

    <div class="grid">
      <div class="card">
        <div class="sub">Jumlah Transaksi</div>
        <div style="font-weight:700; font-size:18px">{{ number_format($summary['count']) }}</div>
      </div>
      <div class="card">
        <div class="sub">Total Omzet</div>
        <div style="font-weight:700; font-size:18px">Rp {{ number_format($summary['amount'],0,',','.') }}</div>
      </div>
      <div class="card">
        <div class="sub">Rata-Rata Tiket</div>
        <div style="font-weight:700; font-size:18px">Rp {{ number_format($summary['avg_ticket'],0,',','.') }}</div>
      </div>
    </div>

    <div class="card">
      <div style="font-weight:600; margin-bottom:6px">Komposisi Metode Pembayaran</div>
      <table>
        <thead>
          <tr><th>Metode</th><th>Jumlah</th><th class="right">Omzet</th></tr>
        </thead>
        <tbody>
          @forelse($byMethod as $bm)
            <tr>
              <td class="uppercase">{{ $bm->method ?: 'UNKNOWN' }}</td>
              <td>{{ number_format($bm->c) }}</td>
              <td class="right">Rp {{ number_format($bm->amt,0,',','.') }}</td>
            </tr>
          @empty
            <tr><td colspan="3">Tidak ada data.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="card">
      <div style="font-weight:600; margin-bottom:6px">Detail Transaksi</div>
      <table>
        <thead>
          <tr>
            <th>Waktu</th><th>Order</th><th>Meja</th><th>Metode</th><th>Kasir</th><th class="right">Total</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $tx)
            <tr>
              <td>{{ \Carbon\Carbon::parse($tx->paid_at)->format('d M Y H:i') }}</td>
              <td>{{ $tx->order_no ?? '#'.$tx->id }}</td>
              <td>{{ $tx->table_code ?? '—' }}</td>
              <td class="uppercase">{{ $tx->method ?? '—' }}</td>
              <td>{{ $tx->cashier ?? '—' }}</td>
              <td class="right">Rp {{ number_format($tx->total,0,',','.') }}</td>
            </tr>
          @empty
            <tr><td colspan="6">Tidak ada data.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <script>
    // otomatis buka dialog print
    window.addEventListener('load', () => window.print());
  </script>
</body>
</html>
