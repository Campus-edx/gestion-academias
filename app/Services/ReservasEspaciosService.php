<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Espacios;
use App\Models\HorariosCentro;
use App\Models\Reservas\ReservasEspacios;
use App\Models\Reservas\ReservasPeriodicas;
use App\Models\Usuarios;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservasEspaciosService
{
    private function usuarioActual(): Usuarios
    {
        $usuario = Auth::user();

        if (!$usuario instanceof Usuarios) {
            throw new AuthorizationException(
                'No se ha podido identificar al usuario.'
            );
        }

        return $usuario;
    }

    //.................................. esAdministradorGeneral ....................................................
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
            ->where('ur.fecha_inicio', '<=', now()->toDateString())
            ->where(function ($vigencia) {
                $vigencia->whereNull('ur.fecha_fin')
                    ->orWhere('ur.fecha_fin', '>=', now()->toDateString());
            })
            ->exists();
    }

    //.................................. tienePermisoCentro ....................................................
    private function tienePermisoCentro(
        Usuarios $usuario,
        string $permiso,
        int $centroId
    ): bool {
        return DB::table('v_usuarios_permisos')
            ->where('usuario_id', $usuario->id)
            ->where('permiso', $permiso)
            ->where(function ($consulta) use ($centroId) {
                $consulta->whereNull('centro_id')
                    ->orWhere('centro_id', $centroId);
            })
            ->exists();
    }

    //.................................. autorizarCentro ....................................................
    private function autorizarCentro(
        int $centroId,
        string $permiso
    ): object {
        $usuario = $this->usuarioActual();

        $consulta = DB::table('centros')
            ->where('id', $centroId);

        if (!$this->esAdministradorGeneral($usuario, $permiso)) {
            $consulta->where('empresa_id', $usuario->empresa_id);
        }

        $centro = $consulta->first();

        if (!$centro) {
            throw new AuthorizationException(
                'No tienes acceso a este centro.'
            );
        }

        if (!$this->tienePermisoCentro(
            $usuario,
            $permiso,
            $centroId
        )) {
            throw new AuthorizationException(
                'No tienes permiso para gestionar reservas en este centro.'
            );
        }

        return $centro;
    }

    //.................................. obtenerEspacioAutorizado ....................................................
    private function obtenerEspacioAutorizado(
        int $espacioId
    ): Espacios {
        $espacio = Espacios::query()
            ->find($espacioId);

        if (
            !$espacio
            || !$espacio->activo
            || !$espacio->reservable
        ) {
            throw ValidationException::withMessages([
                'espacio_id' =>
                'El espacio no existe, est├í inactivo o no admite reservas.',
            ]);
        }

        $this->autorizarCentro(
            (int) $espacio->centro_id,
            'reservas.editar'
        );

        return $espacio;
    }

    //.................................. usuarioRolAuditoria ....................................................
    private function usuarioRolAuditoria(
        ?int $usuarioRolId,
        int $centroId
    ): ?int {
        $usuario = $this->usuarioActual();
        $hoy = now()->toDateString();

        $consulta = DB::table('usuario_rol as ur')
            ->join('rol_permiso as rp', 'rp.rol_id', '=', 'ur.rol_id')
            ->join('permisos as p', 'p.id', '=', 'rp.permiso_id')
            ->where('ur.usuario_id', $usuario->id)
            ->where('p.codigo', 'reservas.editar')
            ->where('ur.fecha_inicio', '<=', $hoy)
            ->where(function ($vigencia) use ($hoy) {
                $vigencia->whereNull('ur.fecha_fin')
                    ->orWhere('ur.fecha_fin', '>=', $hoy);
            })
            ->where(function ($ambito) use ($centroId) {
                $ambito->whereNull('ur.centro_id')
                    ->orWhere('ur.centro_id', $centroId);
            });

        if ($usuarioRolId !== null) {
            $idValido = (clone $consulta)
                ->where('ur.id', $usuarioRolId)
                ->value('ur.id');

            if ($idValido !== null) {
                return (int) $idValido;
            }
        }

        $id = $consulta->orderBy('ur.id')->value('ur.id');

        return $id !== null ? (int) $id : null;
    }

    //.................................. obtenerEspacioParaCrear ....................................................
    public function obtenerEspacioParaCrear(int $espacioId): Espacios
    {
        return $this->obtenerEspacioAutorizado($espacioId)
            ->load('centro');
    }


    //.................................. obtenerReservaParaEditar ....................................................
    public function obtenerReservaParaEditar(int $reservaId): ReservasEspacios
    {
        $reserva = ReservasEspacios::query()
            ->with('espacio.centro')
            ->findOrFail($reservaId);

        if (
            $reserva->sesion_id !== null
            || $reserva->reserva_periodica_id !== null
        ) {
            throw ValidationException::withMessages([
                'reserva' => 'Esta reserva est├í vinculada a una sesi├│n o reserva peri├│dica y no se puede editar desde aqu├¡.',
            ]);
        }

        if (!in_array($reserva->estado, ['pendiente', 'confirmada'], true)) {
            throw ValidationException::withMessages([
                'reserva' => 'Solo se pueden editar reservas pendientes o confirmadas.',
            ]);
        }

        $this->autorizarCentro(
            (int) $reserva->espacio->centro_id,
            'reservas.editar'
        );

        return $reserva;
    }

    //.................................. listarPorEspacio ....................................................
    public function listarPorEspacio(
        int $espacioId
    ): \Illuminate\Database\Eloquent\Collection {
        $espacio = Espacios::query()->findOrFail($espacioId);

        $this->autorizarCentro(
            (int) $espacio->centro_id,
            'reservas.ver'
        );

        return ReservasEspacios::query()
            ->with([
                'sesion',
                'reservaPeriodica',
            ])
            ->where('espacio_id', $espacioId)
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->whereDate('fecha', '>=', now()->toDateString())
            ->orderByDesc('fecha')
            ->get();
    }

    //.................................. validarDisponibilidad ....................................................
    private function validarDisponibilidad(
        Espacios $espacio,
        array $datos,
        ?int $reservaExcluirId = null
    ): void {
        $fecha = Carbon::createFromFormat(
            'Y-m-d',
            $datos['fecha']
        );

        $diaSemana = $fecha->dayOfWeekIso;
        // No permitir reservas en d├¡as no lectivos generales o del centro.
        $diaNoLectivo = DB::table('dias_no_lectivos')
            ->whereDate('fecha', $datos['fecha'])
            ->where(function ($consulta) use ($espacio) {
                $consulta->whereNull('centro_id')
                    ->orWhere('centro_id', $espacio->centro_id);
            })
            ->exists();

        if ($diaNoLectivo) {
            throw ValidationException::withMessages([
                'fecha' => 'No se pueden realizar reservas en un d├¡a no lectivo.',
            ]);
        }
        $horaInicio = $datos['hora_inicio'];
        $horaFin = $datos['hora_fin'];

        if ($horaFin <= $horaInicio) {
            throw ValidationException::withMessages([
                'hora_fin' =>
                'La hora de finalizaci├│n debe ser posterior a la de inicio.',
            ]);
        }

        // Comprobar que todo el tramo est├í dentro de un horario de apertura.
        $horarioValido = HorariosCentro::query()
            ->where('centro_id', $espacio->centro_id)
            ->where('dia_semana', $diaSemana)
            ->where('hora_apertura', '<=', $horaInicio)
            ->where('hora_cierre', '>=', $horaFin)
            ->exists();

        if (!$horarioValido) {
            throw ValidationException::withMessages([
                'hora_inicio' =>
                'La reserva debe estar dentro de un tramo de apertura del centro.',
            ]);
        }

        // Comprobar solapamientos con reservas peri├│dicas activas.
        $solapamientoPeriodico = ReservasPeriodicas::query()
            ->where('espacio_id', $espacio->id)
            ->where('estado', 'activa')
            ->whereDate('fecha_inicio', '<=', $datos['fecha'])
            ->whereDate('fecha_fin', '>=', $datos['fecha'])
            ->whereHas('dias', function ($consulta) use ($diaSemana) {
                $consulta->where('dia_semana', $diaSemana);
            })
            ->where('hora_inicio', '<', $horaFin)
            ->where('hora_fin', '>', $horaInicio)
            ->exists();

        if ($solapamientoPeriodico) {
            throw ValidationException::withMessages([
                'hora_inicio' =>
                'El horario coincide con una reserva peri├│dica activa.',
            ]);
        }

        // Comprobar solapamientos con otras reservas puntuales vigentes.
        $solapamientoPuntual = ReservasEspacios::query()
            ->where('espacio_id', $espacio->id)
            ->whereDate('fecha', $datos['fecha'])
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->when(
                $reservaExcluirId !== null,
                fn($consulta) => $consulta->where('id', '<>', $reservaExcluirId)
            )
            ->where('hora_inicio', '<', $horaFin)
            ->where('hora_fin', '>', $horaInicio)
            ->exists();

        if ($solapamientoPuntual) {
            throw ValidationException::withMessages([
                'hora_inicio' =>
                'El horario coincide con otra reserva puntual pendiente o confirmada.',
            ]);
        }

        // Comprobar la capacidad del espacio.
        $asistentes = (int) ($datos['asistentes_previstos'] ?? 0);

        if ($asistentes > (int) $espacio->capacidad) {
            throw ValidationException::withMessages([
                'asistentes_previstos' =>
                'El n├║mero de asistentes supera la capacidad del espacio.',
            ]);
        }
    }

    //.................................. crear ....................................................
    public function crear(
        array $datos,
        ?int $usuarioRolId = null
    ): ReservasEspacios {
        return DB::transaction(function () use (
            $datos,
            $usuarioRolId
        ) {
            // Bloqueamos el espacio para evitar reservas simult├íneas
            // que superen las comprobaciones de disponibilidad.
            $espacio = Espacios::query()
                ->whereKey($datos['espacio_id'])
                ->lockForUpdate()
                ->first();

            if (
                !$espacio
                || !$espacio->activo
                || !$espacio->reservable
            ) {
                throw ValidationException::withMessages([
                    'espacio_id' =>
                    'El espacio no existe, est├í inactivo o no admite reservas.',
                ]);
            }

            $this->autorizarCentro(
                (int) $espacio->centro_id,
                'reservas.editar'
            );

            $this->validarDisponibilidad($espacio, $datos);

            $auditoriaId = $this->usuarioRolAuditoria(
                $usuarioRolId,
                (int) $espacio->centro_id
            );

            return ReservasEspacios::create([
                'espacio_id' => $espacio->id,
                'sesion_id' => null,
                'reserva_periodica_id' => null,
                'tipo' => $datos['tipo'],
                'motivo' => $datos['motivo'],
                'fecha' => $datos['fecha'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'asistentes_previstos' =>
                $datos['asistentes_previstos'] ?? null,
                'estado' => $espacio->requiere_aprobacion
                    ? 'pendiente'
                    : 'confirmada',
                'observaciones' => $datos['observaciones'] ?? null,
                'persona_id_created' => $auditoriaId,
            ]);
        });
    }

    //.................................. actualizar ....................................................
    public function actualizar(
        int $reservaId,
        array $datos,
        ?int $usuarioRolId = null
    ): ReservasEspacios {
        return DB::transaction(function () use (
            $reservaId,
            $datos,
            $usuarioRolId
        ) {
            $reserva = ReservasEspacios::query()
                ->whereKey($reservaId)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $reserva->sesion_id !== null
                || $reserva->reserva_periodica_id !== null
            ) {
                throw ValidationException::withMessages([
                    'reserva' => 'Esta reserva est├í vinculada a una sesi├│n o reserva peri├│dica y no se puede editar desde aqu├¡.',
                ]);
            }

            if (!in_array($reserva->estado, ['pendiente', 'confirmada'], true)) {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se pueden editar reservas pendientes o confirmadas.',
                ]);
            }

            $espacio = $this->obtenerEspacioAutorizado(
                (int) $reserva->espacio_id
            );

            $espacio = Espacios::query()
                ->whereKey($espacio->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->validarDisponibilidad(
                $espacio,
                $datos,
                $reserva->id
            );

            $auditoriaId = $this->usuarioRolAuditoria(
                $usuarioRolId,
                (int) $espacio->centro_id
            );

            $reserva->update([
                'tipo' => $datos['tipo'],
                'motivo' => $datos['motivo'],
                'fecha' => $datos['fecha'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'asistentes_previstos' => $datos['asistentes_previstos'] ?? null,
                'observaciones' => $datos['observaciones'] ?? null,
                'persona_id_updated' => $auditoriaId,
            ]);

            return $reserva->fresh();
        });
    }

    //.................................. cancelar ....................................................
    public function cancelar(
        int $reservaId,
        ?string $motivoCancelacion = null,
        ?int $usuarioRolId = null
    ): ReservasEspacios {
        return DB::transaction(function () use (
            $reservaId,
            $motivoCancelacion,
            $usuarioRolId
        ) {
            $reserva = ReservasEspacios::query()
                ->with('espacio')
                ->whereKey($reservaId)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $reserva->sesion_id !== null
                || $reserva->reserva_periodica_id !== null
            ) {
                throw ValidationException::withMessages([
                    'reserva' => 'Esta reserva est├í vinculada a una sesi├│n o reserva peri├│dica y no se puede cancelar desde aqu├¡.',
                ]);
            }

            if (!in_array($reserva->estado, ['pendiente', 'confirmada'], true)) {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se pueden cancelar reservas pendientes o confirmadas.',
                ]);
            }

            $centroId = (int) $reserva->espacio->centro_id;

            $this->autorizarCentro($centroId, 'reservas.editar');

            $auditoriaId = $this->usuarioRolAuditoria(
                $usuarioRolId,
                $centroId,
                'reservas.editar'
            );

            $reserva->update([
                'estado' => 'cancelada',
                'motivo_cancelacion' => $motivoCancelacion,
                'persona_id_updated' => $auditoriaId,
            ]);

            return $reserva->fresh(['espacio']);
        });
    }

    //.................................. cancelarParaSesion ....................................................
    public function cancelarParaSesion(
        int $reservaId,
        int $sesionId,
        int $usuarioRolId,
        ?string $motivoCancelacion = null
    ): ReservasEspacios {
        return DB::transaction(function () use (
            $reservaId,
            $sesionId,
            $usuarioRolId,
            $motivoCancelacion
        ) {
            $reserva = ReservasEspacios::query()
                ->with('espacio')
                ->whereKey($reservaId)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                (int) $reserva->sesion_id !== $sesionId
                || $reserva->reserva_periodica_id !== null
            ) {
                throw ValidationException::withMessages([
                    'reserva' => 'La reserva no pertenece a esta sesión.',
                ]);
            }

            if (!in_array($reserva->estado, ['pendiente', 'confirmada'], true)) {
                throw ValidationException::withMessages([
                    'reserva' => 'La reserva ya no está pendiente o confirmada.',
                ]);
            }

            $centroId = (int) $reserva->espacio->centro_id;

            $this->autorizarCentro($centroId, 'sesiones.editar');

            $reserva->update([
                'estado' => 'cancelada',
                'motivo_cancelacion' => $motivoCancelacion,
                'persona_id_updated' => $usuarioRolId,
            ]);

            return $reserva->fresh(['espacio']);
        });
    }

    //.................................. actualizarParaSesion ....................................................
    public function actualizarParaSesion(
        int $reservaId,
        int $sesionId,
        int $espacioId,
        array $datos,
        int $usuarioRolId
    ): ReservasEspacios {
        return DB::transaction(function () use (
            $reservaId,
            $sesionId,
            $espacioId,
            $datos,
            $usuarioRolId
        ) {
            $reserva = ReservasEspacios::query()
                ->whereKey($reservaId)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                (int) $reserva->sesion_id !== $sesionId
                || $reserva->reserva_periodica_id !== null
            ) {
                throw ValidationException::withMessages([
                    'reserva' => 'La reserva no pertenece a esta sesión.',
                ]);
            }

            if (!in_array($reserva->estado, ['pendiente', 'confirmada', 'cancelada'], true)) {
                throw ValidationException::withMessages([
                    'reserva' => 'No se puede actualizar esta reserva.',
                ]);
            }

            $espacio = Espacios::query()
                ->whereKey($espacioId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$espacio->activo || !$espacio->reservable) {
                throw ValidationException::withMessages([
                    'espacio_id' => 'El espacio no está activo o no admite reservas.',
                ]);
            }

            $this->autorizarCentro(
                (int) $espacio->centro_id,
                'sesiones.editar'
            );

            $this->validarDisponibilidad(
                $espacio,
                [
                    'fecha' => $datos['fecha'],
                    'hora_inicio' => $datos['hora_inicio'],
                    'hora_fin' => $datos['hora_fin'],
                    'asistentes_previstos' => 0,
                ],
                $reserva->id
            );

            $datosActualizacion = [
                'espacio_id' => $espacio->id,
                'fecha' => $datos['fecha'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'observaciones' => $datos['observaciones'] ?? null,
                'persona_id_updated' => $usuarioRolId,
            ];

            if ($reserva->estado === 'cancelada') {
                $datosActualizacion['estado'] = $espacio->requiere_aprobacion
                    ? 'pendiente'
                    : 'confirmada';

                $datosActualizacion['motivo_cancelacion'] = null;
            }

            $reserva->update($datosActualizacion);

            return $reserva->fresh(['espacio']);
        });
    }

    //.................................. crearParaSesion ....................................................
    public function crearParaSesion(
        int $espacioId,
        int $sesionId,
        array $datos,
        int $usuarioRolId
    ): ReservasEspacios {
        return DB::transaction(function () use (
            $espacioId,
            $sesionId,
            $datos,
            $usuarioRolId
        ) {
            $espacio = Espacios::query()
                ->lockForUpdate()
                ->findOrFail($espacioId);

            if (!$espacio->activo || !$espacio->reservable) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'espacio_id' => 'El espacio no está activo o no admite reservas.',
                ]);
            }

            $this->autorizarCentro(
                (int) $espacio->centro_id,
                'sesiones.editar'
            );

            $datosReserva = [
                'fecha' => $datos['fecha'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'asistentes_previstos' => 0,
            ];

            $this->validarDisponibilidad($espacio, $datosReserva);

            return ReservasEspacios::create([
                'espacio_id' => $espacio->id,
                'sesion_id' => $sesionId,
                'reserva_periodica_id' => null,
                'tipo' => 'clase',
                'motivo' => 'Sesión',
                'fecha' => $datos['fecha'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'asistentes_previstos' => 0,
                'estado' => $espacio->requiere_aprobacion
                    ? 'pendiente'
                    : 'confirmada',
                'observaciones' => $datos['observaciones'] ?? null,
                'persona_id_created' => $usuarioRolId,
            ]);
        });
    }
}
