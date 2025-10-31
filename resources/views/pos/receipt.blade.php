<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Struk #{{ $tx->id ?? '' }} - Food Fafa</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        :root {
            --fg: #0f172a;
            --muted: #64748b;
        }

        * {
            box-sizing: border-box
        }

        body {
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, Cantarell, Noto Sans, Arial, "Apple Color Emoji", "Segoe UI Emoji";
            color: var(--fg);
            margin: 0;
            background: #fff
        }

        .sheet {
            max-width: 360px;
            margin: 16px auto;
            padding: 16px;
            border: 1px solid #e5e7eb;
            border-radius: 12px
        }

        h1 {
            font-size: 16px;
            margin: 0 0 2px
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px
        }

        .brand img {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid #e5e7eb
        }

        .sub {
            color: var(--muted);
            font-size: 12px
        }

        .hr {
            border: 0;
            border-top: 1px dashed #e5e7eb;
            margin: 10px 0
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th,
        td {
            font-size: 13px;
            padding: 6px 0
        }

        .right {
            text-align: right
        }

        .muted {
            color: var(--muted)
        }

        .total-row td {
            padding-top: 6px
        }

        .grand {
            font-weight: 700;
            font-size: 14px
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace
        }

        @media print {
            .sheet {
                border: 0;
                border-radius: 0;
                margin: 0;
                width: 72mm;
                max-width: 72mm;
                padding: 0
            }

            body {
                background: #fff
            }
        }
    </style>
</head>

<body>
    @php
        // Parse paid_at dengan fallback
        try {
            $paidAt = \Carbon\Carbon::parse($tx->paid_at ?? now())->timezone('Asia/Jakarta');
        } catch (\Exception $e) {
            $paidAt = \Carbon\Carbon::now()->timezone('Asia/Jakarta');
        }

        // Hitung subtotal dari items
        $calcSubtotal = 0;
        foreach ($items as $it) {
            $mod = (float) ($it->modifier_total ?? 0);
            $calcSubtotal += ($it->qty * $it->price) + $mod;
        }

        // Gunakan nilai dari transaction (sesuai schema actual)
        $subtotal = (float) ($tx->subtotal ?? $calcSubtotal);
        $discount = (float) ($tx->discount ?? 0);
        $service = (float) ($tx->service_charge ?? 0);
        $tax = (float) ($tx->tax ?? 0);
        $gratuity = (float) ($tx->gratuity ?? 0);

        // Total sudah dihitung di backend
        $total = (float) ($tx->total ?? max(0, $subtotal - $discount + $service + $tax + $gratuity));

        // Untuk receipt, asumsi dibayar penuh (bisa diupdate jika ada kolom paid_amount)
        $paid = $total;
        $change = 0;

        $nf = fn($n) => number_format((float) $n, 0, ',', '.');
    @endphp

    <div class="sheet">
        <div class="brand">
            <img src="{{ asset('assets/FoodFafa.png') }}" alt="Food Fafa">
            <div>
                <h1>Food Fafa</h1>
                <div class="sub">Struk #{{ $tx->id ?? '—' }} • {{ $paidAt->format('d M Y H:i') }} WIB</div>
            </div>
        </div>

        <div class="sub" style="display:flex;justify-content:space-between;gap:8px;">
            <div>Order: <span class="mono">{{ $tx->order_no ?? ('#' . ($tx->order_id ?? '?')) }}</span></div>
            <div>Meja: <strong>{{ $tx->table_code ?? '—' }}</strong></div>
        </div>
        <div class="sub" style="display:flex;justify-content:space-between;gap:8px;margin-top:2px;">
            <div>Kasir: {{ $tx->cashier_name ?? '—' }}</div>
            <div>Metode: <span class="mono">{{ strtoupper($tx->payment_method ?? '—') }}</span></div>
        </div>

        <hr class="hr">

        <table>
            <thead>
                <tr class="muted">
                    <th align="left">Item</th>
                    <th class="right">Qty</th>
                    <th class="right">Harga</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $it)
                    @php
                        $modTotal = (float) ($it->modifier_total ?? 0);
                        $rowSub = ($it->qty * $it->price) + $modTotal;
                    @endphp
                    <tr>
                        <td>
                            {{ $it->name ?? 'Menu' }}
                            @if ($modTotal > 0)
                                <div class="muted" style="font-size:11px;">
                                    + Modifier: Rp {{ $nf($modTotal) }}
                                </div>
                            @endif
                        </td>
                        <td class="right">{{ $it->qty }}×</td>
                        <td class="right">Rp {{ $nf($rowSub) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="muted" style="text-align:center;">Tidak ada item</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <hr class="hr">

        <table>
            <tbody>
                <tr class="total-row">
                    <td class="muted">Subtotal</td>
                    <td class="right mono">Rp {{ $nf($subtotal) }}</td>
                </tr>
                @if ($discount > 0)
                    <tr>
                        <td class="muted">Diskon</td>
                        <td class="right mono">- Rp {{ $nf($discount) }}</td>
                    </tr>
                @endif
                @if ($service > 0)
                    <tr>
                        <td class="muted">Service</td>
                        <td class="right mono">Rp {{ $nf($service) }}</td>
                    </tr>
                @endif
                @if ($tax > 0)
                    <tr>
                        <td class="muted">Pajak</td>
                        <td class="right mono">Rp {{ $nf($tax) }}</td>
                    </tr>
                @endif
                @if ($gratuity > 0)
                    <tr>
                        <td class="muted">Gratuity</td>
                        <td class="right mono">Rp {{ $nf($gratuity) }}</td>
                    </tr>
                @endif
                <tr class="grand">
                    <td>Total</td>
                    <td class="right mono">Rp {{ $nf($total) }}</td>
                </tr>
            </tbody>
        </table>

        <hr class="hr">

        <div class="muted" style="text-align:center;font-size:12px;margin-top:6px;">
            Terima kasih! • Simpan struk ini sebagai bukti pembayaran.
        </div>
    </div>

    <script>
        // Langsung buka dialog print saat halaman siap
        window.addEventListener('load', function() {
            try {
                window.print();
            } catch (e) {
                console.log('Print error:', e);
            }
        });
    </script>
</body>

</html>
