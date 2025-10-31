<?php
// app/Http/Controllers/Waiter/OrderController.php

namespace App\Http\Controllers\Waiter;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Customer;
use App\Models\OrderItem;
use App\Models\Table;
use App\Models\Menu;
use App\Models\Promo;
use App\Models\PromoUsage;
use App\Models\KitchenStation;
use App\Models\KdsEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $r)
    {
        $uid     = auth()->id();
        $q       = trim((string) $r->query('q', ''));
        $statusQ = (string) $r->query('status', '');

        // Ambil daftar status unik (dinamis)
        $statuses = \App\Models\Order::where('waiter_id', $uid)
            ->select('status')->distinct()->pluck('status')->filter()->values();

        // ====== STAT KARTU ======
        // total
        $totalOrders = \App\Models\Order::where('waiter_id', $uid)->count();

        // draft
        $draftOrders = \App\Models\Order::where('waiter_id', $uid)
            ->where('status', 'draft')->count();

        // paid: pakai transaksi. Jika kolom paid_at ada, gunakan paid_at IS NOT NULL; kalau tidak, asal punya transaksi.
        $hasPaidAt = \Illuminate\Support\Facades\Schema::hasColumn('transactions', 'paid_at');

        $paidOrders = \App\Models\Order::where('waiter_id', $uid)
            ->whereExists(function ($sq) use ($hasPaidAt) {
                $sq->select(DB::raw(1))
                    ->from('transactions')
                    ->whereColumn('transactions.order_id', 'orders.id');
                if ($hasPaidAt) {
                    $sq->whereNotNull('transactions.paid_at');
                }
            })->count();

        // ====== LIST DATA ======
        $orders = \App\Models\Order::with(['table:id,code'])
            ->where('waiter_id', $uid)
            ->when($q !== '', function ($x) use ($q) {
                $x->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhereHas('table', fn($t) => $t->where('code', 'like', "%{$q}%"));
                });
            })
            ->when($statusQ !== '', fn($x) => $x->where('status', $statusQ))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('waiter.orders.index', compact(
            'orders',
            'q',
            'statusQ',
            'statuses',
            'totalOrders',
            'draftOrders',
            'paidOrders'
        ));
    }


    /* ========= Helpers ========= */

    private function ensureOwner(Order $order): void
    {
        if ($order->waiter_id !== auth()->id()) {
            abort(403, 'Order bukan milik Anda.');
        }
    }

    private function subtotal(Order $order): float
    {
        return (float) $order->items()->sum(DB::raw('qty * price'));
    }

    private function discountTotal(Order $order): float
    {
        return (float) $order->promos()->sum('discount_amount');
    }

    private function recalcTableStatus(int $tableId): void
    {
        if ($tableId <= 0) return;
        $hasOpen = Order::where('table_id', $tableId)
            ->whereIn('status', ['draft', 'in_progress'])
            ->exists();
        Table::where('id', $tableId)->update(['status' => $hasOpen ? 'terisi' : 'tersedia']);
    }

    /* ========= Actions ========= */

    // Mulai order dari meja
    public function store(Request $r)
    {
        $data = $r->validate([
            'table_id' => ['required', 'exists:tables,id'],
        ]);
        $tableId = (int) $data['table_id'];

        // Kalau sudah ada order aktif di meja ini (milik waiter ini), lanjutkan
        $exist = Order::where('table_id', $tableId)
            ->where('waiter_id', auth()->id())
            ->whereIn('status', ['draft', 'in_progress'])
            ->latest()->first();

        if ($exist) {
            return redirect()->route('waiter.orders.edit', $exist->id);
        }

        // Cegah konflik (meja dipakai order aktif lain)
        $conflict = Order::where('table_id', $tableId)
            ->whereIn('status', ['draft', 'in_progress'])
            ->exists();
        if ($conflict) {
            return back()->with('error', 'Meja ini sedang dipakai order lain.');
        }

        // >>> Generate order_no lebih dulu (tidak null) <<<
        $orderNo = $this->makeOrderNo();

        $order = Order::create([
            'order_no'        => $orderNo,
            'table_id'        => $tableId,
            'waiter_id'       => auth()->id(),
            'status'          => 'draft',
            'service_percent' => 0,
            'tax_percent'     => 0,
            'gratuity_percent' => 0,
            // 'ordered_at' -> biarkan null, akan terisi saat dikirim ke dapur
        ]);

        // Update status meja
        Table::where('id', $tableId)->update(['status' => 'terisi']);

        return redirect()->route('waiter.orders.edit', $order->id)->with('success', 'Order dibuat.');
    }

    private function makeOrderNo(): string
    {
        // Contoh: ORD-251008-48392
        do {
            $no = 'ORD-' . now()->format('ymd') . '-' . str_pad((string)random_int(0, 99999), 5, '0', STR_PAD_LEFT);
        } while (Order::where('order_no', $no)->exists());

        return $no;
    }

    // Halaman edit order (builder)
    public function edit(Order $order)
    {
        $this->ensureOwner($order);

        $order->load([
            'table:id,code',
            'customer:id,name,phone', // <- penting
            'items:id,order_id,menu_id,qty,price,note',
            'items.menu:id,name,category,price,photo_path',
            'promos.promo:id,code,name,type,value,min_amount,ends_at',
        ]);

        $menus = Menu::where('is_active', true)
            ->orderBy('category')->orderBy('name')
            ->get(['id', 'name', 'category', 'price', 'photo_path']);

        $subtotal = $this->subtotal($order);
        $discount = $this->discountTotal($order);
        $grand = max(0, $subtotal - $discount);
        $tables = Table::orderBy('code')->get(['id', 'code', 'status']);

        return view('waiter.orders.edit', compact('order', 'menus', 'subtotal', 'discount', 'grand', 'tables'));
    }

    // Tambah item
    public function addItem(Request $r, Order $order)
    {
        $this->ensureOwner($order);

        $data = $r->validate([
            'menu_id' => ['required', 'exists:menus,id'],
            'qty'     => ['required', 'integer', 'min:1', 'max:999'],
            'note'    => ['nullable', 'string', 'max:200'],
        ]);

        $menu = Menu::findOrFail($data['menu_id']);
        OrderItem::create([
            'order_id' => $order->id,
            'menu_id'  => $menu->id,
            'qty'      => (int) $data['qty'],
            'price'    => (float) $menu->price, // (bisa dihook ke PriceRule jika perlu)
            'note'     => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Item ditambahkan.');
    }

    // Update item (qty / note)
    public function updateItem(Request $r, Order $order, OrderItem $item)
    {
        $this->ensureOwner($order);
        abort_unless($item->order_id === $order->id, 404);

        $data = $r->validate([
            'qty'  => ['required', 'integer', 'min:0', 'max:999'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        if ((int)$data['qty'] === 0) {
            $item->delete();
        } else {
            $item->update([
                'qty'  => (int)$data['qty'],
                'note' => $data['note'] ?? null,
            ]);
        }

        return back()->with('success', 'Item diperbarui.');
    }

    // Hapus item
    public function removeItem(Request $r, Order $order, OrderItem $item)
    {
        $this->ensureOwner($order);
        abort_unless($item->order_id === $order->id, 404);

        $item->delete();
        return back()->with('success', 'Item dihapus.');
    }

    // Terapkan promo
    public function applyPromo(Request $r, Order $order)
    {
        $this->ensureOwner($order);

        $data = $r->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        $promo = Promo::where('code', $data['code'])->first();
        if (!$promo || !$promo->is_active) {
            return back()->with('error', 'Kode promo tidak valid / tidak aktif.');
        }
        $now = now();
        if (($promo->starts_at && $now->lt($promo->starts_at)) ||
            ($promo->ends_at && $now->gt($promo->ends_at))
        ) {
            return back()->with('error', 'Promo belum aktif atau sudah kedaluwarsa.');
        }
        if ($promo->max_uses && $promo->used_count >= $promo->max_uses) {
            return back()->with('error', 'Kuota promo sudah habis.');
        }

        $subtotal = $this->subtotal($order);
        if ($promo->min_amount && $subtotal < $promo->min_amount) {
            return back()->with('error', 'Belum memenuhi minimum belanja untuk promo ini.');
        }

        // hitung potongan
        $disc = 0.0;
        if ($promo->type === 'percentage') {
            $disc = round($subtotal * ($promo->value / 100));
        } else {
            $disc = min((float)$promo->value, $subtotal);
        }

        DB::transaction(function () use ($order, $promo, $disc) {
            PromoUsage::create([
                'promo_id' => $promo->id,
                'order_id' => $order->id,
                'discount_amount' => $disc,
            ]);
            $promo->increment('used_count');
        });

        return back()->with('success', 'Promo diterapkan.');
    }

    // Hapus promo usage
    public function removePromo(Request $r, Order $order, PromoUsage $usage)
    {
        $this->ensureOwner($order);
        abort_unless($usage->order_id === $order->id, 404);

        DB::transaction(function () use ($usage) {
            $promo = $usage->promo;
            $usage->delete();
            if ($promo && $promo->used_count > 0) {
                $promo->decrement('used_count');
            }
        });

        return back()->with('success', 'Promo dihapus.');
    }

    // Kirim ke Dapur (buat KdsEvent queued)
    public function sendToKitchen(Request $r, Order $order)
    {
        $this->ensureOwner($order);

        $order->load('items.menu.stations:id,name'); // ambil station per menu
        $now = Carbon::now();

        DB::transaction(function () use ($order, $now) {
            foreach ($order->items as $it) {
                $stations = $it->menu?->stations ?? collect(); // many-to-many
                if ($stations->isEmpty()) {
                    // jika menu belum di-mapping ke station, skip saja
                    continue;
                }
                foreach ($stations as $st) {
                    KdsEvent::create([
                        'order_item_id'      => $it->id,
                        'kitchen_station_id' => $st->id,
                        'status'             => 'queued',
                        'status_changed_at'  => $now,
                    ]);
                }
            }

            // set status order
            $order->status    = 'in_progress';
            $order->ordered_at = $order->ordered_at ?: $now;
            $order->save();
        });

        return back()->with('success', 'Order dikirim ke dapur.');
    }

    // Pindah meja
    public function moveTable(Request $r, Order $order)
    {
        $this->ensureOwner($order);

        $data = $r->validate([
            'table_id' => ['required', 'exists:tables,id'],
        ]);

        $old = $order->table_id;
        $new = (int) $data['table_id'];

        // Cegah konflik: meja baru sedang dipakai order aktif lain
        $conflict = Order::where('table_id', $new)
            ->whereIn('status', ['draft', 'in_progress'])
            ->where('id', '<>', $order->id)
            ->exists();
        if ($conflict) {
            return back()->with('error', 'Meja tujuan sedang dipakai order lain.');
        }

        $order->update(['table_id' => $new]);

        // Recalc status meja lama & baru
        $this->recalcTableStatus($old);
        $this->recalcTableStatus($new);

        return back()->with('success', 'Meja dipindahkan.');
    }

    public function searchCustomers(Request $r)
    {

        $q     = trim((string)$r->query('q', ''));
        $limit = min((int)$r->query('limit', 10), 50);

        // Safety: pastikan tabel ada
        if (!Schema::hasTable('customers')) {
            return response()->json([]);
        }

        $rows = Customer::query()
            ->select('id', 'name', 'phone')
            ->when($q !== '', function ($x) use ($q) {
                $x->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            ->orderByRaw("CASE WHEN name LIKE ? THEN 0 ELSE 1 END", ["%{$q}%"]) // prioritas nama yang match di depan
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(function ($c) {
                return [
                    'id'    => $c->id,
                    'name'  => (string)$c->name,
                    'phone' => (string)($c->phone ?? ''),
                    'label' => trim($c->name . ' • ' . ($c->phone ?: '—')),
                ];
            });

        return response()->json($rows);
    }

    public function assignCustomer(Request $r, Order $order)
    {
        // Pastikan waiter hanya boleh ubah order miliknya
        if ((int)$order->waiter_id !== (int)auth()->id()) {
            abort(403);
        }

        // Validasi
        $data = $r->validate([
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id'),
            ],
        ]);

        $order->customer_id = $data['customer_id'] ?? null;
        $order->save();

        // Balasan fleksibel: kalau request JSON -> json, kalau form -> redirect back
        if ($r->wantsJson()) {
            return response()->json([
                'ok' => true,
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
            ]);
        }

        return back()->with('success', 'Pelanggan berhasil diset.');
    }
}
