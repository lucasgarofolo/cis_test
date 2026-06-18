<?php

namespace Tests\Feature;

use App\Enums\AspectType;
use App\Models\Aspect;
use App\Models\Evaluation;
use App\Models\Module;
use App\Models\Simulation;
use App\Models\SubItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private function seedSimulation(): Simulation
    {
        $module = Module::create(['name' => 'Módulo Teste', 'code' => 'A', 'order' => 1]);

        $aspectMedido = Aspect::create([
            'module_id' => $module->id,
            'name' => 'Aspecto Medido',
            'type' => AspectType::Medido,
            'max_score' => null,
            'order' => 1,
        ]);

        $sub1 = SubItem::create([
            'aspect_id' => $aspectMedido->id,
            'description' => 'Sub-item 1',
            'max_score' => 1.00,
            'order' => 1,
        ]);

        $aspectJulgamento = Aspect::create([
            'module_id' => $module->id,
            'name' => 'Aspecto Julgamento',
            'type' => AspectType::Julgamento,
            'max_score' => 2.00,
            'order' => 2,
        ]);

        $anchor = SubItem::create([
            'aspect_id' => $aspectJulgamento->id,
            'description' => 'Nível 3',
            'max_score' => 3.00,
            'order' => 1,
        ]);

        SubItem::create([
            'aspect_id' => $aspectJulgamento->id,
            'description' => 'Nível 2',
            'max_score' => 2.00,
            'order' => 2,
        ]);

        $simulation = Simulation::create([
            'module_id' => $module->id,
            'title' => 'Simulado Teste',
            'simulated_at' => now(),
            'notes' => null,
        ]);

        Evaluation::create([
            'simulation_id' => $simulation->id,
            'sub_item_id' => $sub1->id,
            'value' => 1,
            'observation' => null,
        ]);

        Evaluation::create([
            'simulation_id' => $simulation->id,
            'sub_item_id' => $anchor->id,
            'value' => 2,
            'observation' => null,
        ]);

        return $simulation;
    }

    public function test_export_returns_pdf_response(): void
    {
        $simulation = $this->seedSimulation();

        $response = $this->get(route('simulations.export', $simulation));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_export_filename_contains_simulation_title(): void
    {
        $simulation = $this->seedSimulation();

        $response = $this->get(route('simulations.export', $simulation));

        $response->assertOk();
        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('Simulado_Simulado_Teste', $disposition);
    }

    public function test_export_returns_404_for_missing_simulation(): void
    {
        $response = $this->get(route('simulations.export', 999));

        $response->assertNotFound();
    }
}
