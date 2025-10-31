<?php

namespace App\Http\Controllers\Waiter;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Table;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        $uid = auth()->id();
        $today = Carbon::today();

        // Kartu ringkas
        $ordersToday = DB::table('orders')
            ->where('waiter_id', $uid)
            ->whereDate(DB::raw('COALESCE(ordered_at, created_at)'), $today)
            ->count();

        $omzetToday = (float) DB::table('transactions as t')
            ->join('orders as o', 'o.id', '=', 't.order_id')
            ->where('o.waiter_id', $uid)
            ->whereDate('t.paid_at', $today)
            ->sum('t.total');

        // Open meja (order masih draft/in_progress milik waiter ini)
        $openOrders = DB::table('orders')
            ->where('waiter_id', $uid)
            ->whereIn('status', ['draft', 'in_progress'])
            ->count();

        // Avg prep time (menit) 24 jam terakhir (in_progress -> done)
        $since = Carbon::now()->subHours(24);

        // Ambil event dalam_progress dan done terpisah, kemudian hitung selisih
        $prepTimes = DB::table('kds_events as s')
            ->join('kds_events as d', function ($j) {
                $j->on('d.order_item_id', '=', 's.order_item_id')
                    ->on('d.kitchen_station_id', '=', 's.kitchen_station_id');
            })
            ->join('order_items as oi', 'oi.id', '=', 's.order_item_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.waiter_id', $uid)
            ->where('s.status', 'in_progress')
            ->where('d.status', 'done')
            ->where('d.status_changed_at', '>=', $since)
            ->whereNotNull('s.status_changed_at')
            ->whereNotNull('d.status_changed_at')
            ->selectRaw('TIMESTAMPDIFF(SECOND, s.status_changed_at, d.status_changed_at) as prep_seconds')
            ->get();

        // Hitung rata-rata prep time, filter yang positif (done harus setelah in_progress)
        $avgPrepMin = 0;
        if ($prepTimes->count() > 0) {
            $validTimes = $prepTimes->filter(function ($item) {
                return $item->prep_seconds >= 0;
            })->pluck('prep_seconds');

            if ($validTimes->count() > 0) {
                $avgPrepMin = round($validTimes->avg() / 60);
            }
        }

        return view('waiter.dashboard', compact('ordersToday', 'omzetToday', 'openOrders', 'avgPrepMin'));
    }

    // Omzet per jam (hari ini) berdasar paid_at
    public function salesHourly(Request $r)
    {
        $uid = auth()->id();
        $today = Carbon::today();

        $rows = DB::table('transactions as t')
            ->join('orders as o', 'o.id', '=', 't.order_id')
            ->where('o.waiter_id', $uid)
            ->whereDate('t.paid_at', $today)
            ->selectRaw('HOUR(t.paid_at) as h, SUM(t.total) as amt')
            ->groupBy('h')->orderBy('h')->get();

        // map 0..23
        $labels = range(0, 23);
        $series = [];
        foreach ($labels as $h) {
            $found = $rows->firstWhere('h', $h);
            $series[] = (float) ($found->amt ?? 0);
        }

        return response()->json(['labels' => $labels, 'series' => $series]);
    }

    // Top 5 menu (30 hari)
    public function topMenus(Request $r)
    {
        $uid = auth()->id();
        $from = Carbon::now()->subDays(30)->startOfDay();

        $rows = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->where('o.waiter_id', $uid)
            ->where('o.created_at', '>=', $from)
            ->groupBy('oi.menu_id', 'm.name')
            ->selectRaw('COALESCE(m.name, CONCAT("Menu #", oi.menu_id)) as name, SUM(oi.qty) as qty, SUM(oi.qty*oi.price) as rev')
            ->orderByDesc('qty')->limit(5)->get();

        return response()->json([
            'labels' => $rows->pluck('name'),
            'qty'    => $rows->pluck('qty')->map(fn($v) => (int)$v),
            'rev'    => $rows->pluck('rev')->map(fn($v) => (float)$v),
        ]);
    }

    // SLA bucket 24 jam (<=10m, 10–20m, >20m)
    public function kdsSla(Request $r)
    {
        $uid   = auth()->id();
        $since = Carbon::now()->subHours(24);

        $pairs = DB::table('kds_events as s')
            ->join('kds_events as d', function ($j) {
                $j->on('d.order_item_id', '=', 's.order_item_id')
                    ->on('d.kitchen_station_id', '=', 's.kitchen_station_id');
            })
            ->join('order_items as oi', 'oi.id', '=', 's.order_item_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.waiter_id', $uid)
            ->where('s.status', 'in_progress')
            ->where('d.status', 'done')
            ->where('d.status_changed_at', '>=', $since)
            ->selectRaw('TIMESTAMPDIFF(SECOND, s.status_changed_at, d.status_changed_at) as secs')
            ->get();

        $a = $b = $c = 0;
        foreach ($pairs as $p) {
            $m = $p->secs / 60;
            if ($m <= 10) $a++;
            elseif ($m <= 20) $b++;
            else $c++;
        }

        return response()->json([
            'labels' => ['≤10 mnt', '10–20 mnt', '>20 mnt'],
            'series' => [$a, $b, $c],
        ]);
    }

    public function search(Request $request)
    {
        $kw = trim((string) $request->query('q', ''));
        if (mb_strlen($kw) < 2) {
            return response()->json(['orders' => [], 'tables' => []]);
        }

        $user     = Auth::user();
        $isWaiter = $user && $user->role === 'waiter';

        // ---- Orders (aman per role) ----
        $orders = Order::query()
            ->with('table:id,code')
            ->when($isWaiter, fn($q) => $q->where('waiter_id', $user->id))
            ->where(function ($q) use ($kw) {
                $q->where('order_no', 'like', "%{$kw}%")
                    ->orWhereHas('table', fn($t) => $t->where('code', 'like', "%{$kw}%"));

                if (Schema::hasTable('customers')) {
                    $q->orWhereHas('customer', function ($c) use ($kw) {
                        $c->where('name', 'like', "%{$kw}%")
                            ->orWhere('phone', 'like', "%{$kw}%");
                    });
                }
            })
            ->latest()
            ->limit(8)
            ->get()
            ->map(function ($o) {
                return [
                    'id'         => $o->id,
                    'order_no'   => $o->order_no ?? ('#' . $o->id),
                    'table_code' => $o->table->code ?? '—',
                    'status'     => $o->status ?? null,
                    // Waiter hanya boleh ke halaman edit builder (lanjut tambah item / kirim ke dapur)
                    'url'        => route('waiter.orders.edit', $o->id),
                ];
            });

        // ---- Tables (kode meja) ----
        $tables = Table::query()
            ->where('code', 'like', "%{$kw}%")
            ->orderBy('code')
            ->limit(6)
            ->get(['id', 'code', 'status'])
            ->map(fn($t) => [
                'id'     => $t->id,
                'code'   => $t->code,
                'status' => $t->status ?? null,
                // Arahkan ke floor + query supaya front-end bisa fokuskan
                'url'    => route('waiter.floor', ['table' => $t->id]),
            ]);

        return response()->json(['orders' => $orders, 'tables' => $tables]);
    }

    public function orderStatus(Request $r)
    {
        $uid   = auth()->id();
        $today = Carbon::today();

        // ambil count per status
        $rows = DB::table('orders')
            ->where('waiter_id', $uid)
            ->whereDate(DB::raw('COALESCE(ordered_at, created_at)'), $today)
            ->selectRaw('LOWER(COALESCE(status,"(kosong)")) as s, COUNT(*) as c')
            ->groupBy('s')
            ->orderByDesc('c')
            ->get();

        // ambil top 5, sisanya jadi "lainnya"
        $top     = $rows->take(5)->values();
        $restSum = max(0, $rows->sum('c') - $top->sum('c'));
        if ($restSum > 0) {
            $top->push((object)['s' => 'lainnya', 'c' => $restSum]);
        }

        // label cantik
        $labels = $top->pluck('s')->map(function ($s) {
            return match ($s) {
                'draft'        => 'Draft',
                'in_progress'  => 'Diproses',
                'sent'         => 'Dikirim',
                'served'       => 'Tersaji',
                'completed'    => 'Selesai',
                'done'         => 'Selesai',
                'cancelled'    => 'Batal',
                '(kosong)'     => '—',
                default        => ucfirst(str_replace('_', ' ', $s)),
            };
        });

        return response()->json([
            'labels' => $labels->values(),
            'series' => $top->pluck('c')->map(fn($v) => (int)$v)->values(),
        ]);
    }

    public function paymentMix(Request $r)
    {
        $uid   = auth()->id();
        $today = Carbon::today();

        $rows = DB::table('transactions as t')
            ->join('orders as o', 'o.id', '=', 't.order_id')
            ->where('o.waiter_id', $uid)
            ->whereDate('t.paid_at', $today)
            ->selectRaw('LOWER(COALESCE(t.payment_method,"-")) as m, SUM(t.total) as amt, COUNT(*) as n')
            ->groupBy('m')
            ->orderByDesc('amt')
            ->get();

        // mapping label dari model (fallback aman)
        $map = Transaction::PAYMENT_METHODS ?? [
            'cash'          => 'Cash',
            'qris'          => 'QRIS',
            'ewallet'       => 'E-Wallet',
            'bank_transfer' => 'Transfer Bank',
            '-'             => 'Tidak di-set',
        ];

        $labels = $rows->pluck('m')->map(fn($m) => $map[$m] ?? strtoupper($m));
        $series = $rows->pluck('amt')->map(fn($v) => (float)$v);

        return response()->json(compact('labels', 'series'));
    }

    // Daftar order terbaru (8 terakhir) waiter ini
    public function recentOrders(Request $r)
    {
        $uid = auth()->id();

        $rows = DB::table('orders as o')
            ->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id')
            ->leftJoin('transactions as t', 't.order_id', '=', 'o.id')
            ->where('o.waiter_id', $uid)
            ->orderByDesc('o.created_at')
            ->limit(8)
            ->get([
                'o.id',
                'o.order_no',
                'o.status',
                'o.created_at',
                'tb.code as table_code',
                't.total as amount',
                't.paid_at'
            ]);

        // format basic (WIB, rupiah) — biar ringan lakukan di FE, tapi aman juga kirim mentah
        return response()->json(['data' => $rows]);
    }
}
