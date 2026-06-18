<?php

namespace App\Http\Controllers;

use App\Enums\AspectType;
use App\Models\Evaluation;
use App\Models\Module;
use App\Models\Simulation;
use App\Models\SubItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluationController extends Controller
{
    public function upsert(Request $request): JsonResponse
    {
        $data = $request->validate([
            'simulation_id' => ['required', 'integer', 'exists:simulations,id'],
            'evaluations' => ['required', 'array'],
            'evaluations.*.sub_item_id' => ['required', 'integer', 'exists:sub_items,id'],
            'evaluations.*.value' => ['required', 'numeric', 'min:0', 'max:3'],
            'evaluations.*.observation' => ['nullable', 'string', 'max:2000'],
            'evaluations.*.max_score' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data) {
            $now = now();
            $simulationId = $data['simulation_id'];

            $maxScoreUpdates = [];
            $upsertRows = [];

            foreach ($data['evaluations'] as $item) {
                $upsertRows[] = [
                    'simulation_id' => $simulationId,
                    'sub_item_id' => $item['sub_item_id'],
                    'value' => $item['value'],
                    'observation' => $item['observation'] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (isset($item['max_score'])) {
                    $maxScoreUpdates[$item['sub_item_id']] = $item['max_score'];
                }
            }

            if (! empty($upsertRows)) {
                Evaluation::upsert($upsertRows, ['simulation_id', 'sub_item_id'], ['value', 'observation', 'updated_at']);
            }

            foreach ($maxScoreUpdates as $subItemId => $maxScore) {
                SubItem::where('id', $subItemId)->update(['max_score' => $maxScore]);
            }
        });

        $simulation = Simulation::findOrFail($data['simulation_id']);

        return response()->json($this->computeScores($simulation));
    }

    /** @return array{modules: array<int, array{id: int, name: string, score: float, max: float}>, total: array{score: float, max: float, percentage: float}} */
    private function computeScores(Simulation $simulation): array
    {
        $evaluations = $simulation->evaluations()->with('subItem.aspect')->get()->keyBy('sub_item_id');

        $modules = Module::where('id', $simulation->module_id)->with([
            'aspects' => fn ($q) => $q->ordered()->with(['subItems' => fn ($q) => $q->ordered()]),
        ])->ordered()->get();

        $totalScore = 0.0;
        $totalMax = 0.0;

        $moduleScores = $modules->map(function (Module $module) use ($evaluations, &$totalScore, &$totalMax) {
            $moduleScore = 0.0;
            $moduleMax = 0.0;

            foreach ($module->aspects as $aspect) {
                $aspectMax = (float) ($aspect->max_score ?? 0);
                $moduleMax += $aspectMax;

                if ($aspect->type === AspectType::Julgamento) {
                    $anchorSubItem = $aspect->subItems->sortByDesc('max_score')->first();
                    if ($anchorSubItem) {
                        $eval = $evaluations->get($anchorSubItem->id);
                        if ($eval && $aspectMax > 0) {
                            $moduleScore += ((float) $eval->value / 3) * $aspectMax;
                        }
                    }
                } else {
                    foreach ($aspect->subItems as $subItem) {
                        $eval = $evaluations->get($subItem->id);
                        if ($eval) {
                            $moduleScore += (float) $eval->value * (float) $subItem->max_score;
                        }
                    }
                }
            }

            $totalScore += $moduleScore;
            $totalMax += $moduleMax;

            return [
                'id' => $module->id,
                'name' => $module->name,
                'score' => round($moduleScore, 2),
                'max' => round($moduleMax, 2),
            ];
        })->values()->all();

        return [
            'modules' => $moduleScores,
            'total' => [
                'score' => round($totalScore, 2),
                'max' => round($totalMax, 2),
                'percentage' => $totalMax > 0 ? round($totalScore / $totalMax * 100, 1) : 0.0,
            ],
        ];
    }
}
