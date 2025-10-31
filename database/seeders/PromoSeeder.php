<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\Promo;

class PromoSeeder extends Seeder
{
    public function run(): void
    {
        $now        = now();
        $monthLater = $now->copy()->addMonth();

        // 1) Sembunyikan semua promo lama dari landing (aman, tanpa hapus data & tanpa ganggu FK)
        Promo::query()->update([
            'show_on_landing' => false,
            'priority'        => 0,
            'updated_at'      => $now,
        ]);

        // 2) Data promo baru (kode dibuat tetap agar upsert bisa update)
        $data = [
            [
                'name'            => 'Diskon Pembukaan',
                'code'            => 'OPENING15',              // kode tetap
                'type'            => 'percentage',
                'value'           => 15,
                'min_amount'      => 0,
                'max_uses'        => null,
                'used_count'      => 0,
                'starts_at'       => $now->copy()->subDay(),
                'ends_at'         => $monthLater,
                'is_active'       => true,
                'show_on_landing' => true,                     // tampil di landing
                'banner_text'     => 'Grand Opening! Diskon 15% semua menu',
                'banner_color'    => 'bg-[var(--brand-yellow-50)]',
                'priority'        => 10,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'name'            => 'Hemat Lunch',
                'code'            => 'LUNCH15K',
                'type'            => 'fixed',
                'value'           => 15000,
                'min_amount'      => 70000,
                'max_uses'        => null,
                'used_count'      => 0,
                'starts_at'       => $now->copy()->subDays(2),
                'ends_at'         => $monthLater,
                'is_active'       => true,
                'show_on_landing' => true,
                'banner_text'     => 'Potongan Rp15.000 untuk jam makan siang',
                'banner_color'    => 'bg-[var(--brand-orange-50)]',
                'priority'        => 8,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'name'            => 'QRIS Cashback',
                'code'            => 'QRISCASH10',
                'type'            => 'percentage',
                'value'           => 10,
                'min_amount'      => 50000,
                'max_uses'        => 500,
                'used_count'      => 0,
                'starts_at'       => $now->copy()->subWeek(),
                'ends_at'         => $monthLater->copy()->addDays(10),
                'is_active'       => true,
                'show_on_landing' => true,
                'banner_text'     => 'Bayar QRIS, cashback 10%',
                'banner_color'    => 'bg-amber-50',
                'priority'        => 6,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'name'            => 'Member Only',
                'code'            => 'MEMBER20K',
                'type'            => 'fixed',
                'value'           => 20000,
                'min_amount'      => 100000,
                'max_uses'        => null,
                'used_count'      => 0,
                'starts_at'       => $now->copy()->subDay(),
                'ends_at'         => $monthLater,
                'is_active'       => true,
                'show_on_landing' => false, // tidak muncul di landing
                'banner_text'     => null,
                'banner_color'    => null,
                'priority'        => 0,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
        ];

        // 3) Upsert by 'code' → jika sudah ada, maka update field di bawah
        Promo::query()->upsert(
            $data,
            ['code'], // unique key
            [
                'name','type','value','min_amount','max_uses','used_count',
                'starts_at','ends_at','is_active','show_on_landing',
                'banner_text','banner_color','priority','updated_at'
            ]
        );
    }
}
