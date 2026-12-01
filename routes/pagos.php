<?php

// Facturas.
use App\Http\Controllers\Pagos\PagosController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {

  // ─────────────────────────────────────────────────────────
    // RUTAS DE PAGOS (SCRUM-366 y 371)
    // /pagos/crear va ANTES que /pagos/{pago} (si no, "crear" se tomaría por un id).
    // ─────────────────────────────────────────────────────────
    Route::get('/pagos', [PagosController::class, 'index'])->name('pagos.index');
    Route::get('/pagos/crear', [PagosController::class, 'create'])->name('pagos.create');
    Route::post('/pagos', [PagosController::class, 'store'])->name('pagos.store');
    Route::get('/pagos/{pago}', [PagosController::class, 'show'])->name('pagos.show');

    // Repartir un pago entre facturas y quitar un reparto.
    Route::post('/pagos/{pago}/aplicaciones', [PagosController::class, 'aplicar'])->name('pagos.aplicaciones.store');
    Route::delete('/pagos/{pago}/aplicaciones/{aplicacion}', [PagosController::class, 'quitar'])->name('pagos.aplicaciones.quitar');
    
    

});