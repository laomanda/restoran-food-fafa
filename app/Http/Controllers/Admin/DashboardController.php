<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route as R;
use App\Http\Controllers\Controller;
use Carbon\Carbon;

class DashboardController extends Controller
{
    private function calcKdsSla(int $hours = 24): array
    {
        if (!Schema::hasTable('kds_events')) {
            return ['ontime' => 0, 'late' => 0, 'hours' => $hours];
        }

        $hours = max(1, $hours);
        $since = now()->subHours($hours)->toDateTimeString();

        $hasKS = Schema::hasTable('kitchen_stations');

        // Ambil SLA per-station kalau ada; fallback 900s
        $parts = [];
        if ($hasKS && Schema::hasColumn('kitchen_stations', 'sla_seconds'))    $parts[] = 'ks.sla_seconds';
        if ($hasKS && Schema::hasColumn('kitchen_stations', 'sla_mins'))       $parts[] = 'ks.sla_mins*60';
        if ($hasKS && Schema::hasColumn('kitchen_stations', 'sla_minutes'))    $parts[] = 'ks.sla_minutes*60';
        if ($hasKS && Schema::hasColumn('kitchen_stations', 'target_sla'))     $parts[] = 'ks.target_sla';
        if ($hasKS && Schema::hasColumn('kitchen_stations', 'target_seconds')) $parts[] = 'ks.target_seconds';
        $slaExpr = $parts ? ('COALESCE(' . implode(',', $parts) . ', 900)') : '900';

        // Subquery: waktu done terakhir per item (pakai timestamp, bukan MAX(id))
        $sub = DB::table('kds_events as ee')
            ->selectRaw('ee.order_item_id, MAX(COALESCE(ee.status_changed_at, ee.created_at)) as done_at')
            ->where('ee.status', 'done')
            ->groupBy('ee.order_item_id');

        $q = DB::table('kds_events as e')
            ->joinSub($sub, 'd', function ($j) {
                $j->on('e.order_item_id', '=', 'd.order_item_id')
                    ->whereRaw('COALESCE(e.status_changed_at, e.created_at) = d.done_at');
            })
            ->where('e.status', 'done')
            ->where('d.done_at', '>=', $since)
            ->join('order_items as oi', 'oi.id', '=', 'e.order_item_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id');

        if ($hasKS) {
            $q->leftJoin('kitchen_stations as ks', 'ks.id', '=', 'e.kitchen_station_id');
        }

        // durasi = done_at - placed_at
        $durExpr = 'TIMESTAMPDIFF(SECOND, COALESCE(o.ordered_at, o.created_at, oi.created_at), d.done_at)';

        $row = $q->selectRaw("
        SUM(CASE WHEN $durExpr <= $slaExpr THEN 1 ELSE 0 END) as ontime,
        SUM(CASE WHEN $durExpr  > $slaExpr THEN 1 ELSE 0 END) as late
    ")->first();

        return [
            'ontime' => (int)($row->ontime ?? 0),
            'late'   => (int)($row->late ?? 0),
            'hours'  => $hours,
        ];
    }

    public function index()
    {
        $kpiNewCustomers = 0;

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('customers')) {
                $col = \Illuminate\Support\Facades\Schema::hasColumn('customers', 'created_at') ? 'created_at' : null;
                if ($col) {
                    $tz = config('app.timezone', 'UTC');
                    $start = now($tz)->startOfDay();
                    $end   = now($tz)->endOfDay();
                    $kpiNewCustomers = \Illuminate\Support\Facades\DB::table('customers')
                        ->whereBetween($col, [$start, $end])
                        ->count();
                } else {
                    // fallback kalau tidak ada created_at
                    $kpiNewCustomers = \Illuminate\Support\Facades\DB::table('customers')->count();
                }
            }
        } catch (\Throwable $e) {
            $kpiNewCustomers = 0;
        }

