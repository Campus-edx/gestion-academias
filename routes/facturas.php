<?php

// Facturas.
use App\Http\Controllers\Facturas\FacturasController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {

  // ─────────────────────────────────────────────────────────
    // RUTAS DE FACTURAS (SCRUM-359)
    // Una factura no se modifica ni se borra: se anula con una rectificativa.
    // OJO: /facturas/crear va ANTES que /facturas/{factura}; si no, Laravel creería que "crear" es un id.
    // ─────────────────────────────────────────────────────────
    Route::get('/facturas', [FacturasController::class, 'index'])->name('facturas.index');
    Route::get('/facturas/crear', [FacturasController::class, 'create'])->name('facturas.create');
    Route::post('/facturas', [FacturasController::class, 'store'])->name('facturas.store');
    Route::get('/facturas/{factura}', [FacturasController::class, 'show'])->name('facturas.show');
    Route::put('/facturas/{factura}/anular', [FacturasController::class, 'anular'])->name('facturas.anular');
    

});