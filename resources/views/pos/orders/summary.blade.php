@extends('layouts.pos')
@section('title','POS • Ringkasan Order')
@section('header','POS • Ringkasan Order')

@section('content')
@php
  $nf = fn($n) => number_format((float)$n, 0, ',', '.');
@endphp

<div class="max-w-3xl mx-auto">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    {{-- Header --}}
    <div class="flex items-start justify-between mb-6">
      <div>
        <div class="text-xs uppercase tracking-wide text-slate-500">Order</div>
        <div class="text-2xl font-bold">{{ $order->order_no ?? ('#'.$order->id) }}</div>
        <div class="text-sm text-slate-600 mt-1">
          <i class="fa-solid fa-chair mr-1"></i>Meja {{ $order->table_code ?? '—' }}
          <span class="mx-2">•</span>
          <span class="uppercase text-slate-700 font-medium">{{ $order->status ?? '-' }}</span>
        </div>
      </div>
      <div class="text-right text-sm text-slate-500">
        Tanggal<br><span class="font-medium text-slate-900 text-base">{{ now()->format('d M Y H:i') }}</span>
      </div>
    </div>

    {{-- Items Table --}}
    <div class="mb-6 overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead>
          <tr class="text-left text-slate-500 border-b">
            <th class="py-2 font-semibold">Menu</th>
            <th class="py-2 text-right font-semibold">Qty</th>
            <th class="py-2 text-right font-semibold">Harga</th>
            <th class="py-2 text-right font-semibold">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          @foreach($items as $it)
            @php
              $mod = isset($it->modifier_total) ? (float)$it->modifier_total : 0;
              $rowSub = $it->qty * $it->price + $mod;
            @endphp
            <tr class="border-b last:border-0">
              <td class="py-2">
                <div class="font-medium text-slate-900">{{ $it->menu_name ?? 'Menu' }}</div>
                @if(!empty($it->note))
                  <div class="text-xs text-slate-500">{{ $it->note }}</div>
                @endif
                @if($mod > 0)
                  <div class="text-xs text-slate-500">+ Modifier: Rp {{ $nf($mod) }}</div>
                @endif
              </td>
              <td class="py-2 text-right">{{ $it->qty }}</td>
              <td class="py-2 text-right">Rp {{ $nf($it->price) }}</td>
              <td class="py-2 text-right font-medium">Rp {{ $nf($rowSub) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    {{-- Summary --}}
    <div class="mb-6 p-4 bg-slate-50 rounded-lg space-y-2 text-sm">
      <div class="flex justify-between">
        <span class="text-slate-600">Subtotal</span>
        <span class="font-semibold">Rp {{ $nf($subtotal) }}</span>
      </div>
      @if ($discount > 0)
        <div class="flex justify-between">
          <span class="text-slate-600">Diskon</span>
          <span class="font-semibold text-rose-600">- Rp {{ $nf($discount) }}</span>
        </div>
      @endif
      <div class="flex justify-between pt-2 border-t border-slate-200 font-bold text-base">
        <span>Grand Total</span>
        <span>Rp {{ $nf($grand) }}</span>
      </div>
    </div>

    {{-- Payment Form --}}
    <form action="{{ route('pos.orders.closeBill', $order->id) }}" method="POST">
      @csrf
      <fieldset class="space-y-4">
        <div class="grid gap-3 sm:grid-cols-3">
          <label class="block">
            <div class="text-xs uppercase tracking-wide text-slate-500 mb-2 font-semibold">Metode Bayar</div>
            <select name="method" class="w-full h-11 rounded-lg border border-slate-300 px-3" required>
              <option value="">-- Pilih Metode --</option>
              <option value="cash">💰 Cash</option>
              <option value="qris">📱 QRIS</option>
              <option value="card">💳 Kartu Debit/Kredit</option>
              <option value="transfer">🏦 Transfer Bank</option>
              <option value="ewallet">📲 E-Wallet</option>
              <option value="other">🤝 Lainnya</option>
            </select>
            @error('method')
              <div class="text-xs text-red-600 mt-1">{{ $message }}</div>
            @enderror
          </label>

          <label class="block">
            <div class="text-xs uppercase tracking-wide text-slate-500 mb-2 font-semibold">Jumlah Dibayar</div>
            <input type="number" name="paid_amount" min="{{ (int) $grand }}" step="1"
              value="{{ (int) $grand }}"
              class="w-full h-11 rounded-lg border border-slate-300 px-3 font-mono"
              required>
            <div class="text-xs text-slate-500 mt-1">Min: Rp {{ $nf($grand) }}</div>
            @error('paid_amount')
              <div class="text-xs text-red-600 mt-1">{{ $message }}</div>
            @enderror
          </label>

          <label class="block">
            <div class="text-xs uppercase tracking-wide text-slate-500 mb-2 font-semibold">Kembali</div>
            <input type="text"
              value="Rp {{ $nf(max(0, ((int)request('paid_amount') ?? (int)$grand) - (int)$grand)) }}"
              class="w-full h-11 rounded-lg border border-slate-300 px-3 bg-slate-50 font-mono"
              disabled>
          </label>
        </div>

        <label class="block">
          <div class="text-xs uppercase tracking-wide text-slate-500 mb-2 font-semibold">Catatan (Opsional)</div>
          <input type="text" name="note"
            placeholder="Cth: Minta amplop, dll..."
            class="w-full h-11 rounded-lg border border-slate-300 px-3"
            maxlength="255">
        </label>
      </fieldset>

      {{-- Action Buttons --}}
      <div class="mt-6 flex gap-3">
        <a href="{{ route('pos.orders.index') }}"
          class="flex-1 h-12 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 grid place-items-center font-semibold text-slate-900">
          Batal
        </a>
        <button type="submit"
          class="flex-1 h-12 rounded-lg bg-slate-900 text-white hover:bg-slate-800 grid place-items-center font-semibold">
          Tutup & Cetak Struk
        </button>
      </div>
    </form>

    {{-- Info Box --}}
    <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg text-sm text-blue-900">
      <i class="fa-solid fa-info-circle mr-2"></i>
      Struk akan otomatis ditampilkan setelah pembayaran berhasil disimpan.
    </div>
  </div>
</div>

<script>
  // Update kembali secara real-time
  document.querySelector('input[name="paid_amount"]')?.addEventListener('input', function(e) {
    const grand = {{ (int) $grand }};
    const paid = parseInt(e.target.value) || grand;
    const kembali = Math.max(0, paid - grand);
    document.querySelector('input[disabled]').value = 'Rp ' + kembali.toLocaleString('id-ID');
  });
</script>
@endsection
