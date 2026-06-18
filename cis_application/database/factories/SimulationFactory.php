<?php

namespace Database\Factories;

use App\Models\Module;
use App\Models\Simulation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Simulation>
 */
class SimulationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'title' => 'Simulado '.fake()->numberBetween(1, 10),
            'simulated_at' => fake()->dateTimeBetween('-3 months', 'now'),
            'notes' => fake()->optional(0.5)->paragraph(),
        ];
    }
}
