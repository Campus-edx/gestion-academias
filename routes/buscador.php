<?php

// Rutas del BUSCADOR GLOBAL (mejora 2 · SCRUM-386). Archivo NUEVO: routes/buscador.php.
// Se registra con una línea en bootstrap/app.php (ver bootstrap\app_TROZO_PARA_PEGAR.php).

use App\Http\Controllers\Buscador\BuscadorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/buscar', [BuscadorController::class, 'index'])->name('buscar');
});
