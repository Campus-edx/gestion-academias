<?php

use App\Http\Controllers\CondicionesEconomicasController;
use App\Http\Controllers\Liquidaciones\LiquidacionesController;
use App\Http\Controllers\Liquidaciones\LiquidacionesProfesorController;
use App\Http\Controllers\RegistrosHorasProfesorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {

  Route::get('/liquidaciones', [LiquidacionesController::class, 'index'])->name('liquidaciones.index');

  // IMPORTANTE: /liquidaciones/horas va ANTES de /liquidaciones/{liquidacion}
  Route::get('/liquidaciones/horas', [RegistrosHorasProfesorController::class, 'index'])->name('liquidaciones.horas.index');
  Route::get('/liquidaciones/horas/{profesorEmpresa}/{anyo}/{mes}', [RegistrosHorasProfesorController::class, 'show'])->name('liquidaciones.horas.show');
  Route::post('/liquidaciones/horas/{profesorEmpresa}/{anyo}/{mes}/generar', [RegistrosHorasProfesorController::class, 'generar'])->name('liquidaciones.horas.generar');
  Route::put('/liquidaciones/horas/registro/{registro}', [RegistrosHorasProfesorController::class, 'ajustar'])->name('liquidaciones.horas.ajustar');

  Route::get('/liquidaciones/crear', [LiquidacionesController::class, 'create'])->name('liquidaciones.create');
  Route::post('/liquidaciones', [LiquidacionesController::class, 'store'])->name('liquidaciones.store');
  Route::get('/liquidaciones/{liquidacion}', [LiquidacionesController::class, 'show'])->name('liquidaciones.show');
  Route::put('/liquidaciones/{liquidacion}/enviar-profesor', [LiquidacionesController::class, 'enviarProfesor'])->name('liquidaciones.enviar-profesor');
  Route::put('/liquidaciones/{liquidacion}/aprobar-profesor', [LiquidacionesController::class, 'aprobarProfesor'])->name('liquidaciones.aprobar-profesor');
  Route::put('/liquidaciones/{liquidacion}/rechazar-profesor', [LiquidacionesController::class, 'rechazarProfesor'])->name('liquidaciones.rechazar-profesor');
  Route::put('/liquidaciones/{liquidacion}/aprobar-cuentas', [LiquidacionesController::class, 'aprobarCuentas'])->name('liquidaciones.aprobar-cuentas');
  Route::put('/liquidaciones/{liquidacion}/rechazar-cuentas', [LiquidacionesController::class, 'rechazarCuentas'])->name('liquidaciones.rechazar-cuentas');
  Route::put('/liquidaciones/{liquidacion}/pagar', [LiquidacionesController::class, 'pagar'])->name('liquidaciones.pagar');
  Route::put('/liquidaciones/{liquidacion}/anular', [LiquidacionesController::class, 'anular'])->name('liquidaciones.anular');

  // Portal del profesor
  Route::get('/mis-liquidaciones', [LiquidacionesProfesorController::class, 'index'])->name('liquidaciones.profesor.index');
  Route::get('/mis-liquidaciones/{liquidacion}', [LiquidacionesProfesorController::class, 'show'])->name('liquidaciones.profesor.show');
  Route::put('/mis-liquidaciones/{liquidacion}/aprobar', [LiquidacionesProfesorController::class, 'aprobar'])->name('liquidaciones.profesor.aprobar');
  Route::put('/mis-liquidaciones/{liquidacion}/rechazar', [LiquidacionesProfesorController::class, 'rechazar'])->name('liquidaciones.profesor.rechazar');
});
