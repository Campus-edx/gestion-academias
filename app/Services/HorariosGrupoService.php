<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\HorariosGrupo;
use App\Models\Usuarios;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class HorariosGrupoService
{
    private function usuarioActual(): Usuarios
    {
        $usuario = Auth::user();

        if (!$usuario instanceof Usuarios) {
            throw new AuthorizationException(
                'Debes iniciar sesi├│n para gestionar horarios.'
            );
        }

        return $usuario;
    }

    //.................................. autorizarGrupo ...................................
    private function autorizarGrupo(
        int $grupoId,
        string $permiso
    ): object {
        $usuario = $this->usuarioActual();

        $consulta = DB::table('grupos')
            ->join('centros', 'centros.id', '=', 'grupos.centro_id')
            ->where('grupos.id', $grupoId);

        $esAdministradorGeneral = DB::table('usuario_rol as ur')
            ->join('roles as r', 'r.id', '=', 'ur.rol_id')
            ->join('rol_permiso as rp', 'rp.rol_id', '=', 'r.id')
            ->join('permisos as p', 'p.id', '=', 'rp.permiso_id')
            ->where('ur.usuario_id', $usuario->id)
            ->where('r.codigo', 'administrador_general')
            ->where('p.codigo', $permiso)
            ->whereNull('ur.centro_id')
            ->where('ur.fecha_inicio', '<=', now()->toDateString())
            ->where(function ($vigencia) {
                $vigencia->whereNull('ur.fecha_fin')
                    ->orWhere('ur.fecha_fin', '>=', now()->toDateString());
            })
            ->exists();

        if (!$esAdministradorGeneral) {
            $consulta
                ->where('centros.empresa_id', $usuario->empresa_id)
                ->whereExists(function ($subconsulta) use ($usuario, $permiso) {
                    $subconsulta->selectRaw('1')
                        ->from('v_usuarios_permisos as vp')
                        ->where('vp.usuario_id', $usuario->id)
                        ->where('vp.permiso', $permiso)
                        ->where(function ($ambito) {
                            $ambito->whereNull('vp.centro_id')
                                ->orWhereColumn(
                                    'vp.centro_id',
                                    'grupos.centro_id'
                                );
                        });
                });
        }

        $grupo = $consulta->select('grupos.*')->first();

        if (!$grupo) {
            throw new AuthorizationException(
                'No tienes permiso para acceder a este grupo.'
            );
        }

        return $grupo;
    }


    //.................................. listar ...................................
    public function listar(int $grupoId)
    {
        $this->autorizarGrupo($grupoId, 'grupos.ver');

        return HorariosGrupo::query()
            ->where('grupo_id', $grupoId)
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->get();
    }


    //.................................. validarDatos ...................................
    private function validarDatos(array $datos): array
    {
        $validador = Validator::make($datos, [
            'dia_semana' => [
                'required',
                'integer',
                'between:1,7',
            ],
            'hora_inicio' => [
                'required',
                'date_format:H:i',
            ],
            'hora_fin' => [
                'required',
                'date_format:H:i',
                'after:hora_inicio',
            ],
        ]);

        return $validador->validate();
    }


    //.................................. crear ...................................
    public function crear(
        int $grupoId,
        array $datos,
        ?int $usuarioRolId
    ): HorariosGrupo {
        $grupo = $this->autorizarGrupo(
            $grupoId,
            'grupos.editar'
        );

        $datos = $this->validarDatos($datos);

        return DB::transaction(function () use (
            $grupo,
            $datos,
            $usuarioRolId
        ) {
            return HorariosGrupo::create([
                'grupo_id' => $grupo->id,
                'reserva_periodica_id' => null,
                'dia_semana' => $datos['dia_semana'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'persona_id_created' => $usuarioRolId,
                'persona_id_updated' => $usuarioRolId,
            ]);
        });
    }


    //.................................. actualizar ...................................
    public function actualizar(
        int $grupoId,
        int $horarioId,
        array $datos,
        ?int $usuarioRolId
    ): HorariosGrupo {
        $this->autorizarGrupo($grupoId, 'grupos.editar');

        $datos = $this->validarDatos($datos);

        return DB::transaction(function () use (
            $grupoId,
            $horarioId,
            $datos,
            $usuarioRolId
        ) {
            $horario = HorariosGrupo::query()
                ->where('grupo_id', $grupoId)
                ->whereKey($horarioId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($horario->reserva_periodica_id !== null) {
                throw ValidationException::withMessages([
                    'horario' => 'Este horario está vinculado a una reserva. Desvincúlalo antes de modificarlo.',
                ]);
            }

            $horario->update([
                'dia_semana' => $datos['dia_semana'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'persona_id_updated' => $usuarioRolId,
            ]);

            return $horario->fresh();
        });
    }

    //.................................. eliminar ...................................
    public function eliminar(
        int $grupoId,
        int $horarioId
    ): void {
        $this->autorizarGrupo($grupoId, 'grupos.editar');

        DB::transaction(function () use ($grupoId, $horarioId) {
            $horario = HorariosGrupo::query()
                ->where('grupo_id', $grupoId)
                ->whereKey($horarioId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($horario->reserva_periodica_id !== null) {
                throw ValidationException::withMessages([
                    'horario' => 'No se puede eliminar un horario vinculado a una reserva.',
                ]);
            }

            $horario->delete();
        });
    }


    //.................................. esAdministradorGeneral ...................................
    private function esAdministradorGeneral(
        Usuarios $usuario,
        string $permiso
    ): bool {
        return DB::table('usuario_rol as ur')
            ->join('roles as r', 'r.id', '=', 'ur.rol_id')
            ->join('rol_permiso as rp', 'rp.rol_id', '=', 'r.id')
            ->join('permisos as p', 'p.id', '=', 'rp.permiso_id')
            ->where('ur.usuario_id', $usuario->id)
            ->where('r.codigo', 'administrador_general')
            ->where('p.codigo', $permiso)
            ->whereNull('ur.centro_id')
            ->where('ur.fecha_inicio', '<=', now()->toDateString())
            ->where(function ($vigencia) {
                $vigencia->whereNull('ur.fecha_fin')
                    ->orWhere('ur.fecha_fin', '>=', now()->toDateString());
            })
            ->exists();
    }

    //.................................. puedeEditarReservasEnCentro ...................................
    private function puedeEditarReservasEnCentro(
        Usuarios $usuario,
        int $centroId
    ): bool {
        if ($this->esAdministradorGeneral($usuario, 'reservas.editar')) {
            return true;
        }

        return DB::table('centros')
            ->where('centros.id', $centroId)
            ->where('centros.empresa_id', $usuario->empresa_id)
            ->whereExists(function ($consulta) use ($usuario, $centroId) {
                $consulta->selectRaw('1')
                    ->from('v_usuarios_permisos as vp')
                    ->where('vp.usuario_id', $usuario->id)
                    ->where('vp.permiso', 'reservas.editar')
                    ->where(function ($ambito) use ($centroId) {
                        $ambito->whereNull('vp.centro_id')
                            ->orWhere('vp.centro_id', $centroId);
                    });
            })
            ->exists();
    }

    //.................................. autorizarReserva ...................................
    private function autorizarReserva(int $reservaId): object
    {
        $usuario = $this->usuarioActual();

        $reserva = DB::table('reservas_periodicas as rp')
            ->join('espacios as e', 'e.id', '=', 'rp.espacio_id')
            ->join('centros as c', 'c.id', '=', 'e.centro_id')
            ->where('rp.id', $reservaId)
            ->select([
                'rp.*',
                'e.centro_id as centro_id_reserva',
                'c.empresa_id',
            ])
            ->first();

        if (!$reserva) {
            throw ValidationException::withMessages([
                'reserva_periodica_id' => 'La reserva seleccionada no existe.',
            ]);
        }

        if (!$this->puedeEditarReservasEnCentro(
            $usuario,
            (int) $reserva->centro_id_reserva
        )) {
            throw new AuthorizationException(
                'No tienes permiso para gestionar esta reserva.'
            );
        }

        if ($reserva->tipo !== 'clase' || $reserva->estado !== 'activa') {
            throw ValidationException::withMessages([
                'reserva_periodica_id' => 'Solo se pueden vincular reservas de clase que est├®n activas.',
            ]);
        }

        return $reserva;
    }

    //.................................. reservasDisponiblesParaHorario ...................................
    public function reservasDisponiblesParaHorario(
        int $grupoId,
        int $horarioId
    ) {
        $grupo = $this->autorizarGrupo($grupoId, 'grupos.editar');

        $horario = HorariosGrupo::query()
            ->where('grupo_id', $grupoId)
            ->whereKey($horarioId)
            ->firstOrFail();

        $usuario = $this->usuarioActual();

        if (!$this->puedeEditarReservasEnCentro(
            $usuario,
            (int) $grupo->centro_id
        )) {
            return collect();
        }

        return DB::table('reservas_periodicas as rp')
            ->join('espacios as e', 'e.id', '=', 'rp.espacio_id')
            ->where('e.centro_id', $grupo->centro_id)
            ->where('rp.tipo', 'clase')
            ->where('rp.estado', 'activa')
            ->whereDate('rp.fecha_inicio', '<=', $grupo->fecha_inicio)
            ->whereDate('rp.fecha_fin', '>=', $grupo->fecha_fin)
            ->where('rp.hora_inicio', $horario->hora_inicio)
            ->where('rp.hora_fin', $horario->hora_fin)
            ->whereExists(function ($consulta) use ($horario) {
                $consulta->selectRaw('1')
                    ->from('reserva_periodica_dias as rpd')
                    ->whereColumn(
                        'rpd.reserva_periodica_id',
                        'rp.id'
                    )
                    ->where('rpd.dia_semana', $horario->dia_semana);
            })
            ->select([
                'rp.id',
                'rp.motivo',
                'rp.fecha_inicio',
                'rp.fecha_fin',
                'rp.hora_inicio',
                'rp.hora_fin',
                'e.nombre as espacio_nombre',
            ])
            ->orderBy('rp.fecha_inicio')
            ->orderBy('rp.id')
            ->get();
    }

    //.................................. vincular ...................................
    public function vincular(
        int $grupoId,
        int $horarioId,
        int $reservaId,
        ?int $usuarioRolId
    ): HorariosGrupo {
        $this->autorizarGrupo($grupoId, 'grupos.editar');

        return DB::transaction(function () use (
            $grupoId,
            $horarioId,
            $reservaId,
            $usuarioRolId
        ) {
            $grupo = DB::table('grupos')
                ->where('id', $grupoId)
                ->lockForUpdate()
                ->first();

            if (!$grupo) {
                throw ValidationException::withMessages([
                    'grupo' => 'El grupo seleccionado no existe.',
                ]);
            }

            $horario = HorariosGrupo::query()
                ->where('grupo_id', $grupoId)
                ->whereKey($horarioId)
                ->lockForUpdate()
                ->firstOrFail();

            $reserva = $this->autorizarReserva($reservaId);

            if ((int) $reserva->centro_id_reserva !== (int) $grupo->centro_id) {
                throw ValidationException::withMessages([
                    'reserva_periodica_id' => 'La reserva y el grupo deben pertenecer al mismo centro.',
                ]);
            }

            if (
                (string) $grupo->fecha_inicio < (string) $reserva->fecha_inicio
                || (string) $grupo->fecha_fin > (string) $reserva->fecha_fin
            ) {
                throw ValidationException::withMessages([
                    'reserva_periodica_id' => 'Las fechas de la reserva deben estar dentro del periodo del grupo.',
                ]);
            }

            if (
                substr((string) $reserva->hora_inicio, 0, 5)
                !== substr((string) $horario->hora_inicio, 0, 5)
                || substr((string) $reserva->hora_fin, 0, 5)
                !== substr((string) $horario->hora_fin, 0, 5)
            ) {
                throw ValidationException::withMessages([
                    'reserva_periodica_id' => 'Las horas de la reserva deben coincidir con las del horario del grupo.',
                ]);
            }

            $tieneEseDia = DB::table('reserva_periodica_dias')
                ->where('reserva_periodica_id', $reservaId)
                ->where('dia_semana', $horario->dia_semana)
                ->exists();

            if (!$tieneEseDia) {
                throw ValidationException::withMessages([
                    'reserva_periodica_id' => 'La reserva no incluye el d├¡a de la semana de este horario.',
                ]);
            }

            $horario->update([
                'reserva_periodica_id' => $reservaId,
                'persona_id_updated' => $usuarioRolId,
            ]);

            return $horario->fresh();
        });
    }

    //.................................. desvincular ...................................
    public function desvincular(
        int $grupoId,
        int $horarioId,
        ?int $usuarioRolId
    ): HorariosGrupo {
        $this->autorizarGrupo($grupoId, 'grupos.editar');

        return DB::transaction(function () use (
            $grupoId,
            $horarioId,
            $usuarioRolId
        ) {
            $horario = HorariosGrupo::query()
                ->where('grupo_id', $grupoId)
                ->whereKey($horarioId)
                ->lockForUpdate()
                ->firstOrFail();

            $horario->update([
                'reserva_periodica_id' => null,
                'persona_id_updated' => $usuarioRolId,
            ]);

            return $horario->fresh();
        });
    }
}
