<?php

namespace Database\Factories;

use App\Models\Evaluation;
use App\Models\Simulation;
use App\Models\SubItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evaluation>
 */
class EvaluationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'simulation_id' => Simulation::factory(),
            'sub_item_id' => SubItem::factory(),
            'value' => fake()->randomElement([0, 1, 2, 3]),
            'observation' => fake()->optional(0.3)->sentence(),
        ];
    }
}
