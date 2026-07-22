<?php

namespace App\Http\Controllers;

use App\Imports\ProvaImport;
use App\Models\Module;
use App\Models\SubItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class ImportController extends Controller
{
    public function index(): Response
    {
        $modules = Module::ordered()->withCount('aspects')->get()->map(fn (Module $module) => [
            'id' => $module->id,
            'name' => $module->name,
            'code' => $module->code,
            'aspects' => $module->aspects_count,
            'sub_items' => SubItem::whereHas('aspect', fn ($q) => $q->where('module_id', $module->id))->count(),
        ]);

        return Inertia::render('Import', [
            'modules' => $modules,
            'importResult' => session('importResult'),
            'importError' => session('importError'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            [
                'module_id' => ['required', 'integer', 'exists:modules,id'],
                'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
            ],
            [
                'module_id.required' => 'Selecione o Sub que está sendo importado.',
                'module_id.exists' => 'O Sub selecionado é inválido.',
                'file.required' => 'Selecione um arquivo para importar.',
                'file.mimes' => 'O arquivo deve estar no formato CSV, TXT ou XLSX.',
                'file.max' => 'O arquivo não pode ser maior que 5 MB.',
            ]
        );

        $module = Module::findOrFail($data['module_id']);

        try {
            $encoding = $this->detectEncoding($request->file('file')->getRealPath());
            $import = new ProvaImport($module, $encoding);
            Excel::import($import, $request->file('file'));

            return redirect()->route('import.index')
                ->with('importResult', [
                    'module' => [
                        'id' => $module->id,
                        'name' => $module->name,
                        'code' => $module->code,
                    ],
                    ...$import->getStats(),
                ]);
        } catch (\Throwable $e) {
            return redirect()->route('import.index')
                ->with('importError', $e->getMessage());
        }
    }

    private function detectEncoding(string $filePath): string
    {
        $sample = file_get_contents($filePath, false, null, 0, 4096) ?: '';

        // Explicit UTF-8 BOM
        if (str_starts_with($sample, "\xEF\xBB\xBF")) {
            return 'UTF-8';
        }

        $detected = mb_detect_encoding($sample, ['UTF-8', 'ISO-8859-1'], true);

        return $detected ?: 'ISO-8859-1';
    }
}
