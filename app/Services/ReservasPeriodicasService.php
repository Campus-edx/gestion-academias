<?php

namespace App\Services;

use App\Models\Reservas\ReservasPeriodicas;
use App\Models\Usuarios;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReservasPeriodicasService
{

    //.................................. usuarioActual ....................................................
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

    // Comprueba si el usuario puede acceder al formulario de creaci├│n.
    public function autorizarCreacion(): void
    {
        $usuario = $this->usuarioActual();

        $puedeCrear = DB::table('v_usuarios_permisos')
            ->where('usuario_id', $usuario->id)
            ->where('permiso', 'reservas.editar')
            ->exists();

        if (!$puedeCrear) {
            throw new AuthorizationException(
                'No tienes permiso para crear reservas peri├│dicas.'
            );
        }
    }

    //.................................. tienePermisoGlobal ....................................................
    private function tienePermisoGlobal(
        Usuarios $usuario,
        string $permiso
    ): bool {
        return DB::table('v_usuarios_permisos')
            ->where('usuario_id', $usuario->id)
            ->where('permiso', $permiso)
            ->whereNull('centro_id')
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

    //.................................. puedeVerEnCentro ....................................................
    public function puedeVerEnCentro(int $centroId): bool
    {
        try {
            $this->autorizarCentro($centroId, 'reservas.ver');

            return true;
        } catch (AuthorizationException $e) {
            return false;
        }
    }

    //.................................. puedeEditarEnCentro ....................................................
    public function puedeEditarEnCentro(int $centroId): bool
    {
        try {
            $this->autorizarCentro($centroId, 'reservas.editar');

            return true;
        } catch (AuthorizationException $e) {
            return false;
        }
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


    //.................................. autorizarCentro ....................................................
    private function autorizarCentro(
        int $centroId,
        string $permiso
    ) {
        $usuario = $this->usuarioActual();

        $esAdministradorGeneral = $this->esAdministradorGeneral(
            $usuario,
            $permiso
        );

        $consulta = DB::table('centros')
            ->where('id', $centroId);

        if (!$esAdministradorGeneral) {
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

    //.................................. autorizarEspacio .....................................................
    private function autorizarEspacio(
        int $espacioId,
        string $permiso
    ) {
        $espacio = DB::table('espacios as e')
            ->join('centros as c', 'c.id', '=', 'e.centro_id')
            ->where('e.id', $espacioId)
            ->where('e.activo', true)
            ->where('e.reservable', true)
            ->select('e.*', 'c.empresa_id')
            ->first();

        if (!$espacio) {
            throw ValidationException::withMessages([
                'espacio_id' => 'El espacio no existe, est├í inactivo o no admite reservas.',
            ]);
        }

        $this->autorizarCentro(
            (int) $espacio->centro_id,
            $permiso
        );

        return $espacio;
    }

    //.................................. usuarioRolAuditoria ....................................................
    private function usuarioRolAuditoria(
        ?int $usuarioRolId,
        int $centroId,
        string $permiso
    ): ?int {
        $usuario = $this->usuarioActual();
        $hoy = now()->toDateString();

        $consulta = DB::table('usuario_rol as ur')
            ->join('rol_permiso as rp', 'rp.rol_id', '=', 'ur.rol_id')
            ->join('permisos as p', 'p.id', '=', 'rp.permiso_id')
            ->where('ur.usuario_id', $usuario->id)
            ->where('p.codigo', $permiso)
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

    //.................................. obtenerReservaAutorizada ....................................................
    private function obtenerReservaAutorizada(
        int $id,
        string $permiso
    ): ReservasPeriodicas {
        $reserva = ReservasPeriodicas::query()
            ->findOrFail($id);

        $espacio = DB::table('espacios')
            ->where('id', $reserva->espacio_id)
            ->first();

        if (!$espacio) {
            throw new AuthorizationException(
                'No se puede localizar el espacio de esta reserva.'
            );
        }

        $this->autorizarCentro(
            (int) $espacio->centro_id,
            $permiso
        );

        return $reserva;
    }

    //.................................. validarDatos ....................................................
    private function validarDatos(array $datos): array
    {
        $validados = Validator::make($datos, [
            'espacio_id' => [
                'required',
                'integer',
                'exists:espacios,id',
            ],
            'tipo' => [
                'required',
                'in:clase,reunion,examen,evento,mantenimiento,externa,otro',
            ],
            'motivo' => [
                'required',
                'string',
                'max:150',
            ],
            'fecha_inicio' => [
                'required',
                'date',
            ],
            'fecha_fin' => [
                'required',
                'date',
                'after_or_equal:fecha_inicio',
            ],
            'hora_inicio' => [
                'required',
                'date_format:H:i',
            ],
            'hora_fin' => [
                'required',
                'date_format:H:i',
            ],
            'dias' => [
                'required',
                'array',
                'min:1',
            ],
            'dias.*' => [
                'required',
                'integer',
                'distinct',
                'between:1,7',
            ],
            'observaciones' => [
                'nullable',
                'string',
            ],
        ])->validate();

        if ($validados['hora_fin'] <= $validados['hora_inicio']) {
            throw ValidationException::withMessages([
                'hora_fin' => 'La hora de fin debe ser posterior a la hora de inicio.',
            ]);
        }

        $validados['dias'] = array_map(
            'intval',
            $validados['dias']
        );

        sort($validados['dias']);

        return $validados;
    }


    //.................................. listar ....................................................
    public function listar(): Collection
    {
        $usuario = $this->usuarioActual();
        $permiso = 'reservas.ver';

        $esAdministradorGeneral = $this->esAdministradorGeneral(
            $usuario,
            $permiso
        );

        $consulta = DB::table('reservas_periodicas as rp')
            ->join('espacios as e', 'e.id', '=', 'rp.espacio_id')
            ->join('centros as c', 'c.id', '=', 'e.centro_id')
            ->select('rp.id');

        if (!$esAdministradorGeneral) {
            $consulta->where('c.empresa_id', $usuario->empresa_id);
        }

        $consulta->whereExists(function ($permisos) use ($usuario, $permiso) {
            $permisos->selectRaw('1')
                ->from('v_usuarios_permisos as vp')
                ->where('vp.usuario_id', $usuario->id)
                ->where('vp.permiso', $permiso)
                ->where(function ($ambito) {
                    $ambito->whereNull('vp.centro_id')
                        ->orWhereColumn('vp.centro_id', 'c.id');
                });
        });

        $ids = $consulta->pluck('rp.id');

        return ReservasPeriodicas::query()
            ->with(['espacio', 'dias'])
            ->whereIn('id', $ids)
            ->orderByDesc('fecha_inicio')
            ->get();
    }

    //.................................. listarPorEspacio ....................................................
    public function listarPorEspacio(int $espacioId): Collection
    {
        $centroId = DB::table('espacios')
            ->where('id', $espacioId)
            ->value('centro_id');

        if ($centroId === null) {
            throw new AuthorizationException(
                'No se puede localizar el centro de este espacio.'
            );
        }

        $this->autorizarCentro(
            (int) $centroId,
            'reservas.ver'
        );

        return ReservasPeriodicas::query()
            ->with([
                'dias',
                'horariosGrupo.grupo',
            ])
            ->where('espacio_id', $espacioId)
            ->where('estado', '!=', 'cancelada')
            ->orderByDesc('fecha_inicio')
            ->get();
    }

    //.................................. obtener + obtenerReservaAutorizada ....................................................
    public function obtener(int $id): ReservasPeriodicas
    {
        $reserva = $this->obtenerReservaAutorizada(
            $id,
            'reservas.ver'
        );

        return $reserva->load(['espacio', 'dias']);
    }

    // OBTENER PARA EDICI├ôN: exige permiso de edici├│n.
    public function obtenerParaEditar(int $id): ReservasPeriodicas
    {
        $reserva = $this->obtenerReservaAutorizada(
            $id,
            'reservas.editar'
        );

        return $reserva->load(['espacio', 'dias']);
    }


    //.................................. espaciosDisponibles ....................................................
    // ESPACIOS disponibles para crear o editar una reserva.
    public function espaciosDisponibles(?int $centroId = null): Collection
    {
        $usuario = $this->usuarioActual();
        $permiso = 'reservas.editar';

        $esAdministradorGeneral = $this->esAdministradorGeneral(
            $usuario,
            $permiso
        );

        $consulta = DB::table('espacios as e')
            ->join('centros as c', 'c.id', '=', 'e.centro_id')
            ->where('e.activo', true)
            ->where('e.reservable', true);

        if ($centroId !== null) {
            $this->autorizarCentro($centroId, $permiso);
            $consulta->where('c.id', $centroId);
        } elseif (!$esAdministradorGeneral) {
            $consulta->where('c.empresa_id', $usuario->empresa_id);
        }

        $consulta->whereExists(function ($permisos) use ($usuario, $permiso) {
            $permisos->selectRaw('1')
                ->from('v_usuarios_permisos as vp')
                ->where('vp.usuario_id', $usuario->id)
                ->where('vp.permiso', $permiso)
                ->where(function ($ambito) {
                    $ambito->whereNull('vp.centro_id')
                        ->orWhereColumn('vp.centro_id', 'c.id');
                });
        });

        return $consulta
            ->orderBy('c.id')
            ->orderBy('e.nombre')
            ->get([
                'e.id',
                'e.nombre',
                'e.centro_id',
                'c.empresa_id',
                'c.nombre as centro_nombre',
            ]);
    }

    //.................................. crear ....................................................
    public function crear(
        array $datos,
        ?int $usuarioRolId = null
    ): ReservasPeriodicas {
        $datos = $this->validarDatos($datos);

        $espacio = $this->autorizarEspacio(
            (int) $datos['espacio_id'],
            'reservas.editar'
        );

        $auditoriaId = $this->usuarioRolAuditoria(
            $usuarioRolId,
            (int) $espacio->centro_id,
            'reservas.editar'
        );

        return DB::transaction(function () use (
            $datos,
            $auditoriaId
        ) {
            $dias = $datos['dias'];
            unset($datos['dias']);

            $reserva = ReservasPeriodicas::create([
                ...$datos,
                'estado' => 'activa',
                'persona_id_created' => $auditoriaId,
            ]);

            foreach ($dias as $dia) {
                $reserva->dias()->create([
                    'dia_semana' => $dia,
                    'persona_id_created' => $auditoriaId,
                ]);
            }

            return $reserva->load(['espacio', 'dias']);
        });
    }

    //.................................. actualizar ....................................................
    public function actualizar(
        int $id,
        array $datos,
        ?int $usuarioRolId = null
    ): ReservasPeriodicas {
        $reserva = $this->obtenerReservaAutorizada(
            $id,
            'reservas.editar'
        );

        if ($reserva->estado !== 'activa') {
            throw ValidationException::withMessages([
                'estado' => 'No se puede modificar una reserva cancelada.',
            ]);
        }

        $datos = $this->validarDatos($datos);

        $espacio = $this->autorizarEspacio(
            (int) $datos['espacio_id'],
            'reservas.editar'
        );

        $auditoriaId = $this->usuarioRolAuditoria(
            $usuarioRolId,
            (int) $espacio->centro_id,
            'reservas.editar'
        );

        return DB::transaction(function () use (
            $reserva,
            $datos,
            $auditoriaId
        ) {
            $diasNuevos = $datos['dias'];
            unset($datos['dias']);

            $diasActuales = $reserva->dias()
                ->pluck('dia_semana')
                ->map(fn($dia) => (int) $dia)
                ->all();

            $diasAInsertar = array_diff(
                $diasNuevos,
                $diasActuales
            );

            // Primero a├▒adimos los d├¡as nuevos.
            foreach ($diasAInsertar as $dia) {
                $reserva->dias()->create([
                    'dia_semana' => $dia,
                    'persona_id_created' => $auditoriaId,
                ]);
            }

            // Despu├®s actualizamos los datos de la reserva.
            $reserva->update([
                ...$datos,
                'persona_id_updated' => $auditoriaId,
            ]);

            // Por ├║ltimo eliminamos los d├¡as que ya no se necesitan.
            $reserva->dias()
                ->whereNotIn('dia_semana', $diasNuevos)
                ->delete();

            return $reserva->fresh(['espacio', 'dias']);
        });
    }

    //.................................. cancelar ....................................................
    public function cancelar(
        int $id,
        ?int $usuarioRolId = null,
        bool $confirmarHorarios = false
    ): ReservasPeriodicas {
        $reserva = $this->obtenerReservaAutorizada(
            $id,
            'reservas.editar'
        );

        return DB::transaction(function () use (
            $reserva,
            $usuarioRolId,
            $confirmarHorarios
        ) {
            $reserva = ReservasPeriodicas::query()
                ->whereKey($reserva->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($reserva->estado === 'cancelada') {
                return $reserva->load(['espacio', 'dias']);
            }

            // Comprobar si existen horarios de grupo vinculados.
            $horariosVinculados = DB::table('horarios_grupo')
                ->where('reserva_periodica_id', $reserva->id)
                ->count();

            // Si hay horarios, exigir confirmaci├│n expresa.
            if ($horariosVinculados > 0 && !$confirmarHorarios) {
                throw ValidationException::withMessages([
                    'confirmar_horarios' =>
                    "Esta reserva tiene {$horariosVinculados} horario(s) de grupo vinculado(s). "
                        . 'Confirma la cancelaci├│n para continuar. Los horarios de los grupos no se eliminar├ín.',
                ]);
            }

            $espacio = DB::table('espacios')
                ->where('id', $reserva->espacio_id)
                ->first();

            $auditoriaId = $this->usuarioRolAuditoria(
                $usuarioRolId,
                (int) $espacio->centro_id,
                'reservas.editar'
            );

            $reserva->update([
                'estado' => 'cancelada',
                'persona_id_updated' => $auditoriaId,
            ]);

            return $reserva->fresh(['espacio', 'dias']);
        });
    }
}
