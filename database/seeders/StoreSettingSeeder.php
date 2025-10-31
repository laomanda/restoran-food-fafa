<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\StoreSetting;

class StoreSettingSeeder extends Seeder
{
    public function run(): void
    {
        StoreSetting::updateOrCreate(['id'=>1], [
            'is_open' => true,
            'closed_reason' => null,
            'open_time' => null,
            'close_time' => null,
        ]);
    }
}
