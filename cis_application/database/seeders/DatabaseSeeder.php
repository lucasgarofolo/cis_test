<?php

namespace Database\Seeders;

use App\Enums\AspectType;
use App\Models\Aspect;
use App\Models\Evaluation;
use App\Models\Module;
use App\Models\Simulation;
use App\Models\SubItem;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Módulo A1 com 3 aspectos de tipos variados
        $module = Module::create(['name' => 'Módulo A1 – Demandas Gerais', 'order' => 1]);

        $aspectMedido1 = Aspect::create([
            'module_id' => $module->id,
            'name' => 'Demandas Gerais: Entrega do repositório',
            'type' => AspectType::Medido,
            'order' => 1,
        ]);

        SubItem::create(['aspect_id' => $aspectMedido1->id, 'description' => 'Repositório entregue no prazo', 'max_score' => 1.00, 'order' => 1]);
        SubItem::create(['aspect_id' => $aspectMedido1->id, 'description' => 'README presente e legível', 'max_score' => 0.50, 'order' => 2]);
        SubItem::create(['aspect_id' => $aspectMedido1->id, 'description' => 'Arquivo .gitignore configurado', 'max_score' => 0.50, 'order' => 3]);

        $aspectJulgamento1 = Aspect::create([
            'module_id' => $module->id,
            'name' => 'Qualidade do Código',
            'type' => AspectType::Julgamento,
            'order' => 2,
        ]);

        SubItem::create(['aspect_id' => $aspectJulgamento1->id, 'description' => 'Organização e legibilidade do código', 'max_score' => 3.00, 'order' => 1]);
        SubItem::create(['aspect_id' => $aspectJulgamento1->id, 'description' => 'Nomenclatura de variáveis e funções', 'max_score' => 2.00, 'order' => 2]);
        SubItem::create(['aspect_id' => $aspectJulgamento1->id, 'description' => 'Ausência de código duplicado', 'max_score' => 1.50, 'order' => 3]);

        $aspectMedido2 = Aspect::create([
            'module_id' => $module->id,
            'name' => 'Testes Automatizados',
            'type' => AspectType::Medido,
            'order' => 3,
        ]);

        SubItem::create(['aspect_id' => $aspectMedido2->id, 'description' => 'Testes unitários presentes', 'max_score' => 1.00, 'order' => 1]);
        SubItem::create(['aspect_id' => $aspectMedido2->id, 'description' => 'Todos os testes passam', 'max_score' => 2.00, 'order' => 2]);

        // 2 simulados com avaliações para cada sub-item
        $allSubItems = SubItem::all();

        $simulation1 = Simulation::create([
            'title' => 'Simulado 1',
            'simulated_at' => now()->subDays(14),
            'notes' => 'Primeiro simulado de aquecimento. Competidor ainda com dificuldades na qualidade do código.',
        ]);

        foreach ($allSubItems as $subItem) {
            Evaluation::create([
                'simulation_id' => $simulation1->id,
                'sub_item_id' => $subItem->id,
                'value' => fake()->randomElement([0, 1, 1, 2]),
                'observation' => null,
            ]);
        }

        $simulation2 = Simulation::create([
            'title' => 'Simulado 2',
            'simulated_at' => now()->subDays(7),
            'notes' => 'Segunda tentativa com melhora perceptível nos itens de julgamento.',
        ]);

        foreach ($allSubItems as $subItem) {
            Evaluation::create([
                'simulation_id' => $simulation2->id,
                'sub_item_id' => $subItem->id,
                'value' => fake()->randomElement([1, 2, 2, 3]),
                'observation' => null,
            ]);
        }
    }
}
