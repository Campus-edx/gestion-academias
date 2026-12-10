<?php

namespace App\Http\Controllers;

use App\Models\CondicionesEconomicas;
use App\Models\ProfesorEmpresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CondicionesEconomicasController extends Controlador
{
  public function store(Request $request, ProfesorEmpresa $profesorEmpresa): RedirectResponse
  {
    $this->authorize('profesores.editar');
    $this->abortarSiNoEsMiEmpresa($profesorEmpresa->empresa_id);

    $datos = $request->validate([
      'modalidad_retributiva_id' => ['required', 'integer', 'exists:modalidades_retributivas,id'],
      'fecha_inicio' => ['required', 'date'],
      'precio_hora_presencial' => ['nullable', 'numeric', 'min:0'],
      'precio_hora_virtual' => ['nullable', 'numeric', 'min:0'],
      'importe_fijo_mensual' => ['nullable', 'numeric', 'min:0'],
      'salario_bruto_anual' => ['nullable', 'numeric', 'min:0'],
      'numero_pagas' => ['nullable', 'integer', 'in:12,14'],
      'mes_paga_extra_1' => ['nullable', 'integer', 'min:1', 'max:12'],
      'mes_paga_extra_2' => ['nullable', 'integer', 'min:1', 'max:12'],
      'importe_curso_cerrado' => ['nullable', 'numeric', 'min:0'],
      'grupo_id' => ['nullable', 'integer', 'exists:grupos,id'],
      'prorratear_curso' => ['nullable', 'boolean'],
      'observaciones' => ['nullable', 'string', 'max:1000'],
    ]);

    DB::transaction(function () use ($profesorEmpresa, $datos) {
      // Cerrar condición activa anterior
      CondicionesEconomicas::where('profesor_empresa_id', $profesorEmpresa->id)
        ->whereNull('fecha_fin')
        ->update(['fecha_fin' => now()->subDay()->toDateString(), 'activo' => 0]);

      CondicionesEconomicas::create($datos + [
        'profesor_empresa_id' => $profesorEmpresa->id,
        'activo' => 1,
        'prorratear_curso' => (bool) ($datos['prorratear_curso'] ?? false),
        'persona_id_created' => $this->usuarioRolId(),
      ]);
    });

    return redirect()->route('profesores.edit', $profesorEmpresa->profesor_id)
      ->with('success', 'Condición económica guardada.');
  }
}
