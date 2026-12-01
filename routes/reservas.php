<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Reservas\ReservasPeriodicasController;

Route::middleware(['web', 'auth'])->group(function () {

    Route::get('/reservas/periodicas', [ReservasPeriodicasController::class, 'index'])
        ->name('reservas.periodicas.index');

    Route::get('/reservas/periodicas/crear', [ReservasPeriodicasController::class, 'create'])
        ->name('reservas.periodicas.create');

    Route::post('/reservas/periodicas', [ReservasPeriodicasController::class, 'store'])
        ->name('reservas.periodicas.store');

    Route::get('/reservas/periodicas/{id}/editar', [ReservasPeriodicasController::class, 'edit'])
        ->whereNumber('id')
        ->name('reservas.periodicas.edit');

    Route::put('/reservas/periodicas/{id}', [ReservasPeriodicasController::class, 'update'])
        ->whereNumber('id')
        ->name('reservas.periodicas.update');

    Route::patch('/reservas/periodicas/{id}/cancelar', [ReservasPeriodicasController::class, 'cancelar'])
        ->whereNumber('id')
        ->name('reservas.periodicas.cancelar');

    Route::get('/reservas/periodicas/{id}', [ReservasPeriodicasController::class, 'show'])
        ->whereNumber('id')
        ->name('reservas.periodicas.show');
});
