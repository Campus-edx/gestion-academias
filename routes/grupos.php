<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Grupos\GruposController;
use App\Http\Controllers\Grupos\HorariosGrupoController;

Route::middleware(['web', 'auth'])->group(function () {

    // Mostrar formulario de creación.
    Route::get('/grupos/crear', [GruposController::class, 'create'])
        ->name('grupos.create');

    // Cargar cursos, centros y plataformas según la temporada.
    Route::get('/grupos/opciones/{temporadaId}', [GruposController::class, 'opciones'])
        ->name('grupos.opciones');

    // Guardar grupo nuevo.
    Route::post('/grupos', [GruposController::class, 'store'])
        ->name('grupos.store');

    // Consultar los horarios de un grupo.
    Route::get('/grupos/{grupoId}/horarios', [HorariosGrupoController::class, 'index'])
        ->whereNumber('grupoId')
        ->name('grupos.horarios.index');

    // Añadir un horario al grupo.
    Route::post('/grupos/{grupoId}/horarios', [HorariosGrupoController::class, 'store'])
        ->whereNumber('grupoId')
        ->name('grupos.horarios.store');

    // Modificar un horario.
    Route::put('/grupos/{grupoId}/horarios/{horarioId}', [HorariosGrupoController::class, 'update'])
        ->whereNumber('grupoId')
        ->whereNumber('horarioId')
        ->name('grupos.horarios.update');

    // Eliminar un horario.
    Route::delete('/grupos/{grupoId}/horarios/{horarioId}', [HorariosGrupoController::class, 'destroy'])
        ->whereNumber('grupoId')
        ->whereNumber('horarioId')
        ->name('grupos.horarios.destroy');

    // Vincular un horario a una reserva periódica.
    Route::post('/grupos/{grupoId}/horarios/{horarioId}/reserva', [HorariosGrupoController::class, 'vincular'])
        ->whereNumber('grupoId')
        ->whereNumber('horarioId')
        ->name('grupos.horarios.vincular');

    // Desvincular una reserva sin eliminar el horario.
    Route::delete('/grupos/{grupoId}/horarios/{horarioId}/reserva', [HorariosGrupoController::class, 'desvincular'])
        ->whereNumber('grupoId')
        ->whereNumber('horarioId')
        ->name('grupos.horarios.desvincular');

    // Mostrar listado de grupos.
    Route::get('/grupos', [GruposController::class, 'index'])
        ->name('grupos.index');

    // Mostrar ficha de un grupo.
    Route::get('/grupos/{id}', [GruposController::class, 'show'])
        ->whereNumber('id')
        ->name('grupos.show');

    // Mostrar el formulario de edición de un grupo.
    Route::get('/grupos/{id}/editar', [GruposController::class, 'edit'])
        ->name('grupos.edit');

    // Guardar los cambios de un grupo.
    Route::put('/grupos/{id}', [GruposController::class, 'update'])
        ->name('grupos.update');
});
