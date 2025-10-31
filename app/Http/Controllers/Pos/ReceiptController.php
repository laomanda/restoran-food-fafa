<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReceiptController extends Controller
{
    /**
     * GET /pos/transactions/{transaction}/receipt
     */
    public function showHtml(int $transactionId)
    {
        $tx = DB::table('transactions as t')
            ->leftJoin('orders as o', 'o.id', '=', 't.order_id')
            ->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id')
            ->leftJoin('users as u', 'u.id', '=', 't.cashier_id')
            ->selectRaw("
                t.id,
                t.subtotal,
                t.discount,
                t.tax,
                t.service_charge,
                t.gratuity,
                t.total,
                t.paid_at,
                t.payment_method,
                o.order_no,
                o.id as order_id,
                tb.code as table_code,
                u.name as cashier_name
            ")
            ->where('t.id', $transactionId)
            ->first();

        abort_unless($tx, 404);

        // Items dengan support modifier_total
        $modifierCol = Schema::hasColumn('order_items', 'modifier_total')
            ? 'oi.modifier_total'
            : '0';

        $items = DB::table('order_items as oi')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->where('oi.order_id', $tx->order_id)
            ->selectRaw("
                COALESCE(m.name, CONCAT('Menu #', oi.menu_id)) as name,
                oi.qty,
                oi.price,
                COALESCE({$modifierCol}, 0) as modifier_total
            ")
            ->orderBy('oi.id')
            ->get();

        return view('pos.receipt', compact('tx', 'items'));
    }

    /**
     * GET /pos/transactions/{transaction}/receipt.pdf
     */
    public function showPdf(int $transactionId)
    {
        $tx = DB::table('transactions as t')
            ->leftJoin('orders as o', 'o.id', '=', 't.order_id')
            ->leftJoin('tables as tb', 'tb.id', '=', 'o.table_id')
            ->leftJoin('users as u', 'u.id', '=', 't.cashier_id')
            ->selectRaw("
                t.id,
                t.subtotal,
                t.discount,
                t.tax,
                t.service_charge,
                t.gratuity,
                t.total,
                t.paid_at,
                t.payment_method,
                o.order_no,
                o.id as order_id,
                tb.code as table_code,
                u.name as cashier_name
            ")
            ->where('t.id', $transactionId)
            ->first();

        abort_unless($tx, 404);

        // Items dengan support modifier_total
        $modifierCol = Schema::hasColumn('order_items', 'modifier_total')
            ? 'oi.modifier_total'
            : '0';

        $items = DB::table('order_items as oi')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->where('oi.order_id', $tx->order_id)
            ->selectRaw("
                COALESCE(m.name, CONCAT('Menu #', oi.menu_id)) as name,
                oi.qty,
                oi.price,
                COALESCE({$modifierCol}, 0) as modifier_total
            ")
            ->orderBy('oi.id')
            ->get();

        $html = view('pos.receipt', compact('tx', 'items'))->render();

        // Jika ada DomPDF, generate PDF. Jika tidak, return HTML
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)
                ->setPaper('80mm', 'portrait');
            return $pdf->download('struk_' . $tx->id . '.pdf');
        }

        // Fallback: return HTML dengan header print
        return response($html)
            ->header('Content-Type', 'text/html; charset=utf-8');
    }
}
