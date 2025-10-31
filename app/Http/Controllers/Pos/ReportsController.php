<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class ReportsController extends Controller
{
    private function dateColumn(): string
    {
        return Schema::hasColumn('transactions','paid_at') ? 'paid_at' : 'created_at';
    }

    private function methodColumn(): string
    {
        if (Schema::hasColumn('transactions','payment_method')) return 'payment_method';
        if (Schema::hasColumn('transactions','method')) return 'method';
        return 'payment_method';
    }

    private function cashierEnabled(): bool
    {
        return Schema::hasColumn('transactions', 'cashier_id');
    }

    /**
     * Ekspresi total yang aman (grand_total kalau ada, kalau tidak pakai total).
     * $alias contoh: 't' atau '' (tanpa alias untuk tabel langsung).
     */
    private function totalExpr(string $alias = ''): string
    {
        $prefix = $alias ? rtrim($alias, '.') . '.' : '';
        if (Schema::hasColumn('transactions', 'grand_total')) {
            return "COALESCE({$prefix}grand_total, {$prefix}total, 0)";
        }
        return Schema::hasColumn('transactions', 'total')
            ? "COALESCE({$prefix}total, 0)"
            : "0";
    }

    private function range(Request $r): array
    {
        $from = $r->query('from');
        $to   = $r->query('to');

        if (!$from && !$to) {
            $start = Carbon::today()->startOfDay();
            $end   = Carbon::today()->endOfDay();
        } else {
            $start = Carbon::parse($from ?: Carbon::today())->startOfDay();
            $end   = Carbon::parse($to   ?: $from ?: Carbon::today())->endOfDay();
        }
        return [$start, $end];
    }

    public function index(Request $r)
    {
        [$start, $end] = $this->range($r);
        $dateCol = $this->dateColumn();
        $mcol    = $this->methodColumn();
        $tot     = $this->totalExpr('t');

        // Filters
        $filters = [
            'q'      => $r->query('q', ''),
            'from'   => $start->toDateString(),
            'to'     => $end->toDateString(),
            'method' => $r->query('method', ''),
        ];

        $q = DB::table('transactions as t')
            ->leftJoin('orders as o','o.id','=','t.order_id')
            ->leftJoin('tables as tb','tb.id','=','o.table_id')
            ->whereBetween("t.$dateCol", [$start, $end]);

        // Apply search filter
        if ($filters['q']) {
            $q->where(function($query) use ($filters) {
                $query->where('o.order_no', 'like', "%{$filters['q']}%")
                      ->orWhere('tb.code', 'like', "%{$filters['q']}%");
            });
        }

        // Apply method filter
        if ($filters['method']) {
            $q->where("t.$mcol", $filters['method']);
        }

        if ($this->cashierEnabled()) {
            $q->leftJoin('users as u','u.id','=','t.cashier_id')
              ->selectRaw("t.id, $tot as total, t.$dateCol as paid_at, t.$mcol as method, o.order_no, tb.code as table_code, u.name as cashier");

            // Apply cashier search
            if ($filters['q']) {
                $q->orWhere('u.name', 'like', "%{$filters['q']}%");
            }
        } else {
            $q->selectRaw("t.id, $tot as total, t.$dateCol as paid_at, t.$mcol as method, o.order_no, tb.code as table_code, NULL as cashier");
        }

        $rows = $q->orderBy("t.$dateCol", 'desc')->paginate(20)->withQueryString();

        // KPI Summary
        $allRows = DB::table('transactions as t')
            ->whereBetween("t.$dateCol", [$start, $end])
            ->selectRaw("$tot as total, t.$mcol as method")
            ->get();

        $kpi = [
            'total' => (float) $allRows->sum('total'),
            'count' => (int) $allRows->count(),
            'avg'   => $allRows->count() ? round($allRows->avg('total'), 2) : 0.0,
            'by_method' => DB::table('transactions')
                ->whereBetween($dateCol, [$start, $end])
                ->selectRaw($mcol . " as m, COUNT(*) as c, SUM(" . $this->totalExpr() . ") as amt")
                ->groupBy('m')
                ->orderByDesc('amt')
                ->get(),
        ];

        // Available payment methods
        $methods = DB::table('transactions')
            ->distinct()
            ->pluck($mcol)
            ->filter()
            ->sort()
            ->values();

        return view('pos.reports.index', compact('rows', 'filters', 'kpi', 'methods', 'start', 'end'));
    }

    public function print(Request $r)
    {
        [$start, $end] = $this->range($r);
        $dateCol = $this->dateColumn();
        $mcol    = $this->methodColumn();
        $tot     = $this->totalExpr('t');

        $q = DB::table('transactions as t')
            ->leftJoin('orders as o','o.id','=','t.order_id')
            ->leftJoin('tables as tb','tb.id','=','o.table_id')
            ->whereBetween("t.$dateCol", [$start, $end]);

        if ($this->cashierEnabled()) {
            $q->leftJoin('users as u','u.id','=','t.cashier_id')
              ->selectRaw("t.id, $tot as total, t.$dateCol as paid_at, t.$mcol as method, o.order_no, tb.code as table_code, u.name as cashier");
        } else {
            $q->selectRaw("t.id, $tot as total, t.$dateCol as paid_at, t.$mcol as method, o.order_no, tb.code as table_code, NULL as cashier");
        }

        $rows = $q->orderBy("t.$dateCol", 'asc')->get();

        $summary = [
            'count'      => (int) $rows->count(),
            'amount'     => (float) $rows->sum('total'),
            'avg_ticket' => $rows->count() ? round($rows->avg('total'), 2) : 0.0,
        ];

        $byMethod = DB::table('transactions')
            ->whereBetween($dateCol, [$start, $end])
            ->selectRaw($this->methodColumn() . " as method, COUNT(*) as c, SUM(" . $this->totalExpr() . ") as amt")
            ->groupBy('method')
            ->orderByDesc('amt')
            ->get();

        return view('pos.reports.print', compact('rows','summary','byMethod','start','end'));
    }

    public function revenueDaily(Request $r)
    {
        [$start, $end] = $this->range($r);
        $dateCol = $this->dateColumn();

        $rows = DB::table('transactions')
            ->whereBetween($dateCol, [$start, $end])
            ->selectRaw("DATE($dateCol) as d, SUM(" . $this->totalExpr() . ") as amt")
            ->groupBy('d')
            ->orderBy('d')
            ->get();

        $labels = [];
        $series = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $key = $d->toDateString();
            $labels[] = $key;
            $series[] = (float) ($rows->firstWhere('d', $key)->amt ?? 0);
        }

        return response()->json([
            'labels' => $labels,
            'series' => $series,
            'total'  => array_sum($series),
        ]);
    }

    public function paymentMix(Request $r)
    {
        [$start, $end] = $this->range($r);
        $dateCol = $this->dateColumn();

        $rows = DB::table('transactions')
            ->whereBetween($dateCol, [$start, $end])
            ->selectRaw($this->methodColumn() . " as m, COUNT(*) as c, SUM(" . $this->totalExpr() . ") as amt")
            ->groupBy('m')
            ->orderByDesc('amt')
            ->get();

        return response()->json([
            'labels' => $rows->pluck('m')->map(fn($v)=>strtoupper((string)$v ?: 'UNKNOWN')),
            'counts' => $rows->pluck('c')->map(fn($v)=>(int)$v),
            'series' => $rows->pluck('amt')->map(fn($v)=>(float)$v),
            'total'  => (float) $rows->sum('amt'),
        ]);
    }

    public function topMenus(Request $r)
    {
        [$start, $end] = $this->range($r);

        $rows = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('transactions as t', 't.order_id', '=', 'o.id')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->whereBetween('t.'.$this->dateColumn(), [$start, $end])
            ->groupBy('oi.menu_id','m.name')
            ->selectRaw('COALESCE(m.name, CONCAT("Menu #", oi.menu_id)) as name, SUM(oi.qty) as qty, SUM(oi.qty*oi.price + COALESCE(oi.modifier_total,0)) as rev')
            ->orderByDesc('qty')
            ->limit(8)
            ->get();

        return response()->json([
            'labels' => $rows->pluck('name'),
            'qty'    => $rows->pluck('qty')->map(fn($v)=>(int)$v),
            'rev'    => $rows->pluck('rev')->map(fn($v)=>(float)$v),
        ]);
    }

    public function categoryRevenue(Request $r)
    {
        [$start, $end] = $this->range($r);

        $rows = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('transactions as t', 't.order_id', '=', 'o.id')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->whereBetween('t.'.$this->dateColumn(), [$start, $end])
            ->groupBy('m.category')
            ->selectRaw('COALESCE(m.category,"Lainnya") as cat, SUM(oi.qty*oi.price + COALESCE(oi.modifier_total,0)) as rev')
            ->orderByDesc('rev')
            ->get();

        return response()->json([
            'labels' => $rows->pluck('cat'),
            'series' => $rows->pluck('rev')->map(fn($v)=>(float)$v),
        ]);
    }
}
