<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => str($name)->slug(),
            'description' => fake()->sentence(),
            'price_per_hour' => fake()->randomFloat(2, 5, 100),
            'status' => fake()->randomElement(['available', 'maintenance']),
            'specs' => ['weight' => fake()->numberBetween(1, 50) . 'kg'],
        ];
    }
}
