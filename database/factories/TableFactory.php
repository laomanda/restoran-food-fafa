<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TableFactory extends Factory
{
    public function definition(): array
    {
        static $i = 1;
        return [
            'code' => 'T'.str_pad($i++, 2, '0', STR_PAD_LEFT),
            'name' => fake()->randomElement([null,'Jendela','Pojok','Teras']),
            'capacity' => fake()->randomElement([2,4,6]),
            'status' => fake()->randomElement(['tersedia','terisi','dibooking']),
        ];
    }
}
