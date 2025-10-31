<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Table;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /** Deteksi nama kolom metode pembayaran di tabel transactions */
    private function methodColumn(): string
    {
        if (Schema::hasColumn('transactions', 'method')) return 'method';
        if (Schema::hasColumn('transactions', 'payment_method')) return 'payment_method';
        return 'method';
    }

    /** Hitung jumlah order "belum bayar" (belum ada transaksi) */
    private function unpaidOrdersCount(): int
    {
        // Orders aktif yang belum punya transaksi (belum dibayar)
        $q = DB::table('orders as o')
            ->leftJoin('transactions as t', 't.order_id', '=', 'o.id')
            ->whereNull('t.id')
            ->whereIn('o.status', ['draft', 'in_progress', 'ready']); // sesuaikan status aktif di sistemmu
        return (int) $q->count();
    }

    /** Hitung antrian dapur (jika tabel KDS ada) */
    private function kitchenQueueCount(): int
    {
        if (!Schema::hasTable('kds_events')) return 0;
        return (int) DB::table('kds_events')
            ->whereIn('status', ['queued', 'cooking'])
            ->count();
    }

    /** ===================== Dashboard shell + KPI ===================== */
    public function index()
    {
        try {
            $today = Carbon::today();
            $yesterday = Carbon::yesterday();

            $todayAmount = (float) Transaction::whereDate('paid_at', $today)->sum('total');
            $yesterdayAmount = (float) Transaction::whereDate('paid_at', $yesterday)->sum('total');

            $growthPct = null;
            if ($yesterdayAmount > 0) {
                $growthPct = round((($todayAmount - $yesterdayAmount) / $yesterdayAmount) * 100, 1);
            }

            $transactionsToday = Transaction::whereDate('paid_at', $today);
            $txCount = (clone $transactionsToday)->count();
            $avgTicket = (clone $transactionsToday)->avg('total') ?? 0;

            // Query yang lebih aman menggunakan relasi
            $unpaidOrders = Order::whereDoesntHave('transaction')->count();

            $kpi = [
                'today_amount' => $todayAmount,
                'yday_amount' => $yesterdayAmount,
                'growth_pct' => $growthPct,
                'avg_ticket' => $avgTicket,
                'tx_count' => $txCount,
                'unpaid_orders' => $unpaidOrders,
            ];

            return view('pos.dashboard', compact('kpi'));
        } catch (\Exception $e) {
            // Jika terjadi error, catat di log dan tampilkan halaman error yang informatif
            \Log::error('POS Dashboard Index Error: ' . $e->getMessage() . ' in file ' . $e->getFile() . ' on line ' . $e->getLine());
            // Tampilkan pesan error saat development untuk debugging
            if (config('app.debug')) {
                throw $e;
            }
            // Tampilkan halaman error 500 yang lebih ramah untuk production
            abort(500, 'Tidak dapat memuat data dashboard. Silakan coba lagi nanti.');
        }
    }

    /** ===================== FEED CHART/GRID ===================== */

    /** Line: omzet per jam (hari ini) → { labels:[0..23], series:[...] } */
    public function todayHourly()
    {
        $rows = Transaction::whereDate('paid_at', Carbon::today())
            ->selectRaw('HOUR(paid_at) as h, SUM(total) as amt')
            ->groupBy('h')->orderBy('h')->get();

        $labels = range(0, 23);
        $series = [];
        $map = $rows->pluck('amt', 'h');

        foreach ($labels as $h) {
            $series[] = (float)($map[$h] ?? 0);
        }

        return response()->json(['labels' => $labels, 'series' => $series]);
    }

    /** Pie: komposisi metode bayar (hari ini) → { labels, series, total } */
    public function methodsPie()
    {
        $start = \Carbon\Carbon::now()->startOfDay();
        $end   = \Carbon\Carbon::now()->endOfDay();

        // helper pilih kolom yang tersedia
        $pick = function (string $table, array $cands, ?string $default = null) {
            foreach ($cands as $c) {
                if (\Illuminate\Support\Facades\Schema::hasColumn($table, $c)) return $c;
            }
            return $default;
        };

        $rows = collect();

        /* ======== 1) Coba sumber dari PAYMENTS ======== */
        if (\Illuminate\Support\Facades\Schema::hasTable('payments')) {
            $amount = $pick('payments', ['amount', 'total', 'value']);
            $method = $pick('payments', ['method', 'payment_method', 'type', 'channel']);
            $ptime  = $pick('payments', ['paid_at', 'created_at', 'updated_at']);
            $txfk   = $pick('payments', ['transaction_id', 'transactions_id']);

            if ($amount && $method) {
                $q = \Illuminate\Support\Facades\DB::table('payments');

                // filter "hari ini"
                if ($ptime) {
                    $q->whereBetween($ptime, [$start, $end]);
                } elseif ($txfk && \Illuminate\Support\Facades\Schema::hasTable('transactions')) {
                    // kalau payments nggak punya kolom waktu, ikut paid_at transaksi
                    $q->leftJoin('transactions', "transactions.id", "=", "payments.$txfk");
                    if (\Illuminate\Support\Facades\Schema::hasColumn('transactions', 'paid_at')) {
                        $q->whereBetween('transactions.paid_at', [$start, $end]);
                    }
                }

                $q->selectRaw("$method as m, SUM($amount) as v")
                    ->groupBy('m')
                    ->orderByDesc(\Illuminate\Support\Facades\DB::raw('SUM(' . $amount . ')'));

                $rows = collect($q->get());
            }
        }

        /* ======== 2) Fallback dari TRANSACTIONS ======== */
        if ($rows->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('transactions')) {
            $amount = $pick('transactions', ['total', 'grand_total', 'total_amount', 'amount']);
            $method = $pick('transactions', ['payment_method', 'method', 'channel', 'type']);
            $ttime  = $pick('transactions', ['paid_at', 'created_at', 'updated_at']);

            if ($amount && $method) {
                $q = \Illuminate\Support\Facades\DB::table('transactions')
                    ->selectRaw("$method as m, SUM($amount) as v");

                if ($ttime) $q->whereBetween($ttime, [$start, $end]);

                $q->groupBy('m')->orderByDesc(\Illuminate\Support\Facades\DB::raw('SUM(' . $amount . ')'));
                $rows = collect($q->get());
            }
        }

        // Normalisasi label agar rapi di donut
        $map = [
            'cash' => 'Cash',
            'tunai' => 'Cash',
            'qris' => 'QRIS',
            'ewallet' => 'E-Wallet',
            'e-wallet' => 'E-Wallet',
            'ovo' => 'E-Wallet',
            'gopay' => 'E-Wallet',
            'dana' => 'E-Wallet',
            'bank_transfer' => 'Transfer Bank',
            'transfer' => 'Transfer Bank',
            'tf' => 'Transfer Bank',
            'card' => 'Kartu',
            'kartu' => 'Kartu',
            'debit' => 'Kartu',
            'credit' => 'Kartu',
        ];

        $labels = [];
        $series = [];
        $total  = 0.0;

        foreach ($rows as $r) {
            $raw = trim((string)($r->m ?? ''));
            $key = strtolower(str_replace(' ', '_', $raw));
            $label = $map[$key] ?? ($raw !== '' ? ucwords(str_replace(['_', '-'], ' ', $raw)) : 'Lainnya');

            $val = (float)($r->v ?? 0);
            if ($val <= 0) continue;

            $labels[] = $label;
            $series[] = $val;
            $total   += $val;
        }

        return response()->json([
            'labels' => $labels,
            'series' => $series,
            'total'  => $total,
        ]);
    }

    /** Grid: transaksi terakhir (10) → array of rows */
    public function lastTransactions(Request $r)
    {
        $mcol = $this->methodColumn();

        $rows = DB::table('transactions as t')
            ->leftJoin('orders as o', 'o.id', '=', 't.order_id')
            ->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id')
            ->leftJoin('users as u', 'u.id', '=', 't.cashier_id') // kalau ada kolom cashier_id
            ->selectRaw('t.id, t.total, t.paid_at, t.' . $mcol . ' as method, o.order_no, tb.code as table_code, u.name as cashier')
            ->orderByDesc('t.paid_at')
            ->limit(10)->get()
            ->map(function ($r) {
                return [
                    'id'         => $r->id,
                    'order_no'   => $r->order_no ?? ('#' . $r->id),
                    'table_code' => $r->table_code ?? '—',
                    'method'     => strtoupper($r->method ?? '—'),
                    'total'      => (float) $r->total,
                    'paid_at'    => (string) $r->paid_at,
                    'cashier'    => $r->cashier ?? null,
                ];
            });

        return response()->json($rows);
    }

    /** Bar: Top 5 menu terjual (HARI INI) → { labels, qty, rev } */
    public function topMenusToday(Request $r)
    {
        $from = Carbon::today();

        $rows = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('transactions as t', 't.order_id', '=', 'o.id')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->where('t.paid_at', '>=', $from)
            ->groupBy('oi.menu_id', 'm.name')
            ->selectRaw('COALESCE(m.name, CONCAT("Menu #", oi.menu_id)) as name, SUM(oi.qty) as qty, SUM(oi.qty*oi.price) as rev')
            ->orderByDesc('qty')->limit(5)->get();

        return response()->json([
            'labels' => $rows->pluck('name'),
            'qty'    => $rows->pluck('qty')->map(fn($v) => (int) $v),
            'rev'    => $rows->pluck('rev')->map(fn($v) => (float) $v),
        ]);
    }

    /** Bar: Pendapatan per kategori (HARI INI) → { labels, series } */
    public function categoryBarToday(Request $r)
    {
        $from = Carbon::today();

        $rows = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('transactions as t', 't.order_id', '=', 'o.id')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->where('t.paid_at', '>=', $from)
            ->groupBy('m.category')
            ->selectRaw('COALESCE(m.category,"Lainnya") as cat, SUM(oi.qty*oi.price) as rev')
            ->orderByDesc('rev')->get();

        return response()->json([
            'labels' => $rows->pluck('cat'),
            'series' => $rows->pluck('rev')->map(fn($v) => (float) $v),
        ]);
    }

    /**
     * Global search (orders + transactions untuk kasir)
     * GET /pos/search?q=...
     */
    public function search(Request $request)
    {
        $kw = trim((string) $request->query('q', ''));

        // Validasi minimal 2 karakter
        if (mb_strlen($kw) < 2) {
            return response()->json([
                'orders' => [],
                'transactions' => []
            ]);
        }

        try {
            // Orders → link ke POS detail order
            $orders = Order::query()
                ->with('table:id,code')
                ->where(function ($q) use ($kw) {
                    $q->where('order_no', 'like', "%{$kw}%")
                        ->orWhere('id', 'like', "%{$kw}%")
                        ->orWhereHas('table', fn($t) => $t->where('code', 'like', "%{$kw}%"));
                })
                ->latest('id')
                ->limit(8)
                ->get()
                ->map(function ($o) {
                    return [
                        'id'         => $o->id,
                        'order_no'   => $o->order_no ?? ('#' . $o->id),
                        'table_code' => $o->table?->code ?? '—',
                        'status'     => $o->status ?? 'draft',
                        'url'        => route('pos.orders.show', $o->id),
                    ];
                });

            // Transactions → link ke struk HTML POS
            $mcol = $this->methodColumn();
            $tx = DB::table('transactions as t')
                ->leftJoin('orders as o', 'o.id', '=', 't.order_id')
                ->selectRaw("t.id, t.total, t.paid_at, t.$mcol as method, o.order_no")
                ->where(function ($q) use ($kw) {
                    $q->where('t.id', 'like', "%{$kw}%")
                        ->orWhere('o.order_no', 'like', "%{$kw}%");
                })
                ->orderByDesc('t.paid_at')
                ->limit(8)
                ->get()
                ->map(function ($r) {
                    $paidAt = $r->paid_at
                        ? Carbon::parse($r->paid_at)->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB'
                        : '—';

                    return [
                        'id'        => $r->id,
                        'no'        => 'TRX-' . $r->id,
                        'paid_at'   => $paidAt,
                        'method'    => strtoupper($r->method ?? '—'),
                        'total_fmt' => 'Rp ' . number_format((float) $r->total, 0, ',', '.'),
                        'url'       => route('pos.transactions.receipt.html', $r->id),
                    ];
                });

            return response()->json([
                'orders' => $orders,
                'transactions' => $tx
            ]);
        } catch (\Exception $e) {
            \Log::error('POS Search Error: ' . $e->getMessage());
            return response()->json([
                'orders' => [],
                'transactions' => [],
                'error' => 'Terjadi kesalahan saat mencari data'
            ], 500);
        }
    }

    public function cashDrawerSummary(Request $r)
    {
        try {
            $today = Carbon::today();
            $mcol  = $this->methodColumn();

            $rows = DB::table('transactions')
                ->whereDate('paid_at', $today)
                ->selectRaw("$mcol as m, COUNT(*) as cnt, SUM(total) as amt")
                ->groupBy('m')->get();

            // Normalisasi label metode
            $norm = fn($v) => match (strtolower((string) $v)) {
                'cash', 'tunai' => 'CASH',
                'qris'          => 'QRIS',
                'card', 'debit', 'credit', 'kartu' => 'CARD',
                'transfer', 'tf' => 'TRANSFER',
                default         => 'OTHER',
            };

            $agg = [];
            foreach ($rows as $r) {
                $k = $norm($r->m);
                if (!isset($agg[$k])) {
                    $agg[$k] = ['cnt' => 0, 'amt' => 0.0];
                }
                $agg[$k]['cnt'] += (int) $r->cnt;
                $agg[$k]['amt'] += (float) $r->amt;
            }

            return response()->json($agg);
        } catch (\Exception $e) {
            \Log::error('Cash Drawer Summary Error: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }

    public function categoryRevenueSplit(Request $r)
    {
        try {
            $from = Carbon::today();

            $rows = DB::table('order_items as oi')
                ->join('orders as o', 'o.id', '=', 'oi.order_id')
                ->join('transactions as t', 't.order_id', '=', 'o.id')
                ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
                ->where('t.paid_at', '>=', $from)
                ->groupBy('m.category')
                ->selectRaw('COALESCE(m.category,"Lainnya") as cat, SUM(oi.qty*oi.price) as rev')
                ->orderByDesc('rev')
                ->get();

            return response()->json([
                'labels' => $rows->pluck('cat'),
                'series' => $rows->pluck('rev')->map(fn($v) => (float) $v),
                'total'  => (float) $rows->sum('rev'),
            ]);
        } catch (\Exception $e) {
            \Log::error('Category Revenue Split Error: ' . $e->getMessage());
            return response()->json([
                'labels' => [],
                'series' => [],
                'total'  => 0
            ], 500);
        }
    }
}
