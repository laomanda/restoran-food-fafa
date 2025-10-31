<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'is_member' => fake()->boolean(30),
            'gender' => fake()->randomElement(['male','female']),
            'address' => fake()->address(),
        ];
    }
}
