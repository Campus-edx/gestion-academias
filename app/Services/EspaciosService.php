<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Espacios;
use App\Models\Usuarios;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EspaciosService
{
    private function usuarioActual(): Usuarios
    {
        $usuario = Auth::user();

        if (!$usuario instanceof Usuarios) {
            throw new AuthorizationException(
                'Debes iniciar sesi├│n para acceder a los espacios.'
            );
        }

        return $usuario;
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
            ->where('ur.fecha_inicio', '<=', now()->toDateString())
            ->where(function ($vigencia) {
                $vigencia->whereNull('ur.fecha_fin')
                    ->orWhere('ur.fecha_fin', '>=', now()->toDateString());
            })
            ->exists();
    }


    //.................................. tienePermisoCentro ...................................
    private function tienePermisoCentro(
        Usuarios $usuario,
        string $permiso,
        int $centroId
    ): bool {
        return DB::table('v_usuarios_permisos')
            ->where('usuario_id', $usuario->id)
            ->where('permiso', $permiso)
            ->where(function ($ambito) use ($centroId) {
                $ambito->whereNull('centro_id')
                    ->orWhere('centro_id', $centroId);
            })
            ->exists();
    }


    //.................................. autorizarCentro ...................................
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

        if (!$this->tienePermisoCentro($usuario, $permiso, $centroId)) {
            throw new AuthorizationException(
                'No tienes permiso para gestionar espacios en este centro.'
            );
        }

        return $centro;
    }


    //.................................. usuarioRolAuditoria ...................................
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


    //.................................. listar ...................................
    public function listar(): Collection
    {
        $usuario = $this->usuarioActual();
        $permiso = 'centros.ver';

        $esAdministradorGeneral = $this->esAdministradorGeneral(
            $usuario,
            $permiso
        );

        $consulta = DB::table('espacios as e')
            ->join('centros as c', 'c.id', '=', 'e.centro_id')
            ->select('e.id');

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

        return Espacios::query()
            ->with(['centro.empresa', 'tipoEspacio'])
            ->whereIn('id', $consulta)
            ->orderBy('nombre')
            ->get();
    }

    //.................................. listarPorCentro ...................................
    public function listarPorCentro(int $centroId): Collection
    {
        $this->autorizarCentro($centroId, 'centros.ver');

        return Espacios::query()
            ->with(['centro.empresa', 'tipoEspacio'])
            ->where('centro_id', $centroId)
            ->orderBy('nombre')
            ->get();
    }


    //.................................. obtenerAutorizado ...................................
    private function obtenerAutorizado(
        int $id,
        string $permiso
    ): Espacios {
        $espacio = Espacios::query()
            ->with([
                'centro.empresa',
                'tipoEspacio',
                'reservasPeriodicas.dias',
                'reservasPeriodicas.horariosGrupo.grupo',
            ])
            ->findOrFail($id);

        $this->autorizarCentro(
            (int) $espacio->centro_id,
            $permiso
        );

        return $espacio;
    }


    //.................................. obtener ...................................
    public function obtener(int $id): Espacios
    {
        return $this->obtenerAutorizado($id, 'centros.ver');
    }


    //.................................. obtenerParaEditar ...................................
    public function obtenerParaEditar(int $id): Espacios
    {
        return $this->obtenerAutorizado($id, 'centros.editar');
    }


    //.................................. centrosDisponibles ...................................
    public function centrosDisponibles(): Collection
    {
        $usuario = $this->usuarioActual();
        $permiso = 'centros.editar';

        $consulta = DB::table('centros as c')
            ->select('c.id', 'c.nombre', 'c.empresa_id');

        if (!$this->esAdministradorGeneral($usuario, $permiso)) {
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
            ->orderBy('c.nombre')
            ->get();
    }


    //.................................. tiposDisponibles ...................................
    public function tiposDisponibles(): Collection
    {
        return DB::table('tipos_espacio')
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();
    }


    //.................................. puedeCrear ...................................
    public function puedeCrear(): bool
    {
        return $this->centrosDisponibles()->isNotEmpty();
    }

    //.................................. puedeCrearEnCentro ...................................
    public function puedeCrearEnCentro(int $centroId): bool
    {
        try {
            $this->autorizarCentro($centroId, 'centros.editar');

            return true;
        } catch (AuthorizationException $e) {
            return false;
        }
    }


    //.................................. autorizarCreacion ...................................
    public function autorizarCreacion(): void
    {
        if (!$this->puedeCrear()) {
            throw new AuthorizationException(
                'No tienes permiso para crear espacios en ning├║n centro.'
            );
        }
    }


    //.................................. crear ...................................
    public function crear(
        array $datos,
        ?int $usuarioRolId = null
    ): Espacios {
        $centro = $this->autorizarCentro(
            (int) $datos['centro_id'],
            'centros.editar'
        );

        $tipoActivo = DB::table('tipos_espacio')
            ->where('id', $datos['tipo_espacio_id'])
            ->where('activo', true)
            ->exists();

        if (!$tipoActivo) {
            throw ValidationException::withMessages([
                'tipo_espacio_id' => 'El tipo de espacio no existe o est├í inactivo.',
            ]);
        }

        $auditoriaId = $this->usuarioRolAuditoria(
            $usuarioRolId,
            (int) $centro->id,
            'centros.editar'
        );

        return DB::transaction(function () use (
            $datos,
            $auditoriaId
        ) {
            $espacio = Espacios::create([
                'centro_id' => $datos['centro_id'],
                'tipo_espacio_id' => $datos['tipo_espacio_id'],
                'nombre' => $datos['nombre'],
                'ubicacion' => $datos['ubicacion'] ?? null,
                'capacidad' => $datos['capacidad'],
                'superficie_m2' => $datos['superficie_m2'] ?? null,
                'reservable' => $datos['reservable'] ?? true,
                'requiere_aprobacion' => $datos['requiere_aprobacion'] ?? false,
                'observaciones' => $datos['observaciones'] ?? null,
                'activo' => $datos['activo'] ?? true,
                'persona_id_created' => $auditoriaId,
            ]);

            return $espacio->load(['centro.empresa', 'tipoEspacio']);
        });
    }


    //.................................. actualizar ...................................
    public function actualizar(
        int $id,
        array $datos,
        ?int $usuarioRolId = null
    ): Espacios {
        $espacio = $this->obtenerParaEditar($id);

        if (
            isset($datos['centro_id'])
            && (int) $datos['centro_id'] !== (int) $espacio->centro_id
        ) {
            throw ValidationException::withMessages([
                'centro_id' => 'No se puede cambiar el centro de un espacio existente.',
            ]);
        }

        $tipoActivo = DB::table('tipos_espacio')
            ->where('id', $datos['tipo_espacio_id'])
            ->where('activo', true)
            ->exists();

        if (!$tipoActivo) {
            throw ValidationException::withMessages([
                'tipo_espacio_id' => 'El tipo de espacio no existe o est├í inactivo.',
            ]);
        }

        $auditoriaId = $this->usuarioRolAuditoria(
            $usuarioRolId,
            (int) $espacio->centro_id,
            'centros.editar'
        );

        return DB::transaction(function () use (
            $espacio,
            $datos,
            $auditoriaId
        ) {
            $espacio->update([
                'tipo_espacio_id' => $datos['tipo_espacio_id'],
                'nombre' => $datos['nombre'],
                'ubicacion' => $datos['ubicacion'] ?? null,
                'capacidad' => $datos['capacidad'],
                'superficie_m2' => $datos['superficie_m2'] ?? null,
                'reservable' => $datos['reservable'] ?? true,
                'requiere_aprobacion' => $datos['requiere_aprobacion'] ?? false,
                'observaciones' => $datos['observaciones'] ?? null,
                'activo' => $datos['activo'] ?? true,
                'persona_id_updated' => $auditoriaId,
            ]);

            return $espacio->refresh()
                ->load(['centro.empresa', 'tipoEspacio']);
        });
    }
}
