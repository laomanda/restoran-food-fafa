<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LandingController extends Controller
{
    /**
     * GET /public/store-status
     * Mengembalikan status toko (buka/tutup)
     */
    public function storeStatus()
    {
        $storeSetting = StoreSetting::current();

        return response()->json([
            'is_open' => (bool) ($storeSetting->is_open ?? false),
            'closed_reason' => $storeSetting->closed_reason ?? null,
        ]);
    }

    /**
     * GET /public/promos
     * Mengembalikan daftar promo aktif untuk landing page
     */
    public function promos()
    {
        $today = now();

        $promos = Promo::query()
            ->where('is_active', true)
            ->where('show_on_landing', true)
            ->where(function ($query) use ($today) {
                $query->whereNull('starts_at')
                      ->orWhere('starts_at', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('ends_at')
                      ->orWhere('ends_at', '>=', $today);
            })
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $items = $promos->map(function ($promo) use ($today) {
            // Tentukan status promo
            $status = 'active';
            if ($promo->starts_at && $today->lt($promo->starts_at)) {
                $status = 'upcoming';
            } elseif ($promo->ends_at && $today->gt($promo->ends_at)) {
                $status = 'expired';
            }

            return [
                'id' => $promo->id,
                'name' => $promo->name,
                'code' => $promo->code,
                'banner_text' => $promo->banner_text ?? ('Promo: ' . $promo->name),
                'banner_color' => $promo->banner_color ?? 'bg-yellow-50',
                'priority' => $promo->priority ?? 0,
                'status' => $status,
                'starts_at' => $promo->starts_at?->toIso8601String(),
                'ends_at' => $promo->ends_at?->toIso8601String(),
            ];
        });

        return response()->json(['items' => $items]);
    }

    /**
     * GET /public/menu-popular?days=30&limit=6
     * Mengembalikan menu populer berdasarkan penjualan
     */
    public function popularMenus(Request $request)
    {
        $days = max(1, (int) $request->query('days', 30));
        $limit = max(1, min(30, (int) $request->query('limit', 6)));
        $startDate = now()->subDays($days)->startOfDay();

        $popularMenus = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('transactions', 'transactions.order_id', '=', 'orders.id')
            ->join('menus', 'menus.id', '=', 'order_items.menu_id')
            ->where('transactions.paid_at', '>=', $startDate)
            ->select(
                'menus.id',
                'menus.name',
                'menus.price',
                'menus.photo_path',
                DB::raw('SUM(order_items.qty) as sold_qty')
            )
            ->groupBy('menus.id', 'menus.name', 'menus.price', 'menus.photo_path')
            ->orderByDesc('sold_qty')
            ->limit($limit)
            ->get();

        $items = $popularMenus->map(function ($menu) {
            return [
                'id' => $menu->id,
                'name' => $menu->name,
                'price' => $menu->price,
                'sold_qty' => $menu->sold_qty,
                'photo_url' => $menu->photo_path
                    ? asset('storage/' . $menu->photo_path)
                    : asset('assets/placeholder-menu.jpg'),
            ];
        });

        return response()->json(['items' => $items]);
    }
}
