<?php

namespace Database\Seeders;

use App\Models\Table;
use Illuminate\Database\Seeder;

class TableSeeder extends Seeder
{
    public function run(): void
    {
        Table::factory()->count(20)->create();

        Table::whereIn('id',[1,2,3])->update(['status'=>'tersedia']);
    }
}
