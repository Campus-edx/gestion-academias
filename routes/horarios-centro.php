<?php

use App\Http\Controllers\Centros\HorariosCentroController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->prefix('contactos/centros/{centroId}/horarios')
    ->name('contactos.centros.horarios.')
    ->group(function () {

        Route::post('/', [HorariosCentroController::class, 'store'])
            ->whereNumber('centroId')
            ->name('store');

        Route::put('/{horarioId}', [HorariosCentroController::class, 'update'])
            ->whereNumber('centroId')
            ->whereNumber('horarioId')
            ->name('update');

        Route::delete('/{horarioId}', [HorariosCentroController::class, 'destroy'])
            ->whereNumber('centroId')
            ->whereNumber('horarioId')
            ->name('destroy');
    });
