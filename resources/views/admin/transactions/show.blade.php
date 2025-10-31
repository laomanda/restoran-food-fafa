@extends('layouts.admin')

@section('title', 'Detail Transaksi')
@section('header', 'Transaksi & Pembayaran • Detail')

@section('content')
    @php
        use Carbon\Carbon;

        // WIB time
        $wib = optional(Carbon::parse($trx->paid_at))
            ?->timezone('Asia/Jakarta')
            ?->format('d M Y H:i');

        // Status chip
        $status = strtolower($trx->status ?? '');
        $statusChip = match ($status) {
            'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'refunded' => 'bg-sky-50 text-sky-700 ring-sky-200',
            default => 'bg-slate-100 text-slate-600 ring-slate-200',
        };

        // Mapping metode → label cantik
        $methodMap = [
            'cash' => 'Cash',
            'qris' => 'QRIS',
            'ewallet' => 'E-Wallet',
            'bank_transfer' => 'Transfer Bank',
        ];
        $methodLabel = $methodMap[$trx->method] ?? ($trx->method ? strtoupper($trx->method) : '-');

        // Badge metode (opsional biar beda warna sedikit)
        $methodChip = match ($trx->method) {
            'cash' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'qris' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
            'ewallet' => 'bg-sky-50 text-sky-700 ring-sky-200',
            'bank_transfer' => 'bg-amber-50 text-amber-700 ring-amber-200',
            default => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    @endphp

    <div class="max-w-5xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            {{-- Header kartu --}}
            <div class="p-6 border-b border-slate-100">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                    {{-- Kiri (ref & waktu) --}}
                    <div class="text-center md:text-left">
                        <div class="text-xs uppercase tracking-wide text-slate-500">Nomor Referensi</div>
                        <h2 class="mt-1 text-2xl font-semibold text-slate-900 font-mono break-all">{{ $trx->ref_no }}</h2>

                        <div class="mt-3 inline-flex items-center justify-center md:justify-start gap-2">
                            <span class="text-slate-600">
                                <i class="fa-regular fa-clock mr-2"></i>{{ $wib }} WIB
                            </span>
                            @if ($status)
                                <span
                                    class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-xs font-semibold ring-1 {{ $statusChip }}">
                                    <i class="fa-solid fa-circle mr-1 text-[8px]"></i>{{ ucfirst($status) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Kanan (total & metode) --}}
                    <div class="text-center md:text-right">
                        <div class="text-xs uppercase tracking-wide text-slate-500">Total</div>
                        <div class="mt-1 text-3xl font-extrabold text-emerald-600">
                            Rp {{ number_format((float) $trx->amount, 0, ',', '.') }}
                        </div>
                        <div
                            class="mt-3 inline-flex items-center justify-center md:justify-end px-3 py-1.5 rounded-lg ring-1 {{ $methodChip }}">
                            <i class="fa-solid fa-wallet mr-2"></i>
                            <span class="text-sm font-medium">{{ $methodLabel }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Info singkat --}}
            <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="rounded-xl border border-slate-200 p-4 text-center md:text-left">
                    <div class="text-slate-500 text-sm mb-1">Pelanggan</div>
                    <div class="text-slate-800 font-medium">{{ $trx->customer_name ?? '—' }}</div>
                    @if (!empty($trx->customer_phone))
                        <div class="text-slate-500 text-sm">{{ $trx->customer_phone }}</div>
                    @endif
                </div>
                <div class="rounded-xl border border-slate-200 p-4 text-center md:text-left">
                    <div class="text-slate-500 text-sm mb-1">Meja</div>
                    <div class="text-slate-800 font-medium">{{ $trx->table_code ?? '—' }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 p-4 text-center md:text-left">
                    <div class="text-slate-500 text-sm mb-1">Pelayan</div>
                    <div class="text-slate-800 font-medium">{{ $trx->waiter_name ?? '—' }}</div>
                </div>
            </div>

            {{-- Item Pesanan --}}
            @if ($items->count())
                <div class="px-6 pb-6">
                    <div class="mb-3 text-center md:text-left">
                        <div class="text-base font-semibold text-slate-900">Item Pesanan</div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        {{-- Header table (desktop) --}}
                        <div
                            class="hidden md:grid grid-cols-12 gap-4 px-5 py-3 text-xs font-semibold text-slate-500 bg-slate-50">
                            <div class="col-span-7">Menu</div>
                            <div class="col-span-2 text-center">Qty</div>
                            <div class="col-span-3 text-right">Subtotal</div>
                        </div>

                        {{-- Rows --}}
                        @foreach ($items as $it)
                            @php $sub = (float)$it->qty * (float)$it->price; @endphp
                            <div
                                class="grid grid-cols-1 md:grid-cols-12 gap-2 md:gap-4 px-5 py-3 border-t border-slate-100">
                                <div class="md:col-span-7 text-slate-800 text-center md:text-left">
                                    {{ $it->menu_name }}
                                </div>
                                <div class="md:col-span-2 text-center text-slate-700">
                                    {{ $it->qty }}
                                </div>
                                <div class="md:col-span-3 text-center md:text-right text-slate-900 font-medium">
                                    Rp {{ number_format($sub, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Footer actions --}}
            <div
                class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3">
                <a href="{{ route('admin.transactions.index') }}"
                    class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center gap-2">
                    <i class="fa-solid fa-arrow-left"></i><span>Kembali</span>
                </a>
                <a href="{{ route('admin.transactions.printOne', $trx->id) }}" target="_blank"
                    class="h-10 px-5 rounded-lg bg-slate-800 text-white hover:bg-slate-700 inline-flex items-center justify-center gap-2">
                    <i class="fa-solid fa-print"></i><span>Print Struk</span>
                </a>
            </div>
        </div>
    </div>
@endsection
