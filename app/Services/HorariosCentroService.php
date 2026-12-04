<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\HorariosCentro;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HorariosCentroService
{
    public function __construct(
        private readonly CentrosService $centrosService
    ) {}


    //.................................. listar ...................................
    public function listar(int $centroId)
    {
        $centro = $this->centrosService->obtener($centroId);

        return $centro->horariosCentro;
    }


    //.................................. crear ...................................
    public function crear(
        int $centroId,
        array $datos,
        ?int $usuarioRolId
    ): HorariosCentro {
        $this->centrosService->obtenerParaEditar($centroId);

        return DB::transaction(function () use (
            $centroId,
            $datos,
            $usuarioRolId
        ) {
            DB::table('centros')
                ->where('id', $centroId)
                ->lockForUpdate()
                ->first();

            $this->comprobarSolapamiento(
                $centroId,
                $datos
            );

            return HorariosCentro::create([
                'centro_id' => $centroId,
                'dia_semana' => $datos['dia_semana'],
                'hora_apertura' => $datos['hora_apertura'],
                'hora_cierre' => $datos['hora_cierre'],
                'persona_id_created' => $usuarioRolId,
                'persona_id_updated' => $usuarioRolId,
            ]);
        });
    }


    //.................................. actualizar ...................................
    public function actualizar(
        int $centroId,
        int $horarioId,
        array $datos,
        ?int $usuarioRolId
    ): HorariosCentro {
        $this->centrosService->obtenerParaEditar($centroId);

        return DB::transaction(function () use (
            $centroId,
            $horarioId,
            $datos,
            $usuarioRolId
        ) {
            DB::table('centros')
                ->where('id', $centroId)
                ->lockForUpdate()
                ->first();

            $horario = HorariosCentro::query()
                ->where('centro_id', $centroId)
                ->whereKey($horarioId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->comprobarSolapamiento(
                $centroId,
                $datos,
                $horarioId
            );

            $horario->update([
                'dia_semana' => $datos['dia_semana'],
                'hora_apertura' => $datos['hora_apertura'],
                'hora_cierre' => $datos['hora_cierre'],
                'persona_id_updated' => $usuarioRolId,
            ]);

            return $horario->fresh();
        });
    }


    //.................................. eliminar ...................................
    public function eliminar(
        int $centroId,
        int $horarioId
    ): void {
        $this->centrosService->obtenerParaEditar($centroId);

        DB::transaction(function () use (
            $centroId,
            $horarioId
        ) {
            HorariosCentro::query()
                ->where('centro_id', $centroId)
                ->whereKey($horarioId)
                ->lockForUpdate()
                ->firstOrFail()
                ->delete();
        });
    }


    //.................................. comprobarSolapamiento ...................................
    private function comprobarSolapamiento(
        int $centroId,
        array $datos,
        ?int $horarioId = null
    ): void {
        $consulta = HorariosCentro::query()
            ->where('centro_id', $centroId)
            ->where('dia_semana', $datos['dia_semana'])
            ->where('hora_apertura', '<', $datos['hora_cierre'])
            ->where('hora_cierre', '>', $datos['hora_apertura']);

        if ($horarioId !== null) {
            $consulta->where('id', '!=', $horarioId);
        }

        if ($consulta->exists()) {
            throw ValidationException::withMessages([
                'hora_apertura' => 'Este tramo se solapa con otro horario de apertura del centro.',
            ]);
        }
    }
}
