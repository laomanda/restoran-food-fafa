<?php

namespace Database\Seeders;

use App\Models\{Order, OrderItem, Menu, Table, User, Customer, Transaction, Payment};
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $waiterId = User::where('role','waiter')->inRandomOrder()->value('id') ?? User::first()->id;
        $kasirIds = User::where('role','kasir')->pluck('id')->all();
        $menus    = Menu::all();
        $tableIds = Table::pluck('id')->all();
        $custIds  = Customer::pluck('id')->all();

        for ($i=0; $i<150; $i++) {
            $order = Order::create([
                'order_no' => 'ORD-'.Str::upper(Str::random(6)),
                'table_id' => fake()->randomElement($tableIds),
                'customer_id' => fake()->optional(60)->randomElement($custIds),
                'waiter_id' => $waiterId,
                'status' => fake()->randomElement(['pending','diproses','selesai','dibayar']),
                'service_percent' => 5,
                'tax_percent' => 10,
                'gratuity_percent' => fake()->boolean(20) ? 5 : 0,
                'ordered_at' => now()->subDays(rand(0,20))->subMinutes(rand(0,1440)),
            ]);

            $itemsCount = rand(2,6);
            $subtotal = 0;

            for ($j=0; $j<$itemsCount; $j++) {
                $m = $menus->random();
                $qty = rand(1,3);
                $price = $m->price;
                $subtotal += $qty * $price;

                OrderItem::create([
                    'order_id'=>$order->id, 'menu_id'=>$m->id,
                    'qty'=>$qty, 'price'=>$price,
                    'modifier_total'=>0, 'note'=>fake()->optional(30)->randomElement(['pedas','tanpa gula','less ice'])
                ]);
            }

            // jika status dibayar → buat transaksi + payments
            if ($order->status === 'dibayar') {
                $service = round($subtotal * ($order->service_percent/100), 2);
                $tax     = round(($subtotal + $service) * ($order->tax_percent/100), 2);
                $gratuity= round($subtotal * ($order->gratuity_percent/100), 2);
                $total   = $subtotal + $service + $tax + $gratuity;

                $trx = Transaction::create([
                    'order_id'=>$order->id,
                    'cashier_id'=>fake()->randomElement($kasirIds) ?: $waiterId,
                    'subtotal'=>$subtotal,
                    'discount'=>0,
                    'tax'=>$tax,
                    'service_charge'=>$service,
                    'gratuity'=>$gratuity,
                    'total'=>$total,
                    'paid_at'=>now()->subDays(rand(0,20))->subMinutes(rand(0,1440)),
                ]);

                // multi payment 1–2 metode
                $methods = fake()->randomElements(['cash','qris','ewallet','transfer'], rand(1,2));
                $remaining = $total;
                foreach ($methods as $k => $method) {
                    $amount = ($k === array_key_last($methods)) ? $remaining : round($total * fake()->randomFloat(2, 0.3, 0.7), 2);
                    $remaining -= $amount;
                    Payment::create([
                        'transaction_id'=>$trx->id,
                        'method'=>$method,
                        'amount'=>$amount,
                        'ref_no'=> $method === 'cash' ? null : strtoupper(Str::random(10)),
                    ]);
                }
            }
        }
    }
}
