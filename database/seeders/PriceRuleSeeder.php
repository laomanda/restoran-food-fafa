<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\PriceRule;
use Illuminate\Database\Seeder;

class PriceRuleSeeder extends Seeder
{
    public function run(): void
    {
        // Happy hour 14:00–17:00 untuk minuman (diskon jadi 80% harga)
        $drinkMenus = Menu::where('category','minuman')->inRandomOrder()->limit(20)->get();
        foreach ($drinkMenus as $m) {
            for ($d=1; $d<=7; $d++) {
                PriceRule::updateOrCreate([
                    'menu_id'=>$m->id,
                    'day_of_week'=>$d,
                    'start_time'=>'14:00:00',
                    'end_time'  =>'17:00:00',
                ],[
                    'price'=>round($m->price * 0.8, 2),
                ]);
            }
        }
    }
}
