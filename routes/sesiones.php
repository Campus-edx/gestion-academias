<?php

use App\Http\Controllers\Sesiones\SesionesController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->prefix('sesiones')
    ->name('sesiones.')
    ->group(function () {
        Route::get('/', [SesionesController::class, 'index'])->name('index');
        Route::get('/crear', [SesionesController::class, 'create'])->name('create');
        Route::post('/', [SesionesController::class, 'store'])->name('store');
        Route::get('/{id}/editar', [SesionesController::class, 'edit'])
            ->whereNumber('id')
            ->name('edit');
        Route::get('/modulos', [SesionesController::class, 'modulos'])
            ->name('modulos');
        Route::get('/docentes', [SesionesController::class, 'docentes'])
            ->name('docentes');
        Route::get('/espacios', [SesionesController::class, 'espacios'])
            ->name('espacios');
        Route::put('/{id}', [SesionesController::class, 'update'])
            ->whereNumber('id')
            ->name('update');
        Route::get('/{id}', [SesionesController::class, 'show'])
            ->whereNumber('id')
            ->name('show');
    });
