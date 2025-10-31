<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FinanceController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    /** Helpers */
    private function dateRange(Request $r): array
    {
        $from = (string) $r->query('date_from', now(self::TZ)->startOfMonth()->toDateString());
        $to   = (string) $r->query('date_to',   now(self::TZ)->toDateString());
        return [$from, $to];
    }

    private function paymentsFK(): string
    {
        // dukung payments.transaction_id (fix) atau payments.transactions_id (lama)
        if (Schema::hasTable('payments')) {
            if (Schema::hasColumn('payments','transaction_id')) return 'transaction_id';
            if (Schema::hasColumn('payments','transactions_id')) return 'transactions_id';
        }
        return 'transaction_id';
    }

    private function methodLabels(): array
    {
        // gabungkan semua kemungkinan kode
        return [
            // dari Transaction::PAYMENT_METHODS
            'cash'          => 'Cash',
            'qris'          => 'QRIS',
            'ewallet'       => 'E-Wallet',
            'bank_transfer' => 'Transfer Bank',
            // dari payments enum (kalau pakai 'transfer')
            'transfer'      => 'Transfer Bank',
        ];
    }

    /** INDEX: Ringkasan + metode + top menu */
    public function index(Request $r)
    {
        [$from, $to] = $this->dateRange($r);
        $labels = $this->methodLabels();
        $dateFrom = (string) $r->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo   = (string) $r->query('date_to',   now()->toDateString());

        // ---- KPI dari transactions ----
        $trxQ = DB::table('transactions as t')
            ->when($from !== '', fn($q) => $q->whereDate('t.paid_at','>=',$from))
            ->when($to   !== '', fn($q) => $q->whereDate('t.paid_at','<=',$to));

        $kpi = $trxQ->clone()
            ->selectRaw('COUNT(*) as trx_count')
            ->selectRaw('COALESCE(SUM(t.total),0) as omzet')
            ->selectRaw('COALESCE(SUM(t.subtotal),0) as subtotal')
            ->selectRaw('COALESCE(SUM(t.discount),0) as discount')
            ->selectRaw('COALESCE(SUM(t.tax),0) as tax')
            ->selectRaw('COALESCE(SUM(t.service_charge),0) as service_charge')
            ->selectRaw('COALESCE(SUM(t.gratuity),0) as gratuity')
            ->first();

        $aov = ($kpi->trx_count ?? 0) > 0 ? ($kpi->omzet / $kpi->trx_count) : 0;

        // ---- Breakdown metode pembayaran ----
        $methods = [];
        if (Schema::hasTable('payments')) {
            $fk = $this->paymentsFK();
            $methods = DB::table('payments as p')
                ->join('transactions as t','t.id','=','p.'.$fk)
                ->when($from !== '', fn($q)=>$q->whereDate('t.paid_at','>=',$from))
                ->when($to   !== '', fn($q)=>$q->whereDate('t.paid_at','<=',$to))
                ->select('p.method', DB::raw('COUNT(p.id) as cnt'), DB::raw('COALESCE(SUM(p.amount),0) as amount'))
                ->groupBy('p.method')
                ->orderBy('amount','desc')
                ->get()
                ->map(function($x) use ($labels){
                    $code = (string)$x->method;
                    $x->label = $labels[$code] ?? strtoupper($code);
                    return $x;
                });
        } else {
            // fallback: gunakan kolom transactions.payment_method
            if (Schema::hasColumn('transactions','payment_method')) {
                $methods = $trxQ->clone()
                    ->whereNotNull('t.payment_method')
                    ->select('t.payment_method as method', DB::raw('COUNT(t.id) as cnt'), DB::raw('COALESCE(SUM(t.total),0) as amount'))
                    ->groupBy('t.payment_method')
                    ->orderBy('amount','desc')
                    ->get()
                    ->map(function($x) use ($labels){
                        $code = (string)$x->method;
                        $x->label = $labels[$code] ?? strtoupper($code);
                        return $x;
                    });
            }
        }

        // ---- Top menu by revenue ----
        $topMenus = DB::table('order_items as oi')
            ->join('orders as o','o.id','=','oi.order_id')
            ->join('transactions as t','t.order_id','=','o.id')
            ->leftJoin('menus as m','m.id','=','oi.menu_id')
            ->when($from !== '', fn($q)=>$q->whereDate('t.paid_at','>=',$from))
            ->when($to   !== '', fn($q)=>$q->whereDate('t.paid_at','<=',$to))
            ->select(
                DB::raw('COALESCE(m.name, CONCAT("Menu #", oi.menu_id)) as menu_name'),
                DB::raw('SUM(oi.qty) as qty_sold'),
                DB::raw('SUM(oi.qty * oi.price) as revenue')
            )
            ->groupBy('menu_name')
            ->orderBy('revenue','desc')
            ->limit(10)
            ->get();

        // ---- Daily series (untuk tabel) ----
        $daily = DB::table('transactions as t')
            ->when($from !== '', fn($q)=>$q->whereDate('t.paid_at','>=',$from))
            ->when($to   !== '', fn($q)=>$q->whereDate('t.paid_at','<=',$to))
            ->selectRaw('DATE(t.paid_at) as d')
            ->selectRaw('COUNT(*) as trx')
            ->selectRaw('COALESCE(SUM(t.total),0) as omzet')
            ->groupBy('d')
            ->orderBy('d','asc')
            ->get();

        $topMenus = $this->queryTopMenus($dateFrom, $dateTo, 5);

        return view('admin.finance.index', compact('dateFrom', 'dateTo', 'topMenus'), [
            'from'     => $from,
            'to'       => $to,
            'kpi'      => $kpi,
            'aov'      => $aov,
            'methods'  => $methods,
            'topMenus' => $topMenus,
            'daily'    => $daily,
        ]);
    }

    private function queryTopMenus(string $dateFrom, string $dateTo, int $limit = 5)
    {
        // Basis: order_items + orders (+ transactions bila ada kolom paid_at)
        $q = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id');

        if (Schema::hasTable('transactions')) {
            // Filter pakai paid_at kalau tersedia (lebih akurat)
            $hasPaidAt = Schema::hasColumn('transactions', 'paid_at');
            if ($hasPaidAt) {
                $q->join('transactions as t', 't.order_id', '=', 'o.id')
                  ->whereBetween('t.paid_at', [$dateFrom.' 00:00:00', $dateTo.' 23:59:59']);
            } else {
                $q->whereBetween('o.created_at', [$dateFrom.' 00:00:00', $dateTo.' 23:59:59']);
            }
        } else {
            $q->whereBetween('o.created_at', [$dateFrom.' 00:00:00', $dateTo.' 23:59:59']);
        }

        if (Schema::hasTable('menus')) {
            $q->join('menus as m', 'm.id', '=', 'oi.menu_id')
              ->select(
                  'm.id',
                  'm.name',
                  DB::raw('SUM(oi.qty) as sold_qty'),
                  DB::raw('SUM(oi.qty * oi.price) as revenue')
              )
              ->groupBy('m.id', 'm.name');
        } else {
            // fallback kalau tabel menus belum ada
            $q->select(
                'oi.menu_id as id',
                DB::raw("CONCAT('Menu #', oi.menu_id) as name"),
                DB::raw('SUM(oi.qty) as sold_qty'),
                DB::raw('SUM(oi.qty * oi.price) as revenue')
            )
            ->groupBy('oi.menu_id');
        }

        return $q->orderByDesc('sold_qty')
                 ->limit($limit)   // ← inilah kuncinya
                 ->get();
    }

    /** PRINT versi ringkas */
    public function print(Request $r)
    {
        // pakai index() data yang sama
        [$from, $to] = $this->dateRange($r);

        // clone logic ringkas: (biar singkat, panggil index lalu ambil variabelnya)
        $resp = $this->index($r);
        $vars = $resp->getData(); // ['from','to','kpi','aov','methods','topMenus','daily']

        return view('admin.finance.print', [
            'from'     => $vars['from'],
            'to'       => $vars['to'],
            'kpi'      => $vars['kpi'],
            'aov'      => $vars['aov'],
            'methods'  => $vars['methods'],
            'topMenus' => $vars['topMenus'],
            'daily'    => $vars['daily'],
            'printedAt'=> now(self::TZ),
        ]);
    }
}
