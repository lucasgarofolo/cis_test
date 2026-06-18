<?php

namespace Database\Factories;

use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $order = 0;

        $code = strtoupper(fake()->bothify('?#'));

        return [
            'name' => 'Módulo '.$code,
            'code' => $code,
            'order' => ++$order,
        ];
    }
}
