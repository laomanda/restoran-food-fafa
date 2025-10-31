<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class ReportController extends Controller
{
    // Tambahkan helper ini di dalam class ReportController
    protected function oiRevenueExpr(): string
    {
        // qty
        $qty = \Illuminate\Support\Facades\Schema::hasColumn('order_items', 'qty')
            ? 'oi.qty' : '0';

        // harga (price atau unit_price)
        $price = \Illuminate\Support\Facades\Schema::hasColumn('order_items', 'price')
            ? 'oi.price'
            : (\Illuminate\Support\Facades\Schema::hasColumn('order_items', 'unit_price') ? 'oi.unit_price' : '0');

        // modifier_total opsional
        $modifier = \Illuminate\Support\Facades\Schema::hasColumn('order_items', 'modifier_total')
            ? ' + COALESCE(oi.modifier_total,0)'
            : '';

        // (qty * price) + modifier_total(if any)
        return "($qty * $price)$modifier";
    }


    protected function txDateCol(): string
    {
        return Schema::hasColumn('transactions', 'paid_at') ? 'paid_at' : 'created_at';
    }
    protected function txAmountExpr(?string $alias = null): string
    {
        $p = $alias ? "{$alias}." : '';
        $cols = [];
        foreach (['grand_total', 'total', 'amount', 'paid_amount'] as $c) {
            if (Schema::hasColumn('transactions', $c)) $cols[] = $p . $c;
        }
        return empty($cols) ? '0' : 'COALESCE(' . implode(',', $cols) . ',0)';
    }
    protected function methodColumn(): string
    {
        if (Schema::hasColumn('transactions', 'payment_method')) return 'payment_method';
        if (Schema::hasColumn('transactions', 'method')) return 'method';
        return 'payment_method';
    }
    protected function range(Request $r): array
    {
        $from = $r->query('from');
        $to = $r->query('to');
        $start = $from ? Carbon::parse($from)->startOfDay() : Carbon::today()->startOfDay();
        $end   = $to   ? Carbon::parse($to)->endOfDay()   : Carbon::today()->endOfDay();
        return [$start, $end];
    }

    /** Halaman laporan */
    public function sales(Request $r)
    {
        [$start, $end] = $this->range($r);
        return view('owner.reports.sales', compact('start', 'end'));
    }

    /** Cetak */
    public function print(Request $r)
    {
        [$start, $end] = $this->range($r);
        $dateCol = $this->txDateCol();
        $amount  = $this->txAmountExpr('t');
        $mcol    = $this->methodColumn();

        $rows = DB::table('transactions as t')
            ->leftJoin('orders as o', 'o.id', '=', 't.order_id')
            ->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id')
            ->leftJoin('users as u', 'u.id', '=', 't.cashier_id')
            ->whereBetween("t.$dateCol", [$start, $end])
            ->selectRaw("t.id, $amount as total, t.$dateCol as paid_at, t.$mcol as method, o.order_no, tb.code as table_code, u.name as cashier")
            ->orderBy("t.$dateCol", 'asc')
            ->get();

        $summary = [
            'count'      => (int)$rows->count(),
            'amount'     => (float)$rows->sum('total'),
            'avg_ticket' => $rows->count() ? round($rows->avg('total'), 2) : 0.0,
        ];

        $byMethod = DB::table('transactions')
            ->whereBetween($dateCol, [$start, $end])
            ->selectRaw($this->methodColumn() . ' as method, COUNT(*) as c, SUM(' . $this->txAmountExpr() . ') as amt')
            ->groupBy('method')->orderByDesc('amt')->get();

        return view('owner.reports.print', compact('rows', 'summary', 'byMethod', 'start', 'end'));
    }

    /* JSON FEEDS untuk halaman sales */
    public function revenueDaily(Request $r)
    {
        [$start, $end] = $this->range($r);
        $dateCol = $this->txDateCol();
        $amount  = $this->txAmountExpr();

        $rows = DB::table('transactions')
            ->whereBetween($dateCol, [$start, $end])
            ->selectRaw("DATE($dateCol) as d, SUM($amount) as amt")
            ->groupBy('d')->orderBy('d')->get();

        $labels = [];
        $series = [];
        $cur = $start->copy();
        while ($cur->lte($end)) {
            $d = $cur->toDateString();
            $labels[] = $cur->format('d M');
            $series[] = (float)($rows->firstWhere('d', $d)->amt ?? 0);
            $cur->addDay();
        }
        return response()->json(['labels' => $labels, 'series' => $series]);
    }

    public function paymentMix(Request $r)
    {
        [$start, $end] = $this->range($r);
        $dateCol = $this->txDateCol();
        $mcol    = $this->methodColumn();

        $rows = DB::table('transactions')
            ->whereBetween($dateCol, [$start, $end])
            ->selectRaw("$mcol as method, COUNT(*) as c, SUM(" . $this->txAmountExpr() . ") as amt")
            ->groupBy('method')->orderByDesc('amt')->get();

        return response()->json([
            'labels' => $rows->pluck('method')->map(fn($m) => strtoupper($m ?: 'UNKNOWN')),
            'series' => $rows->pluck('amt')->map(fn($v) => (float)$v),
            'count' => $rows->sum('c'),
            'total' => (float)$rows->sum('amt'),
        ]);
    }

    public function topMenus(Request $r)
    {
        [$start, $end] = $this->range($r);
        $dateCol = $this->txDateCol();
        $revExpr = $this->oiRevenueExpr();

        $rows = \Illuminate\Support\Facades\DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('transactions as t', 't.order_id', '=', 'o.id')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->whereBetween('t.' . $dateCol, [$start, $end])
            ->selectRaw('COALESCE(m.name, CONCAT("Menu #", oi.menu_id)) as name, SUM(oi.qty) as qty, SUM(' . $revExpr . ') as rev')
            // group by kolom aslinya (aman utk ONLY_FULL_GROUP_BY)
            ->groupBy('oi.menu_id', 'm.name')
            ->orderByDesc(\Illuminate\Support\Facades\DB::raw('SUM(oi.qty)'))
            ->limit(10)
            ->get();

        return response()->json([
            'labels' => $rows->pluck('name'),
            'qty'    => $rows->pluck('qty')->map(fn($v) => (int)$v),
            'rev'    => $rows->pluck('rev')->map(fn($v) => (float)$v),
        ]);
    }

    public function categoryRevenue(Request $r)
    {
        [$start, $end] = $this->range($r);
        $dateCol = $this->txDateCol();
        $revExpr = $this->oiRevenueExpr();

        $rows = \Illuminate\Support\Facades\DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('transactions as t', 't.order_id', '=', 'o.id')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->whereBetween('t.' . $dateCol, [$start, $end])
            ->selectRaw('COALESCE(m.category,"Lainnya") as cat, SUM(' . $revExpr . ') as rev')
            ->groupBy('cat')
            ->orderByDesc('rev')
            ->get();

        return response()->json([
            'labels' => $rows->pluck('cat'),
            'series' => $rows->pluck('rev')->map(fn($v) => (float)$v),
        ]);
    }
}
