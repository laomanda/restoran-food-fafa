<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\{Order, Promo, PromoUsage};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PromoController extends Controller
{
    public function store(Request $request, Order $order)
    {
        $data = $request->validate(['code' => ['required','string']]);

        return DB::transaction(function () use ($order, $data) {
            $promo = Promo::where('code',$data['code'])
                ->where('is_active',true)
                ->where(fn($q)=>$q->whereNull('starts_at')->orWhere('starts_at','<=',now()))
                ->where(fn($q)=>$q->whereNull('ends_at')->orWhere('ends_at','>=',now()))
                ->lockForUpdate()
                ->first();

            if (!$promo) {
                return response()->json(['message'=>'Promo tidak valid/aktif'], 422);
            }

            $existingUsage = PromoUsage::where('promo_id',$promo->id)->where('order_id',$order->id)->first();

            if ($promo->max_uses !== null && $promo->used_count >= $promo->max_uses && !$existingUsage) {
                return response()->json(['message'=>'Promo sudah mencapai batas penggunaan'], 422);
            }

            $subtotal = $order->items()->sum(DB::raw('(qty * (price + COALESCE(modifier_total,0)))'));

            if (($promo->min_amount ?? 0) > $subtotal) {
                return response()->json(['message'=>'Belum memenuhi minimum transaksi'], 422);
            }

            $discount = $promo->type === 'percentage'
                ? round($subtotal * ($promo->value/100), 2)
                : min($promo->value, $subtotal);

            $usage = PromoUsage::updateOrCreate(
                ['promo_id'=>$promo->id,'order_id'=>$order->id],
                ['discount_amount'=>$discount]
            );

            if ($usage->wasRecentlyCreated) {
                $promo->increment('used_count');
            }

            return response()->json([
                'message'  => 'Promo diterapkan',
                'promo'    => $promo->only(['code','type','value','max_uses','used_count']),
                'discount' => $discount,
            ]);
        });
    }

    public function destroy(Order $order, PromoUsage $usage)
    {
        return DB::transaction(function () use ($order, $usage) {
            if ($usage->order_id !== $order->id) {
                abort(404);
            }
            $promoId = $usage->promo_id;
            $usage->delete();

            // turunkan counter jika kamu betul-betul memakainya sebagai limiter global
            \App\Models\Promo::where('id',$promoId)->decrement('used_count');

            return response()->json(['message'=>'Promo dibatalkan']);
        });
    }
}
