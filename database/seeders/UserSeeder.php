<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // akun inti (password: password)
        User::updateOrCreate(['email'=>'admin@resto.test'], ['name'=>'Admin', 'password'=>bcrypt('password'), 'role'=>'administrator']);
        User::updateOrCreate(['email'=>'waiter@resto.test'], ['name'=>'Waiter', 'password'=>bcrypt('password'), 'role'=>'waiter']);
        User::updateOrCreate(['email'=>'kasir@resto.test'],  ['name'=>'Kasir',  'password'=>bcrypt('password'), 'role'=>'kasir']);
        User::updateOrCreate(['email'=>'owner@resto.test'],  ['name'=>'Owner',  'password'=>bcrypt('password'), 'role'=>'owner']);

        // staf tambahan
        User::factory(6)->create();
    }
}
