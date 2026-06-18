<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SimulationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/import', [ImportController::class, 'index'])->name('import.index');
Route::post('/import', [ImportController::class, 'store'])->name('import.store');

Route::get('/simulations', [SimulationController::class, 'index'])->name('simulations.index');
Route::post('/simulations', [SimulationController::class, 'store'])->name('simulations.store');
Route::get('/simulations/{simulation}', [SimulationController::class, 'show'])->name('simulations.show');
Route::delete('/simulations/{simulation}', [SimulationController::class, 'destroy'])->name('simulations.destroy');

Route::post('/evaluations/upsert', [EvaluationController::class, 'upsert'])->name('evaluations.upsert');

Route::get('/simulations/{simulation}/export', [ReportController::class, 'export'])->name('simulations.export');

require __DIR__.'/settings.php';
