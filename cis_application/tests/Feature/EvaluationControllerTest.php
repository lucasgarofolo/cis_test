<?php

namespace Tests\Feature;

use App\Enums\AspectType;
use App\Models\Aspect;
use App\Models\Module;
use App\Models\Simulation;
use App\Models\SubItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_upsert_computes_module_max_from_sub_items_when_aspect_max_score_is_null(): void
    {
        $module = Module::create(['name' => 'Módulo A', 'code' => 'A', 'order' => 1]);

        $aspect = Aspect::create([
            'module_id' => $module->id,
            'name' => 'Aspecto Medido Sem Max',
            'type' => AspectType::Medido,
            'max_score' => null,
            'order' => 1,
        ]);
        $subItem = SubItem::create([
            'aspect_id' => $aspect->id,
            'description' => 'Sub-item 1',
            'max_score' => 1.50,
            'order' => 1,
        ]);

        $simulation = Simulation::create([
            'module_id' => $module->id,
            'title' => 'Simulado A',
            'simulated_at' => now(),
            'notes' => null,
        ]);

        $response = $this->postJson(route('evaluations.upsert'), [
            'simulation_id' => $simulation->id,
            'evaluations' => [
                ['sub_item_id' => $subItem->id, 'value' => 1, 'observation' => null],
            ],
        ]);

        $response->assertOk();
        $response->assertJson([
            'total' => [
                'score' => 1.5,
                'max' => 1.5,
                'percentage' => 100.0,
            ],
        ]);
    }
}
