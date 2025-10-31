<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderItemController extends Controller
{
    public function add(Request $r, int $orderId)
    {
        $data = $r->validate([
            'menu_id'        => ['required','integer'],
            'qty'            => ['required','integer','min:1'],
            'price'          => ['required','numeric','min:0'],
            'modifier_total' => ['nullable','numeric','min:0'],
            'note'           => ['nullable','string','max:255'],
        ]);

        DB::table('order_items')->insert([
            'order_id'       => $orderId,
            'menu_id'        => $data['menu_id'],
            'qty'            => $data['qty'],
            'price'          => $data['price'],
            'modifier_total' => $data['modifier_total'] ?? 0,
            'note'           => $data['note'] ?? null,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return back()->with('success','Item ditambahkan.');
    }

    public function update(Request $r, int $orderId, int $itemId)
    {
        $data = $r->validate([
            'qty'            => ['nullable','integer','min:1'],
            'price'          => ['nullable','numeric','min:0'],
            'modifier_total' => ['nullable','numeric','min:0'],
            'note'           => ['nullable','string','max:255'],
        ]);

        $upd = array_filter([
            'qty'            => $data['qty'] ?? null,
            'price'          => $data['price'] ?? null,
            'modifier_total' => $data['modifier_total'] ?? null,
            'note'           => $data['note'] ?? null,
            'updated_at'     => now(),
        ], fn($v) => !is_null($v));

        DB::table('order_items')->where('order_id',$orderId)->where('id',$itemId)->update($upd);

        return back()->with('success','Item diperbarui.');
    }

    public function remove(Request $r, int $orderId, int $itemId)
    {
        DB::table('order_items')->where('order_id',$orderId)->where('id',$itemId)->delete();
        return back()->with('success','Item dihapus.');
    }
}
