<?php

use Illuminate\Support\Facades\Route;

// Ausencias de los profesores (vacaciones, bajas...).
use App\Http\Controllers\Ausencias\AusenciasProfesoresController;

Route::middleware(['web', 'auth'])->group(function () {

    // ─────────────────────────────────────────────────────────
    // RUTAS DE AUSENCIAS (SCRUM-339)
    // Se usan desde la ficha del profesor: añadir una y quitarla.
    // ─────────────────────────────────────────────────────────
    Route::post('/profesores/{profesor}/ausencias', [AusenciasProfesoresController::class, 'store'])
        ->name('profesores.ausencias.store');
    Route::delete('/profesores/{profesor}/ausencias/{ausencia}', [AusenciasProfesoresController::class, 'destroy'])
        ->name('profesores.ausencias.destroy');
});