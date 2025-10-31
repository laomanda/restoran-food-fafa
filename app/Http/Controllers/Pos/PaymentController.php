<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class PaymentController extends Controller
{
    private function methodColumn(): string
    {
        if (Schema::hasColumn('transactions', 'payment_method')) return 'payment_method';
        if (Schema::hasColumn('transactions', 'method')) return 'method';
        return 'payment_method';
    }

    private function txColExists(string $col): bool
    {
        return Schema::hasColumn('transactions', $col);
    }

    private function orderPercents(int $orderId): array
    {
        $row = DB::table('orders')->where('id', $orderId)->first(['service_percent','tax_percent']);
        return [
            'service' => (float)($row->service_percent ?? 0),
            'tax'     => (float)($row->tax_percent ?? 0),
        ];
    }

    private function sumDiscountFrom(string $table, string $fk, int $orderId): float
    {
        if (!Schema::hasTable($table)) return 0.0;

        $cols = collect(['discount_amount','discount_value','discount','amount','value','nominal'])
            ->filter(fn($c) => Schema::hasColumn($table, $c))->values();

        if ($cols->isEmpty()) return 0.0;

        $coalesce = 'COALESCE(' . $cols->implode(',') . ',0)';
        return (float) DB::table($table)->where($fk, $orderId)->sum(DB::raw($coalesce));
    }

    private function orderDiscountTotal(int $orderId): float
    {
        return $this->sumDiscountFrom('promo_usages','order_id',$orderId)
             + $this->sumDiscountFrom('order_promos','order_id',$orderId);
    }

    /** POST /pos/orders/{order}/close-bill */
    public function closeBill(Request $r, int $orderId)
    {
        // Cegah double-payment
        if ($existing = DB::table('transactions')->where('order_id',$orderId)->first(['id'])) {
            return redirect()->route('pos.transactions.receipt.html', $existing->id)
                ->with('info','Order ini sudah dibayar sebelumnya.');
        }

        $v = $r->validate([
            'method'      => ['required','string','max:30'],
            'paid_amount' => ['nullable','numeric','min:0'],
            'note'        => ['nullable','string','max:255'],
        ]);

        // Ambil item
        $items = DB::table('order_items')->where('order_id',$orderId)->get(['qty','price','modifier_total']);
        if ($items->isEmpty()) {
            return back()->with('error','Order tidak memiliki item.');
        }

        // Hitung subtotal (qty*price + modifier_total)
        $subtotal = $items->reduce(function($sum,$it){
            return $sum + ($it->qty * $it->price) + (float)($it->modifier_total ?? 0);
        }, 0.0);

        // Diskon + service/tax
        $discount = $this->orderDiscountTotal($orderId);
        $perc     = $this->orderPercents($orderId);
        $service  = round($subtotal * ($perc['service']/100), 2);
        $taxBase  = max(0, $subtotal - $discount + $service);
        $tax      = round($taxBase * ($perc['tax']/100), 2);
        $grand    = max(0, $subtotal - $discount + $service + $tax);

        $paidAmount = (float)($v['paid_amount'] ?? 0);
        if ($paidAmount <= 0) $paidAmount = $grand;
        $change = max(0, $paidAmount - $grand);

        // Build data transaksi sesuai kolom yang ADA
        $data = [
            'order_id'                        => $orderId,
            $this->methodColumn()             => $v['method'],
            'paid_at'                         => Carbon::now(),
            'created_at'                      => Carbon::now(),
            'updated_at'                      => Carbon::now(),
        ];
        if ($this->txColExists('subtotal'))       $data['subtotal']       = $subtotal;
        if ($this->txColExists('discount_total')) $data['discount_total'] = $discount;
        if ($this->txColExists('service_total'))  $data['service_total']  = $service;
        if ($this->txColExists('tax_total'))      $data['tax_total']      = $tax;
        if ($this->txColExists('total'))          $data['total']          = $grand;
        if ($this->txColExists('grand_total'))    $data['grand_total']    = $grand;
        if ($this->txColExists('paid_amount'))    $data['paid_amount']    = $paidAmount;
        if ($this->txColExists('change_amount'))  $data['change_amount']  = $change;
        if ($this->txColExists('cashier_id') && Auth::id()) $data['cashier_id'] = Auth::id();
        if ($this->txColExists('note') && !empty($v['note'])) $data['note'] = $v['note'];

        // Simpan atomic
        $txId = DB::transaction(function () use ($data, $orderId) {
            $id = DB::table('transactions')->insertGetId($data);

            DB::table('orders')->where('id',$orderId)->update([
                'status'     => 'paid',
                'updated_at' => Carbon::now(),
            ]);

            // Kosongkan meja → enum kamu pakai 'tersedia'
            $tableId = DB::table('orders')->where('id',$orderId)->value('table_id');
            if ($tableId && Schema::hasTable('tables') && Schema::hasColumn('tables','status')) {
                DB::table('tables')->where('id',$tableId)->update([
                    'status'     => 'tersedia',
                    'updated_at' => Carbon::now(),
                ]);
            }

            return $id;
        });

        return redirect()->route('pos.transactions.receipt.html', $txId)
            ->with('success','Pembayaran berhasil.');
    }
}
