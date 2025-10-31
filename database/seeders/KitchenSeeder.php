<?php

namespace Database\Seeders;

use App\Models\KitchenStation;
use App\Models\Menu;
use Illuminate\Database\Seeder;

class KitchenSeeder extends Seeder
{
    public function run(): void
    {
        $grill  = KitchenStation::firstOrCreate(['name'=>'Grill']);
        $drink  = KitchenStation::firstOrCreate(['name'=>'Drink']);
        $dessert= KitchenStation::firstOrCreate(['name'=>'Dessert']);

        // mapping sederhana: by category
        Menu::where('category','makanan')->chunk(100, function($menus) use($grill){
            foreach ($menus as $m) { $m->stations()->syncWithoutDetaching([$grill->id]); }
        });
        Menu::where('category','minuman')->chunk(100, function($menus) use($drink){
            foreach ($menus as $m) { $m->stations()->syncWithoutDetaching([$drink->id]); }
        });
        Menu::where('category','dessert')->chunk(100, function($menus) use($dessert){
            foreach ($menus as $m) { $m->stations()->syncWithoutDetaching([$dessert->id]); }
        });
    }
}
