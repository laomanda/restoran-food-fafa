<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MenuFactory extends Factory
{
    public function definition(): array
    {
        $category = fake()->randomElement(['makanan','minuman','dessert']);
        $names = [
            'makanan' => ['Nasi Goreng','Ayam Bakar','Mie Goreng','Sate Ayam','Soto Ayam','Rendang','Iga Bakar'],
            'minuman' => ['Es Teh','Es Jeruk','Kopi Susu','Americano','Latte','Lemon Tea','Matcha Latte'],
            'dessert' => ['Puding Cokelat','Cheesecake','Brownies','Es Krim Vanilla','Tiramisu']
        ];
        $name = fake()->randomElement($names[$category]);

        return [
            'name' => $name,
            'category' => $category,
            'price' => fake()->numberBetween(8000, 65000),
            'photo_path' => 'images/menu/'.strtolower(str_replace(' ','_',$name)).'.jpg',
            'halal' => true,
            'allergens' => null,
            'calories' => fake()->optional()->numberBetween(80, 900),
            'is_active' => true,
        ];
    }
}
