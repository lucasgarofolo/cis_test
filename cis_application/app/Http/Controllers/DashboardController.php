<?php

namespace App\Http\Controllers;

use App\Enums\AspectType;
use App\Models\Aspect;
use App\Models\Module;
use App\Models\Simulation;
use App\Models\SubItem;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $hasProva = Module::count() > 0;

        $recentSimulations = Simulation::with(['module', 'evaluations.subItem.aspect'])
            ->orderByDesc('simulated_at')
            ->limit(5)
            ->get()
            ->map(function (Simulation $sim) {
                $score = $this->computeScore($sim);
                $maxScore = $sim->module ? $this->moduleMaxScore($sim->module) : 0.0;

                return [
                    'id' => $sim->id,
                    'title' => $sim->title,
                    'simulated_at' => $sim->simulated_at->format('Y-m-d'),
                    'module' => $sim->module ? [
                        'id' => $sim->module->id,
                        'name' => $sim->module->name,
                        'code' => $sim->module->code,
                    ] : null,
                    'score' => $score,
                    'max_score' => $maxScore,
                    'percentage' => $maxScore > 0 ? round($score / $maxScore * 100, 1) : 0.0,
                ];
            })->values()->all();

        return Inertia::render('Dashboard', [
            'hasProva' => $hasProva,
            'stats' => [
                'simulations' => Simulation::count(),
                'modules' => Module::count(),
                'aspects' => Aspect::count(),
                'subItems' => SubItem::count(),
            ],
            'recentSimulations' => $recentSimulations,
        ]);
    }

    private function moduleMaxScore(Module $module): float
    {
        $medidoMax = (float) SubItem::whereHas('aspect', fn ($q) => $q->where('module_id', $module->id)->where('type', 'medido'))->sum('max_score');
        $julgamentoMax = (float) Aspect::where('module_id', $module->id)->where('type', 'julgamento')->sum('max_score');

        return round($medidoMax + $julgamentoMax, 2);
    }

    private function computeScore(Simulation $simulation): float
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
