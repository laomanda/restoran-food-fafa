<?php

namespace App\Http\Controllers\Waiter;

use App\Http\Controllers\Controller;
use App\Models\{Order, OrderItem, Menu, PriceRule, KdsEvent, AuditLog};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class OrderItemController extends Controller
{   // POST /waiter/orders/{order}/items
    public function store(Request $request, Order $order)
    {
        $data = $request->validate([
            'menu_id' => ['required', 'exists:menus,id'],
            'qty'     => ['required', 'integer', 'min:1'],
            'note'    => ['nullable', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use ($order, $data) {
            $menu  = Menu::findOrFail($data['menu_id']);
            $price = $menu->price;

            // happy hour (price_rules)
            $dow  = Carbon::now()->dayOfWeekIso; // 1..7
            $time = Carbon::now()->format('H:i:s');
            $rule = PriceRule::where('menu_id', $menu->id)
                ->where('day_of_week', $dow)
                ->where('start_time', '<=', $time)
                ->where('end_time', '>=', $time)
                ->first();
            if ($rule) $price = $rule->price;

            $item = OrderItem::create([
                'order_id'       => $order->id,
                'menu_id'        => $menu->id,
                'qty'            => $data['qty'],
                'price'          => $price,
                'modifier_total' => 0,
                'note'           => $data['note'] ?? null,
            ]);

            if ($order->status === 'pending') {
                $order->update(['status' => 'diproses']);
            }

            // KDS antrian (kalau menu punya station)
            $station = $menu->stations()->first();
            if ($station) {
                KdsEvent::create([
                    'order_item_id'      => $item->id,
                    'kitchen_station_id' => $station->id,
                    'status'             => 'queued',
                    'status_changed_at'  => now(),
                ]);
            }

            return response()->json(['message' => 'Item ditambahkan', 'item' => $item->load('menu')], 201);
        });
    }

    // DELETE /waiter/orders/{order}/items/{item}
    public function destroy(Request $request, Order $order, OrderItem $item)
    {
        if ($item->order_id !== $order->id) {
            abort(404);
        }

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255']
        ]);

        return DB::transaction(function () use ($item, $data) {
            $item->update([
                'void_by'     => auth()->id(),
                'void_reason' => $data['reason'] ?? null,
            ]);
            $item->delete();

            AuditLog::create([
                'user_id'        => auth()->id(),
                'action'         => 'void_item',
                'reference_type' => 'OrderItem',
                'reference_id'   => $item->id,
                'payload'        => json_encode(['reason' => $data['reason'] ?? null]),
            ]);

            return response()->json(['message' => 'Item di-void']);
        });
    }
}
