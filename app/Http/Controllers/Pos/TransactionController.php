<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class TransactionController extends Controller
{
    private function methodColumn(): string
    {
        if (Schema::hasColumn('transactions', 'method')) return 'method';
        if (Schema::hasColumn('transactions', 'payment_method')) return 'payment_method';
        return 'method';
    }

    /**
     * Builder filter dasar (JOIN + WHERE) tanpa SELECT.
     * Aman dipakai untuk aggregate (SUM/COUNT/GROUP BY) karena belum ada kolom non-aggregate.
     */
    private function filtered(array $f)
    {
        $mcol = $this->methodColumn();

        $q = DB::table('transactions as t')
            ->leftJoin('orders as o', 'o.id', '=', 't.order_id')
            ->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id')
            ->leftJoin('users as u', 'u.id', '=', 't.cashier_id');

        $from = Carbon::parse($f['from'])->startOfDay();
        $to   = Carbon::parse($f['to'])->endOfDay();

        $q->whereBetween('t.paid_at', [$from, $to]);

        if (!empty($f['method'])) {
            $q->where("t.$mcol", $f['method']);
        }

        if (!empty($f['q'])) {
            $kw = trim($f['q']);
            $q->where(function ($qq) use ($kw) {
                $qq->where('o.order_no', 'like', "%{$kw}%")
                    ->orWhere('tb.code', 'like', "%{$kw}%")
                    ->orWhere('u.name', 'like', "%{$kw}%");
            });
        }

        return $q;
    }

    /** INDEX: filter + KPI + tabel */
    public function index(Request $r)
    {
        $mcol = $this->methodColumn();

        $filters = [
            'from'   => $r->query('from', now()->toDateString()),
            'to'     => $r->query('to',   now()->toDateString()),
            'method' => $r->query('method'),
            'q'      => $r->query('q', ''),
        ];

        // Builder dasar (tanpa select)
        $base = $this->filtered($filters);

        // TABEL (baru tambahkan select untuk listing)
        $rows = (clone $base)
            ->selectRaw("
                t.id,
                t.total,
                t.paid_at,
                t.$mcol as method,
                o.order_no,
                tb.code as table_code,
                u.name as cashier
            ")
            ->orderByDesc('t.paid_at')
            ->paginate(20)
            ->withQueryString();

        // KPI
        $total = (float) (clone $base)->sum('t.total');
        $count = (int)   (clone $base)->count();
        $avg   = $count ? $total / $count : 0;

        // Komposisi metode bayar (aman, karena builder belum punya select non-aggregate)
        $byMethod = (clone $base)
            ->selectRaw("COALESCE(t.$mcol, 'UNKNOWN') as m, SUM(t.total) as amt, COUNT(*) as c")
            ->groupBy('m')
            ->orderByDesc('amt')
            ->get();

        // Dropdown metode
        $methods = DB::table('transactions')
            ->select($mcol . ' as m')
            ->whereNotNull($mcol)
            ->distinct()->orderBy('m')->pluck('m')->filter()->values();

        $kpi = [
            'total'      => $total,
            'count'      => $count,
            'avg'        => $avg,
            'by_method'  => $byMethod,
        ];

        return view('pos.transactions.index', compact('rows', 'kpi', 'filters', 'methods'));
    }

    /** EXPORT PDF / fallback HTML */
    public function exportPdf(Request $r)
    {
        $mcol = $this->methodColumn();

        $filters = [
            'from'   => $r->query('from', now()->toDateString()),
            'to'     => $r->query('to',   now()->toDateString()),
            'method' => $r->query('method'),
            'q'      => $r->query('q', ''),
        ];

        $base = $this->filtered($filters);

        $rows = (clone $base)
            ->selectRaw("
                t.id,
                t.total,
                t.paid_at,
                t.$mcol as method,
                o.order_no,
                tb.code as table_code,
                u.name as cashier
            ")
            ->orderBy('t.paid_at')
            ->get();

        $total = (float) $rows->sum('total');
        $count = (int)   $rows->count();
        $avg   = $count ? $total / $count : 0;

        $html = view('pos.transactions.export', [
            'rows'    => $rows,
            'filters' => $filters,
            'total'   => $total,
            'count'   => $count,
            'avg'     => $avg,
        ])->render();

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4', 'portrait');
            $fname = 'transaksi_' . $filters['from'] . '_' . $filters['to'] . '.pdf';
            return $pdf->download($fname);
        }

        return response($html);
    }

    public function setStatus(Request $request, $orderId)
    {
        // Status yang allowed
        $allowed = ['draft', 'in_progress', 'ready', 'paid'];

        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', $allowed)],
        ]);

        $to = $validated['status'];

        // Cek apakah order ada
        $order = DB::table('orders')
            ->where('id', $orderId)
            ->first(['id', 'table_id', 'status']);

        if (!$order) {
            return back()->with('error', 'Order tidak ditemukan.');
        }

        // Update order status
        DB::table('orders')->where('id', $orderId)->update([
            'status' => $to,
            'updated_at' => now(),
        ]);

        // Jika status menjadi 'paid', kosongkan meja
        if ($to === 'paid' && $order->table_id) {
            if (Schema::hasTable('tables') && Schema::hasColumn('tables', 'status')) {
                DB::table('tables')->where('id', $order->table_id)->update([
                    'status' => 'available',
                    'updated_at' => now(),
                ]);
            }
        }

        return back()->with('success', 'Status order diperbarui ke ' . strtoupper($to) . '.');
    }
}
