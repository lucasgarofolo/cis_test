<?php

namespace Tests\Feature;

use App\Enums\AspectType;
use App\Models\Aspect;
use App\Models\Module;
use App\Models\Simulation;
use App\Models\SubItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SimulationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_requires_module_id(): void
    {
        $response = $this->post(route('simulations.store'), [
            'title' => 'Simulado Sem Módulo',
            'simulated_at' => now()->format('Y-m-d'),
        ]);

        $response->assertSessionHasErrors('module_id');
        $this->assertDatabaseCount('simulations', 0);
    }

    public function test_store_creates_simulation_scoped_to_selected_module(): void
    {
        $module = Module::create(['name' => 'Módulo A', 'code' => 'A', 'order' => 1]);

        $response = $this->post(route('simulations.store'), [
            'module_id' => $module->id,
            'title' => 'Simulado A',
            'simulated_at' => now()->format('Y-m-d'),
        ]);

        $simulation = Simulation::first();
        $response->assertRedirect(route('simulations.show', $simulation));
        $this->assertSame($module->id, $simulation->module_id);
    }

    public function test_show_only_includes_aspects_from_the_simulations_own_module(): void
    {
        $moduleA = Module::create(['name' => 'Módulo A', 'code' => 'A', 'order' => 1]);
        $moduleB = Module::create(['name' => 'Módulo B', 'code' => 'B', 'order' => 2]);

        $aspectA = Aspect::create([
            'module_id' => $moduleA->id,
            'name' => 'Aspecto do Módulo A',
            'type' => AspectType::Medido,
            'max_score' => null,
            'order' => 1,
        ]);
        SubItem::create([
            'aspect_id' => $aspectA->id,
            'description' => 'Sub-item A',
            'max_score' => 1.00,
            'order' => 1,
        ]);

        $aspectB = Aspect::create([
            'module_id' => $moduleB->id,
            'name' => 'Aspecto do Módulo B',
            'type' => AspectType::Medido,
            'max_score' => null,
            'order' => 1,
        ]);
        SubItem::create([
            'aspect_id' => $aspectB->id,
            'description' => 'Sub-item B',
            'max_score' => 1.00,
            'order' => 1,
        ]);

        $simulation = Simulation::create([
            'module_id' => $moduleA->id,
            'title' => 'Simulado A',
            'simulated_at' => now(),
            'notes' => null,
        ]);

        $response = $this->get(route('simulations.show', $simulation));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Simulation/Show')
            ->has('structure', 1)
            ->where('structure.0.code', 'A')
        );
    }

    public function test_show_derives_medido_aspect_max_score_from_sub_items_when_aspect_max_score_is_null(): void
    {
        $module = Module::create(['name' => 'Módulo A', 'code' => 'A', 'order' => 1]);

        $aspect = Aspect::create([
            'module_id' => $module->id,
            'name' => 'Aspecto Medido Sem Max',
            'type' => AspectType::Medido,
            'max_score' => null,
            'order' => 1,
        ]);
        SubItem::create([
            'aspect_id' => $aspect->id,
            'description' => 'Sub-item 1',
            'max_score' => 1.50,
            'order' => 1,
        ]);
        SubItem::create([
            'aspect_id' => $aspect->id,
            'description' => 'Sub-item 2',
            'max_score' => 0.75,
            'order' => 2,
        ]);

        $simulation = Simulation::create([
            'module_id' => $module->id,
            'title' => 'Simulado A',
            'simulated_at' => now(),
            'notes' => null,
        ]);

        $response = $this->get(route('simulations.show', $simulation));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Simulation/Show')
            ->where('structure.0.aspects.0.max_score', 2.25)
        );
    }

    public function test_index_passes_modules_for_the_create_form(): void
    {
        Module::create(['name' => 'Módulo A', 'code' => 'A', 'order' => 1]);
        Module::create(['name' => 'Módulo B', 'code' => 'B', 'order' => 2]);

        $response = $this->get(route('simulations.index'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Simulation/Index')
            ->has('modules', 2)
        );
    }
}
