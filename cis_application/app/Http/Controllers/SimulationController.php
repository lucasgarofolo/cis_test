<?php

namespace App\Http\Controllers;

use App\Enums\AspectType;
use App\Models\Aspect;
use App\Models\Module;
use App\Models\Simulation;
use App\Models\SubItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SimulationController extends Controller
{
    public function index(): Response
    {
        $simulations = Simulation::with(['module', 'evaluations.subItem.aspect'])->orderByDesc('simulated_at')->get();

        $simulationsData = $simulations->map(function (Simulation $sim) {
            $score = $this->computeTotalScore($sim);
            $maxScore = $sim->module ? $this->moduleMaxScore($sim->module) : 0.0;

            return [
                'id' => $sim->id,
                'title' => $sim->title,
                'simulated_at' => $sim->simulated_at->format('Y-m-d'),
                'notes' => $sim->notes,
                'module' => $sim->module ? [
                    'id' => $sim->module->id,
                    'name' => $sim->module->name,
                    'code' => $sim->module->code,
                ] : null,
                'score' => $score,
                'max_score' => $maxScore,
                'percentage' => $maxScore > 0 ? round($score / $maxScore * 100, 1) : 0,
            ];
        });

        return Inertia::render('Simulation/Index', [
            'simulations' => $simulationsData,
            'modules' => Module::ordered()->get(['id', 'name', 'code']),
            'hasProva' => Module::count() > 0,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            [
                'module_id' => ['required', 'integer', 'exists:modules,id'],
                'title' => ['required', 'string', 'max:255'],
                'simulated_at' => ['required', 'date'],
                'notes' => ['nullable', 'string'],
            ],
            [
                'module_id.required' => 'Selecione o Sub a ser avaliado.',
                'module_id.exists' => 'O Sub selecionado é inválido.',
                'title.required' => 'O título é obrigatório.',
                'title.max' => 'O título não pode ter mais de 255 caracteres.',
                'simulated_at.required' => 'A data é obrigatória.',
                'simulated_at.date' => 'A data informada é inválida.',
            ]
        );

        $simulation = Simulation::create($data);

        return redirect()->route('simulations.show', $simulation);
    }

    public function show(Simulation $simulation): Response
    {
        $evaluations = $simulation->evaluations()->get()->keyBy('sub_item_id');

        $structure = Module::where('id', $simulation->module_id)->with([
            'aspects' => fn ($q) => $q->ordered()->with([
                'subItems' => fn ($q) => $q->ordered(),
            ]),
        ])->ordered()->get()->map(function (Module $module) use ($evaluations) {
            return [
                'id' => $module->id,
                'name' => $module->name,
                'code' => $module->code,
                'order' => $module->order,
                'aspects' => $module->aspects->map(function (Aspect $aspect) use ($evaluations) {
                    $effectiveMaxScore = $aspect->type === AspectType::Medido
                        ? (float) $aspect->subItems->sum('max_score')
                        : (float) ($aspect->max_score ?? 0);

                    $base = [
                        'id' => $aspect->id,
                        'name' => $aspect->name,
                        'type' => $aspect->type->value,
                        'order' => $aspect->order,
                        'max_score' => $effectiveMaxScore,
                    ];

                    if ($aspect->type === AspectType::Julgamento) {
                        $anchorSubItem = $aspect->subItems->sortByDesc('max_score')->first();
                        $anchorId = $anchorSubItem?->id;
                        $eval = $anchorId ? $evaluations->get($anchorId) : null;

                        return array_merge($base, [
                            'anchor_sub_item_id' => $anchorId,
                            'sub_items' => $aspect->subItems->map(fn (SubItem $s) => [
                                'id' => $s->id,
                                'description' => $s->description,
                                'max_score' => (float) $s->max_score,
                                'order' => $s->order,
                            ])->values()->all(),
                            'evaluation' => $eval ? [
                                'value' => (int) $eval->value,
                                'observation' => $eval->observation,
                            ] : null,
                        ]);
                    }

                    return array_merge($base, [
                        'sub_items' => $aspect->subItems->map(function (SubItem $s) use ($evaluations) {
                            $eval = $evaluations->get($s->id);

                            return [
                                'id' => $s->id,
                                'description' => $s->description,
                                'max_score' => (float) $s->max_score,
                                'order' => $s->order,
                                'evaluation' => $eval ? [
                                    'value' => (int) $eval->value,
                                    'observation' => $eval->observation,
                                ] : null,
                            ];
                        })->values()->all(),
                    ]);
                })->values()->all(),
            ];
        })->values()->all();

        return Inertia::render('Simulation/Show', [
            'simulation' => [
                'id' => $simulation->id,
                'title' => $simulation->title,
                'simulated_at' => $simulation->simulated_at->format('Y-m-d'),
                'notes' => $simulation->notes,
            ],
            'structure' => $structure,
        ]);
    }

    private function moduleMaxScore(Module $module): float
    {
        $medidoMax = (float) SubItem::whereHas('aspect', fn ($q) => $q->where('module_id', $module->id)->where('type', 'medido'))->sum('max_score');
        $julgamentoMax = (float) Aspect::where('module_id', $module->id)->where('type', 'julgamento')->sum('max_score');

        return round($medidoMax + $julgamentoMax, 2);
    }

    public function destroy(Simulation $simulation): RedirectResponse
    {
        $simulation->delete();

        return redirect()->route('simulations.index');
    }

    private function computeTotalScore(Simulation $simulation): float
    {
        $score = 0.0;

        $evaluations = $simulation->relationLoaded('evaluations')
            ? $simulation->evaluations
            : $simulation->evaluations()->with('subItem.aspect')->get();

        foreach ($evaluations as $eval) {
            $subItem = $eval->subItem;
            if (! $subItem) {
                continue;
            }
            $aspect = $subItem->aspect;
            if (! $aspect) {
                continue;
            }

            if ($aspect->type === AspectType::Julgamento) {
                $score += ((float) $eval->value / 3) * (float) ($aspect->max_score ?? 0);
            } else {
                $score += (float) $eval->value * (float) $subItem->max_score;
            }
        }

        return round($score, 2);
    }
}
