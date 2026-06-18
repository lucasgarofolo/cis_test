<?php

namespace App\Http\Controllers;

use App\Imports\ProvaImport;
use App\Models\Aspect;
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
        return Inertia::render('Import', [
            'stats' => [
                'modules' => Module::count(),
                'aspects' => Aspect::count(),
                'sub_items' => SubItem::count(),
            ],
            'importResult' => session('importResult'),
            'importError' => session('importError'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(
            ['file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120']],
            [
                'file.required' => 'Selecione um arquivo para importar.',
                'file.mimes' => 'O arquivo deve estar no formato CSV, TXT ou XLSX.',
                'file.max' => 'O arquivo não pode ser maior que 5 MB.',
            ]
        );

        try {
            Module::query()->delete();

            $import = new ProvaImport;
            Excel::import($import, $request->file('file'));

            return redirect()->route('import.index')
                ->with('importResult', $import->getStats());
        } catch (\Throwable $e) {
            return redirect()->route('import.index')
                ->with('importError', $e->getMessage());
        }
    }
}
