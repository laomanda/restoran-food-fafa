<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class OrderController extends Controller
{
    /** Kolom waktu order (fallback aman) */
    private function orderedAtColumn(): string
    {
        return Schema::hasColumn('orders', 'ordered_at') ? 'ordered_at' : 'created_at';
    }

    /** Kolom metode bayar di transactions (agar label konsisten) */
    private function methodColumn(): string
    {
        if (Schema::hasColumn('transactions', 'method')) return 'method';
        if (Schema::hasColumn('transactions', 'payment_method')) return 'payment_method';
        return 'method';
    }

    /** Ekspresi nominal transaksi yang tersedia (grand_total → total → amount → 0) */
    private function txAmountExpr(string $alias = 't'): string
    {
        foreach (['grand_total', 'total', 'amount'] as $col) {
            if (Schema::hasColumn('transactions', $col)) {
                return "$alias.$col";
            }
        }
        return '0';
    }

    /**
     * GET /pos/orders
     */
    public function index(Request $r)
    {
        $orderedCol = $this->orderedAtColumn();
        $sumExpr    = $this->txAmountExpr('t'); // << fix utama

        $kw     = trim((string) $r->query('q', ''));
        $status = (string) $r->query('status', 'all');
        $from   = $r->query('from');
        $to     = $r->query('to');
        $per    = max(10, min(100, (int) $r->query('per', 20)));

        $q = DB::table('orders as o')
            ->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id')
            ->leftJoin('transactions as t', 't.order_id', '=', 'o.id')
            ->selectRaw("
                o.id,
                o.order_no,
                o.status,
                o.$orderedCol as ordered_at,
                tb.code as table_code,
                COUNT(t.id)                          as tx_count,
                SUM(COALESCE($sumExpr, 0))           as paid_total,
                MAX(t.paid_at)                       as last_paid_at
            ")
            ->groupBy('o.id', 'o.order_no', 'o.status', "o.$orderedCol", 'tb.code');

        // Filter status
        if ($status && $status !== 'all') {
            if (in_array($status, ['unpaid', 'paid'], true)) {
                $status === 'unpaid'
                    ? $q->havingRaw('COUNT(t.id) = 0')
                    : $q->havingRaw('COUNT(t.id) > 0');
            } else {
                $q->where('o.status', $status);
            }
        }

        // Filter tanggal
        if ($from) $q->whereDate("o.$orderedCol", '>=', Carbon::parse($from)->toDateString());
        if ($to)   $q->whereDate("o.$orderedCol", '<=', Carbon::parse($to)->toDateString());

        // Pencarian
        if (mb_strlen($kw) >= 2) {
            $q->where(function ($qq) use ($kw) {
                $qq->where('o.order_no', 'like', "%{$kw}%")
                   ->orWhere('tb.code', 'like', "%{$kw}%");

                if (Schema::hasTable('customers') && Schema::hasColumn('orders', 'customer_id')) {
                    $qq->orWhereExists(function ($sub) use ($kw) {
                        $sub->from('customers as c')
                            ->whereColumn('c.id', 'o.customer_id')
                            ->where(fn($w) =>
                                $w->where('c.name', 'like', "%{$kw}%")
                                  ->orWhere('c.phone', 'like', "%{$kw}%")
                            );
                    });
                }
            });
        }

        $orders = $q->orderByDesc('o.id')->paginate($per)->appends($r->query());

        // KPI ringkas (aman untuk ONLY_FULL_GROUP_BY)
        $summary = [
            'count_all'    => (int) DB::table('orders')->count(),
            'count_unpaid' => (int) DB::table('orders as o')->leftJoin('transactions as t','t.order_id','=','o.id')->whereNull('t.id')->count(),
            'count_today'  => (int) DB::table('orders')->whereDate($orderedCol, now()->toDateString())->count(),
        ];

        return view('pos.orders.index', compact('orders', 'summary', 'status', 'kw', 'from', 'to', 'per'));
    }

    /**
     * GET /pos/orders/{order}
     */
    public function show($orderId)
    {
        $orderedCol = $this->orderedAtColumn();
        $amountExpr = $this->txAmountExpr('t'); // << pakai kolom yang ada

        $order = DB::table('orders as o')
            ->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id')
            ->leftJoin('users as w', 'w.id', '=', 'o.waiter_id')
            ->selectRaw("
                o.id,
                o.order_no,
                o.status,
                o.$orderedCol as ordered_at,
                tb.code as table_code,
                tb.name as table_name,
                w.name  as waiter_name
            ")
            ->where('o.id', $orderId)
            ->first();
        abort_if(!$order, 404);

        // Items (support modifier_total jika ada)
        $itemSelect = ['oi.id', 'oi.menu_id', 'oi.qty', 'oi.price', 'oi.note'];
        if (Schema::hasColumn('order_items', 'modifier_total')) $itemSelect[] = 'oi.modifier_total';

        $items = DB::table('order_items as oi')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->select(array_merge($itemSelect, [DB::raw('COALESCE(m.name, CONCAT("Menu #", oi.menu_id)) as menu_name')]))
            ->where('oi.order_id', $orderId)
            ->orderBy('oi.id')
            ->get();

        $subtotal = $items->reduce(function ($s, $it) {
            $mod = property_exists($it, 'modifier_total') ? (float)$it->modifier_total : 0;
            return $s + ($it->qty * $it->price) + $mod;
        }, 0.0);

        $discount = 0.0;
        $promos = collect();
        if (Schema::hasTable('promo_usages')) {
            $promos = DB::table('promo_usages as u')
                ->leftJoin('promos as p', 'p.id', '=', 'u.promo_id')
                ->selectRaw('u.id, u.discount_amount, p.code, p.name, p.type, p.value')
                ->where('u.order_id', $orderId)
                ->orderByDesc('u.id')
                ->get();
            $discount = (float) $promos->sum('discount_amount');
        }
        $grand = max(0, $subtotal - $discount);

        $mcol = $this->methodColumn();
        $transactions = DB::table('transactions as t')
            ->selectRaw("t.id, COALESCE($amountExpr,0) as total, t.paid_at, t.$mcol as method, t.cashier_id")
            ->where('t.order_id', $orderId)
            ->orderBy('t.paid_at')
            ->get();

        $paidTotal = (float) $transactions->sum('total');
        $isPaid    = $paidTotal >= $grand && $grand > 0;

        return view('pos.orders.show', compact('order', 'items', 'subtotal', 'promos', 'discount', 'grand', 'transactions', 'paidTotal', 'isPaid'));
    }

    /**
     * GET /pos/orders/{order}/summary
     */
    public function summary($orderId)
    {
        $orderedCol = $this->orderedAtColumn();

        $order = DB::table('orders as o')
            ->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id')
            ->leftJoin('users as w', 'w.id', '=', 'o.waiter_id')
            ->selectRaw("
                o.id,
                o.order_no,
                o.status,
                o.$orderedCol as ordered_at,
                tb.code as table_code,
                w.name as waiter_name
            ")
            ->where('o.id', $orderId)
            ->first();
        abort_if(!$order, 404);

        $itemSelect = ['oi.qty', 'oi.price'];
        if (Schema::hasColumn('order_items', 'modifier_total')) $itemSelect[] = 'oi.modifier_total';

        $items = DB::table('order_items as oi')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->select(array_merge($itemSelect, [DB::raw('COALESCE(m.name, CONCAT("Menu #", oi.menu_id)) as menu_name')]))
            ->where('oi.order_id', $orderId)
            ->orderBy('oi.id')
            ->get();

        $subtotal = $items->reduce(function ($s, $it) {
            $mod = property_exists($it, 'modifier_total') ? (float)$it->modifier_total : 0;
            return $s + ($it->qty * $it->price) + $mod;
        }, 0.0);

        $discount = 0.0;
        if (Schema::hasTable('promo_usages') && Schema::hasColumn('promo_usages', 'discount_amount')) {
            $discount = (float) DB::table('promo_usages')->where('order_id', $orderId)->sum('discount_amount');
        }

        $grand = max(0, $subtotal - $discount);

        return view('pos.orders.summary', compact('order', 'items', 'subtotal', 'discount', 'grand'));
    }

    /**
     * GET /pos/orders/{order}/summary-print
     */
    public function summaryPrint($orderId)
    {
        $orderedCol = $this->orderedAtColumn();

        $order = DB::table('orders as o')
            ->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id')
            ->leftJoin('users as w', 'w.id', '=', 'o.waiter_id')
            ->selectRaw("
                o.id,
                o.order_no,
                o.status,
                o.$orderedCol as ordered_at,
                tb.code as table_code,
                w.name as waiter_name
            ")
            ->where('o.id', $orderId)
            ->first();
        abort_if(!$order, 404);

        $itemSelect = ['oi.qty', 'oi.price'];
        if (Schema::hasColumn('order_items', 'modifier_total')) $itemSelect[] = 'oi.modifier_total';

        $items = DB::table('order_items as oi')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->select(array_merge($itemSelect, [DB::raw('COALESCE(m.name, CONCAT("Menu #", oi.menu_id)) as menu_name')]))
            ->where('oi.order_id', $orderId)
            ->orderBy('oi.id')
            ->get();

        $subtotal = $items->reduce(function ($s, $it) {
            $mod = property_exists($it, 'modifier_total') ? (float)$it->modifier_total : 0;
            return $s + ($it->qty * $it->price) + $mod;
        }, 0.0);

        $discount = 0.0;
        if (Schema::hasTable('promo_usages') && Schema::hasColumn('promo_usages', 'discount_amount')) {
            $discount = (float) DB::table('promo_usages')->where('order_id', $orderId)->sum('discount_amount');
        }

        $grand = max(0, $subtotal - $discount);

        return view('pos.orders.summary-print', compact('order', 'items', 'subtotal', 'discount', 'grand'));
    }

    /**
     * PATCH /pos/orders/{order}/status
     */
    public function setStatus(Request $r, int $orderId)
    {
        $status = (string) $r->validate([
            'status' => 'required|string|max:20',
        ])['status'];

        $allowed = ['draft','in_progress','ready','served','paid','cancelled','void'];
        if (!in_array($status, $allowed, true)) {
            return back()->with('error', 'Status tidak diizinkan.');
        }

        DB::table('orders')->where('id', $orderId)->update([
            'status'     => $status,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status order diperbarui.');
    }
}
