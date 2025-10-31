<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\{Transaction, OrderItem, Menu, Payment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // GET /reports/sales?from=2025-10-01&to=2025-10-03
    public function sales(Request $request)
    {
        $data = $request->validate([
            'from' => ['nullable','date'],
            'to'   => ['nullable','date','after_or_equal:from'],
        ]);

        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to   = $data['to']   ?? now()->toDateString();

        $summary = Transaction::whereBetween(DB::raw('DATE(paid_at)'), [$from, $to])
            ->selectRaw('COUNT(*) trx_count, SUM(subtotal) subtotal, SUM(discount) discount, SUM(tax) tax, SUM(service_charge) service_charge, SUM(gratuity) gratuity, SUM(total) total')
            ->first();

        $byMethod = Payment::whereHas('transaction', fn($q)=>$q->whereBetween(DB::raw('DATE(paid_at)'), [$from,$to]))
            ->selectRaw('method, COUNT(*) cnt, SUM(amount) amount')
            ->groupBy('method')
            ->get();

        $topMenu = OrderItem::join('orders','order_items.order_id','=','orders.id')
            ->whereHas('order', fn($q)=>$q->whereBetween(DB::raw('DATE(ordered_at)'), [$from,$to]))
            ->selectRaw('menu_id, SUM(qty) total_qty, SUM(qty*price) total_sales')
            ->groupBy('menu_id')->orderByDesc('total_qty')->limit(10)->get();

        return response()->json(compact('from','to','summary','byMethod','topMenu'));
    }
}
