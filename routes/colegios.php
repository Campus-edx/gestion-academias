<?php

use Illuminate\Support\Facades\Route;

// NUEVO (SCRUM-514): rutas de colegios y del colegio/nivel de cada alumno.
use App\Http\Controllers\Colegios\AlumnoColegioController;
use App\Http\Controllers\Colegios\ColegiosController;

Route::middleware(['web', 'auth'])->group(function () {

    // Catálogo de colegios (no se borran: se desactivan con la casilla "Activo").
    Route::get('/colegios', [ColegiosController::class, 'index'])->name('colegios.index');
    Route::get('/colegios/crear', [ColegiosController::class, 'create'])->name('colegios.create');
    Route::post('/colegios', [ColegiosController::class, 'store'])->name('colegios.store');
    Route::get('/colegios/{colegio}/editar', [ColegiosController::class, 'edit'])->name('colegios.edit');
    Route::put('/colegios/{colegio}', [ColegiosController::class, 'update'])->name('colegios.update');

    // Colegio y nivel del alumno por curso académico (tarjeta "Colegio y nivel" de su ficha).
    Route::post('/alumnos/{alumno}/colegios', [AlumnoColegioController::class, 'store'])->name('alumnos.colegios.store');
    Route::get('/alumnos/{alumno}/colegios/{relacion}/editar', [AlumnoColegioController::class, 'edit'])->name('alumnos.colegios.edit');
    Route::put('/alumnos/{alumno}/colegios/{relacion}', [AlumnoColegioController::class, 'update'])->name('alumnos.colegios.update');
    Route::delete('/alumnos/{alumno}/colegios/{relacion}', [AlumnoColegioController::class, 'destroy'])->name('alumnos.colegios.destroy');

});