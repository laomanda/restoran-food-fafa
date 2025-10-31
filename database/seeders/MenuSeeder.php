<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // bikin variasi terkontrol + random
        $fixed = [
            ['name'=>'Nasi Goreng Spesial','category'=>'makanan','price'=>28000],
            ['name'=>'Ayam Bakar Madu','category'=>'makanan','price'=>35000],
            ['name'=>'Iga Bakar','category'=>'makanan','price'=>65000],
            ['name'=>'Kopi Susu','category'=>'minuman','price'=>22000],
            ['name'=>'Americano','category'=>'minuman','price'=>18000],
            ['name'=>'Es Teh Manis','category'=>'minuman','price'=>8000],
            ['name'=>'Cheesecake','category'=>'dessert','price'=>25000],
            ['name'=>'Brownies','category'=>'dessert','price'=>18000],
        ];
        foreach ($fixed as $f) {
            Menu::firstOrCreate(['name'=>$f['name']], $f + ['is_active'=>true,'halal'=>true]);
        }

        Menu::factory()->count(32)->create();
    }
}
