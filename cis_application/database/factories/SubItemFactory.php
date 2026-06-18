<?php

namespace Database\Factories;

use App\Models\Aspect;
use App\Models\SubItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubItem>
 */
class SubItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $order = 0;

        return [
            'aspect_id' => Aspect::factory(),
            'description' => fake()->sentence(6),
            'max_score' => fake()->randomElement([0.50, 1.00, 1.50, 2.00, 3.00]),
            'order' => ++$order,
        ];
    }
}
