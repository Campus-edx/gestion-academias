<?php

namespace App\Services;

use App\Models\AusenciasProfesores;
use App\Models\ProfesorEmpresa;
use App\Models\RegistrosHorasProfesor;
use App\Models\Sesiones\SesionesDocentes;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RegistrosHorasProfesorService
{
  public function generarDelMes(int $profesorEmpresaId, int $anyo, int $mes): int
  {
    return DB::transaction(function () use ($profesorEmpresaId, $anyo, $mes) {
      $vinculacion = ProfesorEmpresa::query()->lockForUpdate()->findOrFail($profesorEmpresaId);
      abort_unless($vinculacion->tipo_vinculacion === 'autonomo', 422, 'Solo se genera parte para autónomos.');

      $inicio = Carbon::create($anyo, $mes, 1)->startOfMonth();
      $fin    = $inicio->copy()->endOfMonth();
      $corte  = ($inicio->isSameMonth(today()) || $inicio->isFuture())
        ? today()->copy()->endOfDay()->min($fin)
        : $fin;

      $hayLiquidacionActiva = DB::table('liquidaciones_profesor')
        ->where('profesor_empresa_id', $profesorEmpresaId)
        ->where('anyo', $anyo)
        ->where('mes', $mes)
        ->whereNotIn('estado', ['borrador', 'anulada'])
        ->exists();

      if ($hayLiquidacionActiva) {
        throw new HttpException(409, 'El mes ya tiene una liquidación activa. No se puede regenerar.');
      }

      $sesiones = SesionesDocentes::query()
        ->join('sesiones', 'sesiones.id', '=', 'sesion_docente.sesion_id')
        ->where('sesion_docente.profesor_empresa_id', $profesorEmpresaId)
        ->whereBetween('sesiones.fecha', [$inicio->toDateString(), $corte->toDateString()])
        ->where('sesiones.estado', '!=', 'cancelada')
        ->get([
          'sesion_docente.id as sesion_docente_id',
          'sesiones.fecha',
          'sesiones.hora_inicio',
          'sesiones.hora_fin',
          'sesiones.modalidad',
        ]);

      $validos = [];

      foreach ($sesiones as $sd) {
        $horas = Carbon::parse($sd->hora_inicio)->diffInMinutes(Carbon::parse($sd->hora_fin)) / 60;
        $tipo  = $sd->modalidad === 'online' ? 'virtual' : 'presencial';

        $incidencia = AusenciasProfesores::query()
          ->where('profesor_id', $vinculacion->profesor_id)
          ->whereDate('fecha_inicio', '<=', $sd->fecha)
          ->whereDate('fecha_fin', '>=', $sd->fecha)
          ->exists() ? 'ausencia' : 'ninguna';

        $registro = RegistrosHorasProfesor::firstOrNew([
          'sesion_docente_id' => $sd->sesion_docente_id,
        ]);

        // Nunca pisar un ajuste manual.
        if (! $registro->exists || $registro->origen !== 'manual') {
          $registro->fill([
            'profesor_empresa_id' => $profesorEmpresaId,
            'fecha'       => $sd->fecha,
            'tipo_sesion' => $tipo,
            'horas'       => $horas,
            'incidencia'  => $incidencia,
            'origen'      => 'calculado',
          ])->save();
        }

        $validos[] = $sd->sesion_docente_id;
      }

      RegistrosHorasProfesor::query()
        ->where('profesor_empresa_id', $profesorEmpresaId)
        ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
        ->whereNotIn('sesion_docente_id', $validos ?: [0])
        ->where('origen', 'calculado')
        ->whereNotExists(function ($q) {
          $q->select(DB::raw(1))
            ->from('liquidacion_sesion')
            ->whereColumn('liquidacion_sesion.sesion_docente_id', 'registros_horas_profesor.sesion_docente_id');
        })
        ->delete();

      return count($validos);
    });
  }

  public function ajustar(int $registroId, array $datos): RegistrosHorasProfesor
  {
    $registro = RegistrosHorasProfesor::findOrFail($registroId);

    $registro->update([
      'horas'        => $datos['horas'],
      'tipo_sesion'  => $datos['tipo_sesion'],
      'incidencia'   => $datos['incidencia'],
      'observaciones' => $datos['observaciones'] ?? null,
      'origen'       => 'manual',
    ]);

    return $registro;
  }
}
