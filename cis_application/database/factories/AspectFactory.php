<?php

namespace Database\Factories;

use App\Enums\AspectType;
use App\Models\Aspect;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aspect>
 */
class AspectFactory extends Factory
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
            'module_id' => Module::factory(),
            'name' => fake()->sentence(4, false),
            'type' => fake()->randomElement(AspectType::cases()),
            'order' => ++$order,
        ];
    }

    public function medido(): static
    {
        return $this->state(['type' => AspectType::Medido]);
    }

    public function julgamento(): static
    {
        return $this->state(['type' => AspectType::Julgamento]);
    }
}
