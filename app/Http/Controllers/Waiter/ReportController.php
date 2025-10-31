<?php

namespace App\Http\Controllers\Waiter;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    private function range(Request $r): array
    {
        // default: bulan ini
        $df = $r->query('date_from');
        $dt = $r->query('date_to');
        if (!$df && !$dt) {
            $from = now()->startOfMonth();
            $to   = now()->endOfDay();
        } else {
            $from = $df ? Carbon::parse($df)->startOfDay() : Carbon::now()->startOfMonth();
            $to   = $dt ? Carbon::parse($dt)->endOfDay()   : Carbon::now()->endOfDay();
        }
        return [$from, $to];
    }

    public function index(Request $r)
    {
        [$from, $to] = $this->range($r);
        $uid = auth()->id();

        // Gross (transactions.total), Orders, Items, AOV, Diskon, Gratuity
        $gross = (float) DB::table('transactions as t')
            ->join('orders as o','o.id','=','t.order_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('t.paid_at', [$from, $to])
            ->sum('t.total');

        $orders = (int) DB::table('orders')
            ->where('waiter_id',$uid)
            ->whereBetween(DB::raw('COALESCE(ordered_at, created_at)'), [$from, $to])
            ->count();

        $items = (int) DB::table('order_items as oi')
            ->join('orders as o','o.id','=','oi.order_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('o.created_at', [$from, $to])
            ->sum('oi.qty');

        $discount = (float) DB::table('promo_usages as pu')
            ->join('orders as o','o.id','=','pu.order_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('o.created_at', [$from, $to])
            ->sum('pu.discount_amount');

        $gratuity = (float) DB::table('transactions as t')
            ->join('orders as o','o.id','=','t.order_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('t.paid_at', [$from, $to])
            ->sum('t.gratuity');

        $aov = $orders ? round($gross / $orders) : 0;

        return view('waiter.reports.index', compact('from','to','gross','orders','items','discount','gratuity','aov'));
    }

    public function salesLine(Request $r)
    {
        [$from, $to] = $this->range($r);
        $uid = auth()->id();

        $rows = DB::table('transactions as t')
            ->join('orders as o','o.id','=','t.order_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('t.paid_at', [$from, $to])
            ->selectRaw('DATE(t.paid_at) d, SUM(t.total) amt')
            ->groupBy('d')->orderBy('d')
            ->get();

        return response()->json([
            'labels' => $rows->pluck('d'),
            'series' => $rows->pluck('amt')->map(fn($v)=>(float)$v),
        ]);
    }

    public function hourly(Request $r)
    {
        // kalau pengguna pilih satu hari → breakdown per jam
        [$from, $to] = $this->range($r);
        $uid = auth()->id();

        if ($from->toDateString() !== $to->toDateString()) {
            return response()->json(['labels'=>[], 'series'=>[]]);
        }

        $rows = DB::table('transactions as t')
            ->join('orders as o','o.id','=','t.order_id')
            ->where('o.waiter_id',$uid)
            ->whereDate('t.paid_at',$from->toDateString())
            ->selectRaw('HOUR(t.paid_at) h, SUM(t.total) amt')
            ->groupBy('h')->orderBy('h')->get();

        $labels = range(0,23);
        $series = [];
        foreach ($labels as $h) {
            $series[] = (float) ($rows->firstWhere('h',$h)->amt ?? 0);
        }
        return response()->json(['labels'=>$labels,'series'=>$series]);
    }

    public function paymentMethods(Request $r)
    {
        [$from, $to] = $this->range($r);
        $uid = auth()->id();

        $rows = DB::table('transactions as t')
            ->join('orders as o','o.id','=','t.order_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('t.paid_at', [$from, $to])
            ->selectRaw('LOWER(COALESCE(t.payment_method,"unknown")) as m, SUM(t.total) amt')
            ->groupBy('m')->orderBy('amt','desc')->get();

        return response()->json([
            'labels' => $rows->pluck('m')->map(fn($x)=>strtoupper($x)),
            'series' => $rows->pluck('amt')->map(fn($v)=>(float)$v),
        ]);
    }

    public function topMenus(Request $r)
    {
        [$from, $to] = $this->range($r);
        $uid = auth()->id();

        $rows = DB::table('order_items as oi')
            ->join('orders as o','o.id','=','oi.order_id')
            ->leftJoin('menus as m','m.id','=','oi.menu_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('o.created_at', [$from, $to])
            ->groupBy('oi.menu_id','m.name')
            ->selectRaw('COALESCE(m.name, CONCAT("Menu #", oi.menu_id)) as name, SUM(oi.qty) qty, SUM(oi.qty*oi.price) rev')
            ->orderByDesc('qty')->limit(10)->get();

        return response()->json([
            'labels' => $rows->pluck('name'),
            'qty'    => $rows->pluck('qty')->map(fn($v)=>(int)$v),
            'rev'    => $rows->pluck('rev')->map(fn($v)=>(float)$v),
        ]);
    }

    public function discounts(Request $r)
    {
        [$from, $to] = $this->range($r);
        $uid = auth()->id();

        $sum = (float) DB::table('promo_usages as pu')
            ->join('orders as o','o.id','=','pu.order_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('o.created_at', [$from, $to])
            ->sum('pu.discount_amount');

        $cnt = (int) DB::table('promo_usages as pu')
            ->join('orders as o','o.id','=','pu.order_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('o.created_at', [$from, $to])
            ->count();

        return response()->json(['total'=>$sum, 'count'=>$cnt]);
    }

    public function tables(Request $r)
    {
        [$from, $to] = $this->range($r);
        $uid = auth()->id();

        $rows = DB::table('orders as o')
            ->leftJoin('tables as t','t.id','=','o.table_id')
            ->leftJoin('transactions as tr','tr.order_id','=','o.id')
            ->where('o.waiter_id',$uid)
            ->whereBetween(DB::raw('COALESCE(o.ordered_at,o.created_at)'), [$from, $to])
            ->groupBy('o.table_id','t.code')
            ->selectRaw('COALESCE(t.code, CONCAT("#", o.table_id)) as table_code, COUNT(DISTINCT o.id) as orders, SUM(COALESCE(tr.total,0)) as rev')
            ->orderByDesc('orders')->limit(15)->get();

        return response()->json([
            'labels' => $rows->pluck('table_code'),
            'orders' => $rows->pluck('orders')->map(fn($v)=>(int)$v),
            'rev'    => $rows->pluck('rev')->map(fn($v)=>(float)$v),
        ]);
    }

    public function print(Request $r)
    {
        [$from, $to] = $this->range($r);
        $uid = auth()->id();

        $tx = DB::table('transactions as t')
            ->join('orders as o','o.id','=','t.order_id')
            ->leftJoin('tables as tb','tb.id','=','o.table_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('t.paid_at', [$from, $to])
            ->orderBy('t.paid_at','desc')
            ->selectRaw('t.id, t.paid_at, t.total, t.payment_method, t.discount, t.tax, t.service_charge, t.gratuity, o.order_no, COALESCE(tb.code, CONCAT("#",o.table_id)) as table_code')
            ->get();

        return view('waiter.reports.print', compact('from','to','tx'));
    }

    public function exportCsv(Request $r)
    {
        [$from, $to] = $this->range($r);
        $uid = auth()->id();

        $rows = DB::table('transactions as t')
            ->join('orders as o','o.id','=','t.order_id')
            ->leftJoin('tables as tb','tb.id','=','o.table_id')
            ->where('o.waiter_id',$uid)
            ->whereBetween('t.paid_at', [$from, $to])
            ->orderBy('t.paid_at','desc')
            ->selectRaw('DATE_FORMAT(t.paid_at,"%Y-%m-%d %H:%i:%s") as paid_at, o.order_no, COALESCE(tb.code, CONCAT("#",o.table_id)) as table_code, t.total, t.payment_method, t.discount, t.tax, t.service_charge, t.gratuity')
            ->get();

        $filename = 'waiter-report-'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['paid_at','order_no','table','total','payment_method','discount','tax','service_charge','gratuity']);
            foreach ($rows as $r) {
                fputcsv($out, [(string)$r->paid_at, (string)$r->order_no, (string)$r->table_code, (float)$r->total, (string)$r->payment_method, (float)$r->discount, (float)$r->tax, (float)$r->service_charge, (float)$r->gratuity]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
