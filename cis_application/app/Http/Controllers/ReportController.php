<?php

namespace App\Http\Controllers;

use App\Enums\AspectType;
use App\Models\Module;
use App\Models\Simulation;
use Illuminate\Contracts\Support\Responsable;
use Spatie\LaravelPdf\Facades\Pdf;

class ReportController extends Controller
{
    public function export(Simulation $simulation): Responsable
    {
        $evaluations = $simulation->evaluations()->with('subItem.aspect')->get()->keyBy('sub_item_id');

        $modules = Module::where('id', $simulation->module_id)->with([
            'aspects' => fn ($q) => $q->ordered()->with(['subItems' => fn ($q) => $q->ordered()]),
        ])->ordered()->get();

        $totalScore = 0.0;
        $totalMax = 0.0;

        $reportModules = $modules->map(function (Module $module) use ($evaluations, &$totalScore, &$totalMax) {
            $moduleScore = 0.0;
            $moduleMax = 0.0;
            $rows = [];

            foreach ($module->aspects as $aspect) {
                if ($aspect->type === AspectType::Julgamento) {
                    $aspectMax = (float) ($aspect->max_score ?? 0);
                    $moduleMax += $aspectMax;

                    $anchorSubItem = $aspect->subItems->sortByDesc('max_score')->first();
                    $eval = $anchorSubItem ? $evaluations->get($anchorSubItem->id) : null;
                    $obtained = 0.0;
                    if ($eval && $aspectMax > 0) {
                        $obtained = round(((float) $eval->value / 3) * $aspectMax, 2);
                        $moduleScore += $obtained;
                    }

                    $rows[] = [
                        'aspect' => $aspect->name,
                        'sub_item' => $anchorSubItem?->description ?? '—',
                        'type' => 'Julgamento',
                        'max' => $aspectMax,
                        'obtained' => $obtained,
                        'percentage' => $aspectMax > 0 ? round($obtained / $aspectMax * 100, 1) : 0.0,
                    ];
                } else {
                    $moduleMax += (float) $aspect->subItems->sum('max_score');

                    foreach ($aspect->subItems as $subItem) {
                        $subMax = (float) $subItem->max_score;
                        $eval = $evaluations->get($subItem->id);
                        $obtained = $eval ? round((float) $eval->value * $subMax, 2) : 0.0;
                        $moduleScore += $obtained;

                        $rows[] = [
                            'aspect' => $aspect->name,
                            'sub_item' => $subItem->description,
                            'type' => 'Medido',
                            'max' => $subMax,
                            'obtained' => $obtained,
                            'percentage' => $subMax > 0 ? round($obtained / $subMax * 100, 1) : 0.0,
                        ];
                    }
                }
            }

            $totalScore += $moduleScore;
            $totalMax += $moduleMax;

            return [
                'name' => $module->name,
                'score' => round($moduleScore, 2),
                'max' => round($moduleMax, 2),
                'percentage' => $moduleMax > 0 ? round($moduleScore / $moduleMax * 100, 1) : 0.0,
                'rows' => $rows,
            ];
        })->values()->all();

        $data = [
            'simulation' => $simulation,
            'modules' => $reportModules,
            'total' => [
                'score' => round($totalScore, 2),
                'max' => round($totalMax, 2),
                'percentage' => $totalMax > 0 ? round($totalScore / $totalMax * 100, 1) : 0.0,
            ],
        ];

        $filename = 'Simulado_'.str_replace(' ', '_', $simulation->title).'_'.$simulation->simulated_at->format('Y-m-d').'.pdf';

        return Pdf::view('pdf.simulation-report', $data)
            ->format('a4')
            ->margins(20, 20, 20, 20)
            ->download($filename);
    }
}
