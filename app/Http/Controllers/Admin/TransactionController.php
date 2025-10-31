<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TransactionController extends Controller
{
    /* ==== Helpers ==== */
    private function columnMap(): array
    {
        $trx = 'transactions';
        return [
            'table'     => $trx,
            'amount'    => Schema::hasColumn($trx, 'total') ? 'total' : (Schema::hasColumn($trx, 'amount') ? 'amount' : null),
            'method'    => Schema::hasColumn($trx, 'method') ? 'method' : (Schema::hasColumn($trx, 'payment_method') ? 'payment_method' : null),
            'ref'       => Schema::hasColumn($trx, 'ref_no') ? 'ref_no' : null,
            'status'    => Schema::hasColumn($trx, 'status') ? 'status' : null,
            'paid_at'   => Schema::hasColumn($trx, 'paid_at') ? 'paid_at' : (Schema::hasColumn($trx, 'created_at') ? 'created_at' : null),
        ];
    }

    private function baseQuery(Request $r)
    {
        $map = $this->columnMap();
        abort_unless(Schema::hasTable($map['table']), 404, 'Tabel transactions tidak ditemukan.');

        $q        = trim((string)$r->query('q', ''));
        $dateFrom = (string)$r->query('date_from', '');
        $dateTo   = (string)$r->query('date_to', '');
        $methodQ  = (string)$r->query('method', '');
        $statusQ  = (string)$r->query('status', '');

        $builder = DB::table($map['table'] . ' as t')
            ->leftJoin('orders as o', 'o.id', '=', 't.order_id');

        if (Schema::hasTable('customers')) $builder->leftJoin('customers as c', 'c.id', '=', 'o.customer_id');
        if (Schema::hasTable('tables'))    $builder->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id');

        $builder->select([
            't.id',
            't.order_id',
            DB::raw($map['paid_at'] ? "t.{$map['paid_at']} as paid_at" : "t.created_at as paid_at"),
            DB::raw($map['amount']  ? "t.{$map['amount']} as amount"   : "0 as amount"),
            DB::raw($map['method']  ? "t.{$map['method']} as method"   : "NULL as method"),
            DB::raw($map['ref']     ? "t.{$map['ref']} as ref_no"      : "CONCAT('TRX-',t.id) as ref_no"),
            DB::raw($map['status']
                ? "t.{$map['status']} as status"
                : "CASE WHEN " . ($map['paid_at'] ? "t.{$map['paid_at']} IS NOT NULL" : "t.created_at IS NOT NULL") . " THEN 'paid' ELSE 'pending' END as status"),
            'o.created_at as order_time',
            Schema::hasTable('customers') ? 'c.name as customer_name' : DB::raw("NULL as customer_name"),
            Schema::hasTable('customers') ? 'c.phone as customer_phone' : DB::raw("NULL as customer_phone"),
            Schema::hasTable('tables')    ? 'tb.code as table_code' : DB::raw("NULL as table_code"),
        ]);

        if ($q !== '') {
            $builder->where(function ($w) use ($q, $map) {
                $w->where($map['ref'] ? "t.{$map['ref']}" : 't.id', 'like', "%$q%")
                    ->orWhere('o.id', 'like', "%$q%");
            });
        }
        if ($dateFrom !== '') $builder->whereDate($map['paid_at'] ?: 't.created_at', '>=', $dateFrom);
        if ($dateTo   !== '') $builder->whereDate($map['paid_at'] ?: 't.created_at', '<=', $dateTo);

        if ($map['method'] && $methodQ !== '') $builder->where("t.{$map['method']}", $methodQ);

        if ($statusQ !== '') {
            if ($map['status']) $builder->where("t.{$map['status']}", $statusQ);
            else {
                if ($statusQ === 'paid')    $builder->whereNotNull($map['paid_at'] ?: 't.created_at');
                if ($statusQ === 'pending') $builder->whereNull($map['paid_at'] ?: 't.created_at');
            }
        }

        return $builder;
    }

    /* ==== Pages ==== */
    public function index(Request $r)
    {
        $map     = $this->columnMap();
        $methods = $this->methodOptions();

        $q        = $r->query('q', '');
        $dateFrom = $r->query('date_from', '');
        $dateTo   = $r->query('date_to', '');
        $methodQ  = $r->query('method', '');
        $statusQ  = $r->query('status', '');

        $statsQuery = $this->baseQuery($r);

        $totalRevenue = (clone $statsQuery)->where('t.status', 'paid')->sum('t.total');
        $paidCount = (clone $statsQuery)->where('t.status', 'paid')->count();
        $pendingCount = (clone $statsQuery)->where('t.status', 'pending')->count();
        $refundedCount = (clone $statsQuery)->where('t.status', 'refunded')->count();

        $query = (clone $statsQuery)->orderByDesc('t.id');

        if ($map['method'] && $methodQ !== '' && array_key_exists($methodQ, $methods)) {
            $query->where("t.{$map['method']}", $methodQ);
        }

        $transactions = $query->paginate(12)->withQueryString();

        $methodLabels = $methods;

        return view('admin.transactions.index', compact(
            'transactions',
            'methods',
            'methodLabels',
            'q',
            'dateFrom',
            'dateTo',
            'methodQ',
            'statusQ',
            'totalRevenue',
            'paidCount',
            'pendingCount',
            'refundedCount'
        ));
    }

    public function show($id)
    {
        $map = $this->columnMap();

        $q = DB::table($map['table'] . ' as t')
            ->leftJoin('orders as o', 'o.id', '=', 't.order_id');

        if (Schema::hasTable('customers')) $q->leftJoin('customers as c', 'c.id', '=', 'o.customer_id');
        if (Schema::hasTable('tables'))    $q->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id');
        if (Schema::hasTable('users'))     $q->leftJoin('users as u', 'u.id', '=', 'o.waiter_id');

        $trx = $q->where('t.id', $id)->select([
            't.id',
            't.order_id',
            DB::raw($map['paid_at'] ? "t.{$map['paid_at']} as paid_at" : "t.created_at as paid_at"),
            DB::raw($map['amount']  ? "t.{$map['amount']} as amount"   : "0 as amount"),
            DB::raw($map['method']  ? "t.{$map['method']} as method"   : "NULL as method"),
            DB::raw($map['ref']     ? "t.{$map['ref']} as ref_no"      : "CONCAT('TRX-',t.id) as ref_no"),
            DB::raw($map['status']
                ? "t.{$map['status']} as status"
                : "CASE WHEN " . ($map['paid_at'] ? "t.{$map['paid_at']} IS NOT NULL" : "t.created_at IS NOT NULL") . " THEN 'paid' ELSE 'pending' END as status"),
            'o.created_at as order_time',
            Schema::hasTable('customers') ? 'c.name as customer_name' : DB::raw("NULL as customer_name"),
            Schema::hasTable('customers') ? 'c.phone as customer_phone' : DB::raw("NULL as customer_phone"),
            Schema::hasTable('tables')    ? 'tb.code as table_code' : DB::raw("NULL as table_code"),
            Schema::hasTable('users')     ? 'u.name as waiter_name' : DB::raw("NULL as waiter_name"),
        ])->first();

        abort_unless($trx, 404);

        $items = collect();
        if (Schema::hasTable('order_items')) {
            $qi = DB::table('order_items as oi')->where('oi.order_id', $trx->order_id);
            if (Schema::hasTable('menus')) {
                $qi->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
                    ->select('oi.id', 'oi.qty', 'oi.price', 'm.name as menu_name');
            } else {
                $qi->select('oi.id', 'oi.qty', 'oi.price', DB::raw("CONCAT('Menu #',oi.menu_id) as menu_name"));
            }
            $items = $qi->get();
        }

        return view('admin.transactions.show', compact('trx', 'items'));
    }

    /* ==== PRINT ==== */
    public function printList(Request $r)
    {
        $rows = $this->baseQuery($r)->orderBy('t.id')->get();
        return view('admin.transactions.print-list', [
            'rows'     => $rows,
            'printedAt' => now('Asia/Jakarta'),
            'q'        => $r->query('q', ''),
            'dateFrom' => $r->query('date_from', ''),
            'dateTo'   => $r->query('date_to', ''),
            'methodQ'  => $r->query('method', ''),
            'statusQ'  => $r->query('status', ''),
        ]);
    }

    public function printShow($id)
    {
        // pakai data sama dengan show()
        $req = new Request();
        $trxView = $this->show($id)->getData(); // ambil data compact('trx','items')
        return view('admin.transactions.print-show', [
            'trx'      => $trxView['trx'],
            'items'    => $trxView['items'],
            'printedAt' => now('Asia/Jakarta'),
        ]);
    }

    private function methodOptions(): array
    {
        return [
            'cash'          => 'Cash',
            'qris'          => 'QRIS',
            'ewallet'       => 'E-Wallet',
            'bank_transfer' => 'Transfer Bank',
        ];
    }
}
