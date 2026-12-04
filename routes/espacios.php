<?php

use App\Http\Controllers\Espacios\EspaciosController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->prefix('espacios')
    ->name('espacios.')
    ->group(function () {

        Route::get('/', [EspaciosController::class, 'index'])
            ->name('index');

        Route::get('/crear', [EspaciosController::class, 'create'])
            ->name('create');

        Route::post('/', [EspaciosController::class, 'store'])
            ->name('store');

        Route::get('/{id}/editar', [EspaciosController::class, 'edit'])
            ->whereNumber('id')
            ->name('edit');

        Route::put('/{id}', [EspaciosController::class, 'update'])
            ->whereNumber('id')
            ->name('update');

        Route::get('/{id}', [EspaciosController::class, 'show'])
            ->whereNumber('id')
            ->name('show');
    });
