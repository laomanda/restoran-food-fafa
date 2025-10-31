<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /* ========= Helpers anti-error kolom ========= */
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

    /* ============ Dashboard shell (KPI) ============ */
    public function index()
    {
        $dateCol   = $this->txDateCol();
        $amount    = DB::raw($this->txAmountExpr());
        $today     = Carbon::today();
        $yday      = (clone $today)->subDay();

        $todayAmt  = (float) DB::table('transactions')->whereDate($dateCol, $today)->sum($amount);
        $ydayAmt   = (float) DB::table('transactions')->whereDate($dateCol, $yday)->sum($amount);
        $growthPct = $ydayAmt > 0 ? round((($todayAmt - $ydayAmt) / $ydayAmt) * 100, 1) : null;

        $txCount   = (int) DB::table('transactions')->whereDate($dateCol, $today)->count();
        $avgTicket = $txCount > 0 ? round($todayAmt / $txCount, 2) : 0.0;

        // unpaid orders = orders tanpa transaksi
        $unpaidOrders = (int) DB::table('orders as o')
            ->leftJoin('transactions as t', 't.order_id', '=', 'o.id')
            ->whereNull('t.id')->count();

        $kpi = compact('todayAmt', 'ydayAmt', 'growthPct', 'txCount', 'avgTicket', 'unpaidOrders');

        return view('owner.dashboard', compact('kpi'));
    }

    /* ============ Feeds: JSON ============ */

    // /owner/dashboard/sales-line → last 14 days revenue
    public function salesLine()
    {
        $dateCol = $this->txDateCol();
        $amountExpr = $this->txAmountExpr();
        $start = Carbon::today()->subDays(13)->startOfDay();
        $rows = DB::table('transactions')
            ->where($dateCol, '>=', $start)
            ->selectRaw("DATE($dateCol) as d, SUM($amountExpr) as amt")
            ->groupBy('d')->orderBy('d')->get();

        $labels = [];
        $series = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i)->toDateString();
            $labels[] = Carbon::parse($d)->format('d M');
            $series[] = (float) ($rows->firstWhere('d', $d)->amt ?? 0);
        }
        return response()->json(['labels' => $labels, 'series' => $series]);
    }

    // /owner/dashboard/payment-pie → komposisi metode (hari ini)
    public function paymentPie()
    {
        $dateCol = $this->txDateCol();
        $mcol    = $this->methodColumn();
        $amountExpr = $this->txAmountExpr();

        $rows = DB::table('transactions')
            ->whereDate($dateCol, Carbon::today())
            ->selectRaw("$mcol as method, SUM($amountExpr) as amt")
            ->groupBy('method')->orderByDesc('amt')->get();

        return response()->json([
            'labels' => $rows->pluck('method')->map(fn($m) => strtoupper($m ?: 'UNKNOWN')),
            'series' => $rows->pluck('amt')->map(fn($v) => (float)$v),
        ]);
    }

    // /owner/dashboard/top-menu-bar → top 10 menu (7 hari)
    public function topMenuBar()
    {
        $dateCol = $this->txDateCol();
        $from = Carbon::today()->subDays(6)->startOfDay();
        $to   = Carbon::now()->endOfDay();

        $rows = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('transactions as t', 't.order_id', '=', 'o.id')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->whereBetween("t.$dateCol", [$from, $to])
            ->selectRaw('COALESCE(m.name, CONCAT("Menu #", oi.menu_id)) as name')
            ->selectRaw('SUM(oi.qty) as qty')
            ->selectRaw('SUM(oi.qty * oi.price + COALESCE(oi.modifier_total,0)) as rev')
            ->groupBy('oi.menu_id', 'm.name')
            ->orderByDesc('qty')
            ->limit(10)
            ->get();

        return response()->json([
            'labels' => $rows->pluck('name')->values(),
            'qty'    => $rows->pluck('qty')->map(fn($v) => (int)$v)->values(),
            'rev'    => $rows->pluck('rev')->map(fn($v) => (float)$v)->values(),
        ]);
    }

    // /owner/dashboard/category-stacked → revenue per category per hari (7 hari)
    public function categoryStacked()
    {
        $from = Carbon::today()->subDays(6)->startOfDay();
        $dateCol = $this->txDateCol();

        $rows = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('transactions as t', 't.order_id', '=', 'o.id')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->where('t.' . $dateCol, '>=', $from)
            ->selectRaw("DATE(t.$dateCol) as d, COALESCE(m.category,'Lainnya') as cat, SUM(oi.qty * oi.price + COALESCE(oi.modifier_total,0)) as rev")
            ->groupBy('d', 'cat')->orderBy('d')->get();

        // build axes
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i)->toDateString();
            $days[] = $d;
        }
        $cats = $rows->pluck('cat')->unique()->values();
        $labels = collect($days)->map(fn($d) => Carbon::parse($d)->format('d M'));

        $series = [];
        foreach ($cats as $c) {
            $data = [];
            foreach ($days as $d) {
                $data[] = (float) ($rows->firstWhere(fn($r) => $r->d === $d && $r->cat === $c)->rev ?? 0);
            }
            $series[] = ['name' => $c, 'data' => $data];
        }

        return response()->json(['labels' => $labels, 'series' => $series]);
    }

    // /owner/dashboard/hourly-heatmap → 7 hari terakhir: grid [hari x jam]
    public function hourlyHeatmap()
    {
        $from = Carbon::today()->subDays(6)->startOfDay();
        $dateCol = $this->txDateCol();
        $amountExpr = $this->txAmountExpr();

        $rows = DB::table('transactions')
            ->where($dateCol, '>=', $from)
            ->selectRaw("WEEKDAY($dateCol) as wd, HOUR($dateCol) as hh, SUM($amountExpr) as amt")
            ->groupBy('wd', 'hh')->get();

        $matrix = [];
        for ($wd = 0; $wd < 7; $wd++) {
            $row = [];
            for ($h = 0; $h < 24; $h++) {
                $row[] = (float) ($rows->firstWhere(fn($r) => $r->wd == $wd && $r->hh == $h)->amt ?? 0);
            }
            $matrix[] = $row;
        }
        return response()->json([
            'weekdays' => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
            'hours'    => range(0, 23),
            'matrix'   => $matrix,
        ]);
    }
}