        $kpiKds = $this->calcKdsSla(24);

        return view('admin.dashboard', compact('kpiNewCustomers'));
    }


    /* ===================== Helpers ===================== */

    private function labelsAndStart(int $days = 30): array
    {
        $days = max(1, $days);
        $start = Carbon::now()->subDays($days - 1)->startOfDay();
        $labels = [];
        for ($i = 0; $i < $days; $i++) {
            $labels[] = $start->copy()->addDays($i)->toDateString();
        }
        return [$labels, $start];
    }

    private function pickColumn(string $table, array $candidates, string $fallback)
    {
        foreach ($candidates as $c) {
            if (Schema::hasColumn($table, $c)) return $c;
        }
        return $fallback;
    }

    private function hasTables(array $tables): bool
    {
        foreach ($tables as $t) if (!Schema::hasTable($t)) return false;
        return true;
    }

    private function guessCategory(string $name): string
    {
        $s = mb_strtolower($name);
        $dess = ['cake', 'tiramisu', 'puding', 'dessert', 'ice', 'gelato', 'cheese', 'mousse', 'crepe', 'pie', 'tart'];
        $drink = ['latte', 'kopi', 'coffee', 'teh', 'tea', 'juice', 'jus', 'soda', 'matcha', 'milk', 'shake', 'brew', 'mocha', 'americano', 'mocktail', 'cappuccino', ' es'];
        $food = ['nasi', 'mie', 'mi ', 'ramen', 'udon', 'soba', 'ayam', 'sapi', 'daging', 'steak', 'pasta', 'pizza', 'burger', 'teriyaki', 'katsu', 'sambal', 'soup', 'sup', 'rendang', 'sate'];
        foreach ($dess as $k) if (str_contains($s, $k)) return 'dessert';
        foreach ($drink as $k) if (str_contains($s, $k)) return 'minuman';
        foreach ($food as $k) if (str_contains($s, $k)) return 'makanan';
        return 'makanan';
    }

    /* ===================== Feeds ===================== */

    public function salesLine(Request $r)
    {
        try {
            $days = max(7, (int)$r->query('days', 30));
            [$labels, $start] = $this->labelsAndStart($days);

            if (!Schema::hasTable('transactions')) {
                return response()->json(['labels' => $labels, 'data' => array_fill(0, count($labels), 0)]);
            }

            $amountCol = $this->pickColumn('transactions', ['total_amount', 'total', 'grand_total', 'amount'], 'total');
            $dateCol   = $this->pickColumn('transactions', ['paid_at', 'created_at', 'updated_at'], 'created_at');

            $rows = DB::table('transactions')
                ->whereDate($dateCol, '>=', $start->toDateString())
                ->selectRaw("DATE($dateCol) d, SUM($amountCol) s")
                ->groupBy('d')->orderBy('d')->get()->keyBy('d');

            $data = [];
            foreach ($labels as $d) $data[] = (float)($rows[$d]->s ?? 0);

            return response()->json(['labels' => $labels, 'data' => $data]);
        } catch (\Throwable $e) {
            // fallback aman
            return response()->json(['labels' => [], 'data' => []]);
        }
    }

    public function paymentPie(Request $r)
    {
        try {
            $days = max(7, (int)$r->query('days', 30));
            [, $start] = $this->labelsAndStart($days);

            if (!Schema::hasTable('payments')) {
                return response()->json(['labels' => [], 'data' => []]);
            }

            $amountCol = $this->pickColumn('payments', ['amount', 'total', 'value'], 'amount');
            $methodCol = $this->pickColumn('payments', ['method', 'type'], 'method');

            $q = DB::table('payments');

            $txJoinCol = Schema::hasColumn('payments', 'transactions_id')
                ? 'transactions_id'
                : (Schema::hasColumn('payments', 'transaction_id') ? 'transaction_id' : null);

            if ($txJoinCol && Schema::hasTable('transactions')) {
                $paidCol = Schema::hasColumn('transactions', 'paid_at') ? 'transactions.paid_at' : 'transactions.created_at';
                $q->leftJoin('transactions', 'transactions.id', '=', 'payments.' . $txJoinCol)
                    ->whereDate($paidCol, '>=', $start->toDateString());
            } else {
                $q->whereDate('payments.created_at', '>=', $start->toDateString());
            }

            $rows = $q->selectRaw("$methodCol m, SUM($amountCol) s")->groupBy('m')->get();

            return response()->json([
                'labels' => $rows->pluck('m'),
                'data'   => $rows->pluck('s')->map(fn($v) => (float)$v),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['labels' => [], 'data' => []]);
        }
    }

    public function topMenuBar(Request $r)
    {
        try {
            $days = max(7, (int)$r->query('days', 30));
            [, $start] = $this->labelsAndStart($days);

            if (!$this->hasTables(['order_items', 'orders', 'menus'])) {
                return response()->json(['labels' => [], 'data' => []]);
            }

            $q = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('menus', 'menus.id', '=', 'order_items.menu_id');

            if (Schema::hasTable('transactions')) {
                $paidCol = Schema::hasColumn('transactions', 'paid_at') ? 'transactions.paid_at' : 'transactions.created_at';
                $q->leftJoin('transactions', 'transactions.order_id', '=', 'orders.id')
                    ->whereDate($paidCol, '>=', $start->toDateString());
            } else {
                $q->whereDate('orders.created_at', '>=', $start->toDateString());
            }

            $rows = $q->selectRaw('menus.name n, SUM(order_items.qty) s')
                ->groupBy('menus.name')->orderByDesc('s')->limit(7)->get();

            return response()->json([
                'labels' => $rows->pluck('n'),
                'data'   => $rows->pluck('s')->map(fn($v) => (int)$v),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['labels' => [], 'data' => []]);
        }
    }

    public function categoryStacked(Request $r)
    {
        try {
            // Label hari-7 default (agar chart tidak 500 sekalipun data nol)
            $days = max(7, (int)$r->query('days', 7));
            [$labels, $start] = $this->labelsAndStart($days);

            if (!$this->hasTables(['order_items', 'orders', 'menus'])) {
                return response()->json([
                    'labels'   => $labels,
                    'datasets' => [
                        ['label' => 'Makanan', 'data' => array_fill(0, count($labels), 0)],
                        ['label' => 'Minuman', 'data' => array_fill(0, count($labels), 0)],
                        ['label' => 'Dessert', 'data' => array_fill(0, count($labels), 0)],
                    ]
                ]);
            }

            $q = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('menus', 'menus.id', '=', 'order_items.menu_id');

            // tanggal prioritas dari transaksi jika ada
            $dateExpr = 'orders.created_at';
            if (Schema::hasTable('transactions')) {
                $hasPaid = Schema::hasColumn('transactions', 'paid_at');
                $dateExpr = $hasPaid ? 'transactions.paid_at' : 'transactions.created_at';
                $q->leftJoin('transactions', 'transactions.order_id', '=', 'orders.id')
                    ->whereDate($dateExpr, '>=', $start->toDateString());
            } else {
                $q->whereDate('orders.created_at', '>=', $start->toDateString());
            }

            // Jumlahkan nilai aman: qty * menus.price (kolom menu price hampir pasti ada)
            $rows = $q->selectRaw("DATE($dateExpr) d, menus.name n, SUM(order_items.qty * COALESCE(menus.price,0)) s")
                ->groupBy('d', 'n')->orderBy('d')->get();

            // Kategori di-PHP (tanpa butuh kolom menus.category)
            $byCat = [
                'makanan' => array_fill(0, count($labels), 0.0),
                'minuman' => array_fill(0, count($labels), 0.0),
                'dessert' => array_fill(0, count($labels), 0.0),
            ];
            $idx = array_flip($labels);

            foreach ($rows as $r) {
                $cat = $this->guessCategory((string)$r->n);
                $i = $idx[$r->d] ?? null;
                if ($i !== null) $byCat[$cat][$i] += (float)$r->s;
            }

            $datasets = [
                ['label' => 'Makanan', 'data' => $byCat['makanan']],
                ['label' => 'Minuman', 'data' => $byCat['minuman']],
                ['label' => 'Dessert',  'data' => $byCat['dessert']],
            ];

            return response()->json(['labels' => $labels, 'datasets' => $datasets]);
        } catch (\Throwable $e) {
            // Fallback label 7 hari, data 0
            [$labels,] = $this->labelsAndStart(7);
            return response()->json([
                'labels'   => $labels,
                'datasets' => [
                    ['label' => 'Makanan', 'data' => array_fill(0, count($labels), 0)],
                    ['label' => 'Minuman', 'data' => array_fill(0, count($labels), 0)],
                    ['label' => 'Dessert', 'data' => array_fill(0, count($labels), 0)],
                ]
            ]);
        }
    }

    public function kdsSla(\Illuminate\Http\Request $r)
    {
        try {
            $hours = (int)$r->query('hours', 24);
            return response()->json($this->calcKdsSla($hours));
        } catch (\Throwable $e) {
            return response()->json(['ontime' => 0, 'late' => 0, 'hours' => 24]);
        }
    }


    public function lastTransactions()
    {
        $S = \Illuminate\Support\Facades\Schema::class;
        $DB = \Illuminate\Support\Facades\DB::class;

        $items = collect();

        /* ===================== Helper local ===================== */
        $pick = function (string $table, array $cands, ?string $default = null) use ($S) {
            foreach ($cands as $c) if ($S::hasColumn($table, $c)) return $c;
            return $default;
        };

        $has = fn(string $t) => \Illuminate\Support\Facades\Schema::hasTable($t);

        /* ===================== PAYMENTS (utama) ===================== */
        if ($has('payments')) {
            // identifikasi kolom kunci & field nominal/method/ref
            $txJoinCol = $pick('payments', ['transactions_id', 'transaction_id'], null);
            $ordJoinColFromPay = $pick('payments', ['order_id'], null);
            $custJoinColFromPay = $pick('payments', ['customer_id'], null);

            $amount = '0';
            foreach (['amount', 'total', 'value'] as $c) {
                if ($S::hasColumn('payments', $c)) {
                    $amount = "payments.$c";
                    break;
                }
            }

            $method = "'-'";
            foreach (['method', 'type', 'channel'] as $c) {
                if ($S::hasColumn('payments', $c)) {
                    $method = "payments.$c";
                    break;
                }
            }

            $ref = "CONCAT('PAY-',payments.id)";
            foreach (['ref_no', 'reference', 'ref', 'code'] as $c) {
                if ($S::hasColumn('payments', $c)) {
                    $ref = "payments.$c";
                    break;
                }
            }

            // base query
            $q = DB::table('payments');

            // --- waktu (timeExpr) & rantai join untuk tarik customer ---
            $timeExpr = 'COALESCE(payments.created_at, NOW())';
            $customerExpr = null;  // diisi setelah ketemu jalur yang valid

            // 1) Via TRANSACTIONS -> ORDERS -> CUSTOMERS
            if ($txJoinCol && $has('transactions')) {
                $q->leftJoin('transactions', "transactions.id", "=", "payments.$txJoinCol");

                // time pakai paid_at kalau ada
                if ($S::hasColumn('transactions', 'paid_at')) {
                    $timeExpr = "COALESCE(transactions.paid_at, payments.created_at, transactions.created_at, NOW())";
                } elseif ($S::hasColumn('transactions', 'created_at')) {
                    $timeExpr = "COALESCE(payments.created_at, transactions.created_at, NOW())";
                }

                // coba join ke orders dari transactions.order_id
                if ($S::hasColumn('transactions', 'order_id') && $has('orders')) {
                    $q->leftJoin('orders', 'orders.id', '=', 'transactions.order_id');

                    // lanjut customers dari orders.customer_id
                    if ($S::hasColumn('orders', 'customer_id') && $has('customers')) {
                        $q->leftJoin('customers', 'customers.id', '=', 'orders.customer_id');
                        if ($S::hasColumn('customers', 'name')) $customerExpr = 'customers.name';
                    }

                    // kalau belum dapat customers.name, coba nama di orders (kalau ada)
                    if (!$customerExpr) {
                        foreach (['customer_name', 'buyer_name', 'guest_name'] as $c) {
                            if ($S::hasColumn('orders', $c)) {
                                $customerExpr = "orders.$c";
                                break;
                            }
                        }
                    }
                }

                // kalau belum dapat juga, coba nama di transactions langsung
                if (!$customerExpr) {
                    foreach (['customer_name', 'buyer_name'] as $c) {
                        if ($S::hasColumn('transactions', $c)) {
                            $customerExpr = "transactions.$c";
                            break;
                        }
                    }
                }
            }

            // 2) Via PAYMENTS.order_id -> ORDERS -> CUSTOMERS
            if (!$customerExpr && $ordJoinColFromPay && $has('orders')) {
                $q->leftJoin('orders', 'orders.id', '=', "payments.$ordJoinColFromPay");
                if ($S::hasColumn('orders', 'customer_id') && $has('customers')) {
                    $q->leftJoin('customers', 'customers.id', '=', 'orders.customer_id');
                    if ($S::hasColumn('customers', 'name')) $customerExpr = 'customers.name';
                }
                if (!$customerExpr) {
                    foreach (['customer_name', 'buyer_name', 'guest_name'] as $c) {
                        if ($S::hasColumn('orders', $c)) {
                            $customerExpr = "orders.$c";
                            break;
                        }
                    }
                }
            }

            // 3) Via PAYMENTS.customer_id -> CUSTOMERS
            if (!$customerExpr && $custJoinColFromPay && $has('customers')) {
                $q->leftJoin('customers', 'customers.id', '=', "payments.$custJoinColFromPay");
                if ($S::hasColumn('customers', 'name')) $customerExpr = 'customers.name';
            }

            // fallback hard
            if (!$customerExpr) $customerExpr = "NULL";

            $payments = $q->selectRaw("
                payments.id as id,
                {$method}    as method,
                {$amount}    as total,
                {$ref}       as ref,
                {$timeExpr}  as time,
                {$customerExpr} as customer
            ")
                ->orderByDesc(DB::raw($timeExpr))
                ->limit(15)
                ->get()
                ->map(function ($r) {
                    $t = $r->time instanceof \DateTimeInterface ? $r->time->format('Y-m-d H:i:s') : (string)$r->time;
                    if (!$t) $t = now()->toDateTimeString();
                    return [
                        'time'     => $t,
                        'ref'      => (string)($r->ref ?? '—'),
                        'method'   => (string)($r->method ?? '-'),
                        'total'    => (float)($r->total ?? 0),
                        'customer' => (string)($r->customer ?? ''), // bisa kosong kalau memang tidak ketemu
                    ];
                });

            $items = $items->merge($payments);
        }

        /* ===================== TRANSACTIONS (fallback) ===================== */
        if ($has('transactions')) {
            $totalCol = $pick('transactions', ['total_amount', 'grand_total', 'total', 'amount'], '0');

            $refCol = $pick('transactions', ['ref_no', 'reference', 'invoice_no', 'code', 'number'], null);
            $refExpr = $refCol ? "transactions.$refCol" : "CONCAT('TX-',transactions.id)";

            $timeCol = $pick('transactions', ['paid_at', 'created_at', 'updated_at'], null);

            if ($timeCol) {
                $q = DB::table('transactions');

                // join orders -> customers (kalau ada) buat tarik nama
                $customerExpr = null;
                if ($S::hasColumn('transactions', 'order_id') && $has('orders')) {
                    $q->leftJoin('orders', 'orders.id', '=', 'transactions.order_id');

                    if ($S::hasColumn('orders', 'customer_id') && $has('customers')) {
                        $q->leftJoin('customers', 'customers.id', '=', 'orders.customer_id');
                        if ($S::hasColumn('customers', 'name')) $customerExpr = 'customers.name';
                    }

                    // kalau tidak ada customers.name, coba nama di orders
                    if (!$customerExpr) {
                        foreach (['customer_name', 'buyer_name', 'guest_name'] as $c) {
                            if ($S::hasColumn('orders', $c)) {
                                $customerExpr = "orders.$c";
                                break;
                            }
                        }
                    }
                }

                if (!$customerExpr) {
                    foreach (['customer_name', 'buyer_name'] as $c) {
                        if ($S::hasColumn('transactions', $c)) {
                            $customerExpr = "transactions.$c";
                            break;
                        }
                    }
                }
                if (!$customerExpr) $customerExpr = "NULL";

                $rows = $q->selectRaw("
                    transactions.id,
                    {$totalCol} as total,
                    {$refExpr}  as ref,
                    transactions.{$timeCol} as time,
                    {$customerExpr} as customer
                ")
                    ->orderByDesc("transactions.$timeCol")
                    ->limit(15)
                    ->get()
                    ->map(function ($r) {
                        $t = $r->time instanceof \DateTimeInterface ? $r->time->format('Y-m-d H:i:s') : (string)$r->time;
                        if (!$t) $t = now()->toDateTimeString();
                        $ref = trim((string)($r->ref ?? ''));
                        if ($ref === '' || $ref === (string)$r->id) $ref = 'TX-' . $r->id;
                        return [
                            'time'     => $t,
                            'ref'      => $ref,
                            'method'   => '-', // gak ada info method di fallback ini
                            'total'    => (float)($r->total ?? 0),
                            'customer' => (string)($r->customer ?? ''),
                        ];
                    });

                $items = $items->merge($rows);
            }
        }

        // Sort dan ambil 10 terbaru
        $items = $items->sortByDesc('time')->values()->take(10);

        return response()->json(['items' => $items]);
    }

    public function search(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        if ($q === '') {
            return response()->json([
                'menus'        => [],
                'customers'    => [],
                'transactions' => [],
            ]);
        }

        $urlOr = function (string $name, $params = []) {
            return R::has($name) ? route($name, $params) : '#';
        };

        // ===== MENUS =====
        $menus = collect();
        try {
            if (Schema::hasTable('menus')) {
                $menus = DB::table('menus')
                    ->select('id', 'name', 'price', 'photo_path')
                    ->where('name', 'like', "%{$q}%")
                    ->limit(5)
                    ->get()
                    ->map(function ($m) use ($urlOr) {
                        return [
                            'id'        => $m->id,
                            'name'      => $m->name,
                            'price'     => (float) $m->price,
                            'photo_url' => $m->photo_path
                                ? asset('storage/' . $m->photo_path)
                                : asset('assets/placeholder-menu.jpg'),
                            'url'  => $urlOr('admin.menus.show', $m->id),
                            'type' => 'menu',
                        ];
                    });
            }
        } catch (\Throwable $e) { /* ignore */
        }

        // ===== CUSTOMERS =====
        $customers = collect();
        try {
            if (Schema::hasTable('customers')) {
                $customers = DB::table('customers')
                    ->select('id', 'name', 'phone')
                    ->where(function ($w) use ($q) {
                        $w->where('name', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    })
                    ->limit(5)->get()
                    ->map(function ($c) use ($urlOr) {
                        return [
                            'id'    => $c->id,
                            'name'  => $c->name,
                            'phone' => $c->phone,
                            'url'   => $urlOr('admin.customers.show', $c->id),
                            'type'  => 'customer',
                        ];
                    });
            }
        } catch (\Throwable $e) { /* ignore */
        }

        // ===== PAYMENTS (ref) =====
        $payments = collect();
        try {
            if (Schema::hasTable('payments')) {
                // cari kolom yang ada
                $refCol = Schema::hasColumn('payments', 'ref_no') ? 'ref_no'
                    : (Schema::hasColumn('payments', 'reference') ? 'reference'
                        : (Schema::hasColumn('payments', 'ref') ? 'ref'
                            : (Schema::hasColumn('payments', 'code') ? 'code' : null)));

                $amountCol = Schema::hasColumn('payments', 'amount') ? 'amount'
                    : (Schema::hasColumn('payments', 'total') ? 'total'
                        : (Schema::hasColumn('payments', 'value') ? 'value' : null));

                $qPay = DB::table('payments')->select('id');
                $qPay->addSelect(DB::raw($refCol ? "{$refCol} as ref" : "CONCAT('PAY-',id) as ref"));
                $qPay->addSelect(DB::raw($amountCol ? "{$amountCol} as amount" : "0 as amount"));

                if ($refCol) {
                    $qPay->where($refCol, 'like', "%{$q}%");
                } else {
                    // tanpa kolom ref, ya sudah kosongkan hasil
                    $qPay->whereRaw('1=0');
                }

                $payments = $qPay->limit(5)->get()->map(function ($p) {
                    return [
                        'id'     => $p->id,
                        'ref'    => (string)$p->ref,
                        'amount' => (float)($p->amount ?? 0),
                        'url'    => '#',
                        'type'   => 'payment',
                    ];
                });
            }
        } catch (\Throwable $e) { /* ignore */
        }

        return response()->json([
            'menus'        => $menus->values(),
            'customers'    => $customers->values(),
            'transactions' => $payments->values(),
        ]);
    }

    public function newCustomers(Request $r)
    {
        try {
            $days = (int) $r->query('days', 1);

            if (!\Illuminate\Support\Facades\Schema::hasTable('customers')) {
                return response()->json(['today' => 0, 'total' => 0, 'series' => [], 'labels' => []]);
            }

            $createdCol = \Illuminate\Support\Facades\Schema::hasColumn('customers', 'created_at') ? 'created_at' : null;
            $total = \Illuminate\Support\Facades\DB::table('customers')->count();

            if ($days <= 1) {
                if ($createdCol) {
                    $tz = config('app.timezone', 'UTC');
                    $start = now($tz)->startOfDay();
                    $end   = now($tz)->endOfDay();

                    $today = \Illuminate\Support\Facades\DB::table('customers')
                        ->whereBetween($createdCol, [$start, $end])
                        ->count();
                } else {
                    $today = $total;
                }

                return response()->json([
                    'today' => (int)$today,
                    'total' => (int)$total,
                    'series' => [],
                    'labels' => [],
                ]);
            }

            [$labels, $start] = $this->labelsAndStart($days);
            $rows = collect();

            if ($createdCol) {
                $rows = \Illuminate\Support\Facades\DB::table('customers')
                    ->whereDate($createdCol, '>=', $start->toDateString())
                    ->selectRaw("DATE($createdCol) d, COUNT(*) c")
                    ->groupBy('d')->orderBy('d')->get()->keyBy('d');
            }

            $series = [];
            foreach ($labels as $d) $series[] = (int) ($rows[$d]->c ?? 0);

            return response()->json([
                'today' => end($series) ?: 0,
                'total' => (int)$total,
                'series' => $series,
                'labels' => $labels,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['today' => 0, 'total' => 0, 'series' => [], 'labels' => []]);
        }
    }
}
