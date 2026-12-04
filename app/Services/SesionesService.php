<?php

namespace App\Services;

use App\Models\Usuarios;
use App\Models\Sesiones\Sesiones;
use App\Models\CursoModulo;
use App\Models\ProfesorEmpresa;
use App\Models\Espacios;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SesionesService
{
    //.................................. usuarioActual ....................................................
    private function usuarioActual(): Usuarios
    {
        $usuario = Auth::user();

        if (!$usuario instanceof Usuarios) {
            throw new AuthorizationException(
                'Debes iniciar sesión para acceder a las sesiones.'
            );
        }

        return $usuario;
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

    //.................................. esAdministradorGeneral ....................................................
    private function esAdministradorGeneral(
        Usuarios $usuario,
        string $permiso
    ): bool {
        $hoy = now()->toDateString();

        return DB::table('usuario_rol as ur')
            ->join('roles as r', 'r.id', '=', 'ur.rol_id')
            ->join('rol_permiso as rp', 'rp.rol_id', '=', 'r.id')
            ->join('permisos as p', 'p.id', '=', 'rp.permiso_id')
            ->where('ur.usuario_id', $usuario->id)
            ->where('r.codigo', 'administrador_general')
            ->where('p.codigo', $permiso)
            ->where('ur.fecha_inicio', '<=', $hoy)
            ->where(function ($vigencia) use ($hoy) {
                $vigencia->whereNull('ur.fecha_fin')
                    ->orWhere('ur.fecha_fin', '>=', $hoy);
            })
            ->exists();
    }

    //.................................. autorizarCentro ....................................................
    private function autorizarCentro(
        int $centroId,
        string $permiso
    ) {
        $usuario = $this->usuarioActual();

        $administradorGeneral = $this->esAdministradorGeneral(
            $usuario,
            $permiso
        );

        $consulta = DB::table('centros')
            ->where('id', $centroId);

        if (!$administradorGeneral) {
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
                'No tienes permiso para acceder a las sesiones de este centro.'
            );
        }

        return $centro;
    }

    //.................................. consultaSesiones ....................................................
    private function consultaSesiones(string $permiso)
    {
        $usuario = $this->usuarioActual();

        $administradorGeneral = $this->esAdministradorGeneral(
            $usuario,
            $permiso
        );

        return Sesiones::query()
            ->with([
                'grupos.grupo.curso',
                'grupos.cursoModulo.modulo',
                'docentes.profesorEmpresa.profesor.persona',
                'reservaEspacio.espacio',
                'asistencias',
            ])
            ->whereHas('grupos.grupo', function ($grupos) use (
                $usuario,
                $permiso,
                $administradorGeneral
            ) {
                $grupos->whereHas('centro', function ($centros) use (
                    $usuario,
                    $permiso,
                    $administradorGeneral
                ) {
                    if (!$administradorGeneral) {
                        $centros->where(
                            'centros.empresa_id',
                            $usuario->empresa_id
                        );
                    }

                    $centros->whereExists(function ($consulta) use (
                        $usuario,
                        $permiso
                    ) {
                        $consulta->selectRaw('1')
                            ->from('v_usuarios_permisos as vp')
                            ->where('vp.usuario_id', $usuario->id)
                            ->where('vp.permiso', $permiso)
                            ->where(function ($ambito) {
                                $ambito->whereNull('vp.centro_id')
                                    ->orWhereColumn(
                                        'vp.centro_id',
                                        'centros.id'
                                    );
                            });
                    });
                });
            });
    }

    //.................................. listar ....................................................
    public function listar()
    {
        return $this->consultaSesiones('sesiones.ver')
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->get();
    }

    //.................................. obtener ....................................................
    public function obtener(int $sesionId): Sesiones
    {
        return $this->consultaSesiones('sesiones.ver')
            ->where('id', $sesionId)
            ->firstOrFail();
    }


    //.................................. validarDocentes ....................................................
    private function validarDocentes(
        array $profesorEmpresaIds,
        int $empresaId,
        int $moduloId,
        string $fecha,
        string $horaInicio,
        string $horaFin,
        ?int $sesionId = null
    ): array {
        $profesorEmpresaIds = array_values(array_unique(array_map(
            'intval',
            $profesorEmpresaIds
        )));

        if (empty($profesorEmpresaIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'profesor_empresa_ids' => 'Debes seleccionar al menos un docente.',
            ]);
        }

        $diaSemana = \Carbon\Carbon::parse($fecha)->dayOfWeekIso;

        $vinculaciones = DB::table('profesor_empresa as pe')
            ->join('profesores as p', 'p.id', '=', 'pe.profesor_id')
            ->whereIn('pe.id', $profesorEmpresaIds)
            ->where('pe.empresa_id', $empresaId)
            ->where('pe.fecha_inicio', '<=', $fecha)
            ->where(function ($consulta) use ($fecha) {
                $consulta->whereNull('pe.fecha_fin')
                    ->orWhere('pe.fecha_fin', '>=', $fecha);
            })
            ->where('p.activo', true)
            ->select('pe.id', 'pe.profesor_id')
            ->get();

        if ($vinculaciones->count() !== count($profesorEmpresaIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'profesor_empresa_ids' => 'Algún docente no está activo o no tiene una vinculación vigente con la empresa en la fecha de la sesión.',
            ]);
        }

        foreach ($vinculaciones as $vinculacion) {
            $disponible = DB::table('disponibilidad_profesores')
                ->where('profesor_id', $vinculacion->profesor_id)
                ->where('dia_semana', $diaSemana)
                ->where('hora_inicio', '<=', $horaInicio)
                ->where('hora_fin', '>=', $horaFin)
                ->where(function ($consulta) use ($fecha) {
                    $consulta->whereNull('fecha_inicio')
                        ->orWhere('fecha_inicio', '<=', $fecha);
                })
                ->where(function ($consulta) use ($fecha) {
                    $consulta->whereNull('fecha_fin')
                        ->orWhere('fecha_fin', '>=', $fecha);
                })
                ->exists();

            $solapamiento = DB::table('sesion_docente as sd')
                ->join('profesor_empresa as pe', 'pe.id', '=', 'sd.profesor_empresa_id')
                ->join('sesiones as s', 's.id', '=', 'sd.sesion_id')
                ->where('pe.profesor_id', $vinculacion->profesor_id)
                ->where('s.fecha', $fecha)
                ->where('s.estado', '<>', 'cancelada')
                ->where('s.hora_inicio', '<', $horaFin)
                ->where('s.hora_fin', '>', $horaInicio)
                ->when($sesionId !== null, function ($consulta) use ($sesionId) {
                    $consulta->where('s.id', '<>', $sesionId);
                })
                ->exists();

            if ($solapamiento) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'profesor_empresa_ids' => 'Uno de los docentes ya tiene otra sesión programada en ese día y horario.',
                ]);
            }

            if (!$disponible) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'profesor_empresa_ids' => 'Uno de los docentes no tiene disponibilidad para el día y horario seleccionados.',
                ]);
            }

            $habilitado = DB::table('profesor_modulo')
                ->where('profesor_id', $vinculacion->profesor_id)
                ->where('modulo_id', $moduloId)
                ->exists();

            if (!$habilitado) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'profesor_empresa_ids' => 'Uno de los docentes no está habilitado para impartir el módulo seleccionado.',
                ]);
            }
        }

        return $vinculaciones->all();
    }

    //.................................. validarDatosSesion ....................................................
    private function validarDatosSesion(array $datos): array
    {
        $validador = \Illuminate\Support\Facades\Validator::make($datos, [
            'fecha' => ['required', 'date'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'modalidad' => ['required', 'in:presencial,online'],
            'enlace' => ['nullable', 'required_if:modalidad,online', 'url'],
            'estado' => ['required', 'in:programada'],
            'observaciones' => ['nullable', 'string'],
            'grupo_ids' => ['required', 'array', 'min:1'],
            'grupo_ids.*' => ['required', 'integer', 'distinct'],
            'curso_modulo_id' => ['required', 'integer'],
            'profesor_empresa_ids' => ['required', 'array', 'min:1'],
            'profesor_empresa_ids.*' => ['required', 'integer', 'distinct'],
            'espacio_id' => ['nullable', 'required_if:modalidad,presencial', 'integer'],
        ]);

        $validador->validate();

        return $validador->validated();
    }

    //.................................. usuarioRolAuditoria ....................................................
    private function usuarioRolAuditoria(int $centroId): int
    {
        $usuario = $this->usuarioActual();
        $hoy = now()->toDateString();

        $usuarioRolId = DB::table('usuario_rol as ur')
            ->join('rol_permiso as rp', 'rp.rol_id', '=', 'ur.rol_id')
            ->join('permisos as p', 'p.id', '=', 'rp.permiso_id')
            ->where('ur.usuario_id', $usuario->id)
            ->where('p.codigo', 'sesiones.editar')
            ->where('ur.fecha_inicio', '<=', $hoy)
            ->where(function ($consulta) use ($hoy) {
                $consulta->whereNull('ur.fecha_fin')
                    ->orWhere('ur.fecha_fin', '>=', $hoy);
            })
            ->where(function ($consulta) use ($centroId) {
                $consulta->whereNull('ur.centro_id')
                    ->orWhere('ur.centro_id', $centroId);
            })
            ->value('ur.id');

        if (!$usuarioRolId) {
            throw new AuthorizationException(
                'No tienes un rol vigente con permiso para programar sesiones en este centro.'
            );
        }

        return (int) $usuarioRolId;
    }

    //.................................. validarGruposYModulo ....................................................
    private function validarGruposYModulo(
        array $grupoIds,
        int $cursoModuloId,
        string $fecha
    ): array {
        $grupoIds = array_values(array_unique(array_map('intval', $grupoIds)));

        if (empty($grupoIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'grupo_ids' => 'Debes seleccionar al menos un grupo.',
            ]);
        }

        $grupos = DB::table('grupos')
            ->join('centros', 'centros.id', '=', 'grupos.centro_id')
            ->whereIn('grupos.id', $grupoIds)
            ->select('grupos.*', 'centros.empresa_id')
            ->get();

        if ($grupos->count() !== count($grupoIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'grupo_ids' => 'Alguno de los grupos seleccionados no existe.',
            ]);
        }

        $cursoId = (int) $grupos->first()->curso_id;
        $empresaId = (int) $grupos->first()->empresa_id;

        foreach ($grupos as $grupo) {
            if ((int) $grupo->curso_id !== $cursoId) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'grupo_ids' => 'Todos los grupos de una sesión deben pertenecer al mismo curso.',
                ]);
            }

            if ((int) $grupo->empresa_id !== $empresaId) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'grupo_ids' => 'Todos los grupos deben pertenecer a la misma empresa.',
                ]);
            }

            if ($fecha < $grupo->fecha_inicio || $fecha > $grupo->fecha_fin) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'fecha' => 'La fecha de la sesión debe estar dentro del periodo de todos los grupos.',
                ]);
            }

            $this->autorizarCentro((int) $grupo->centro_id, 'sesiones.editar');
        }

        $cursoModulo = DB::table('curso_modulo')
            ->join('modulos', 'modulos.id', '=', 'curso_modulo.modulo_id')
            ->where('curso_modulo.id', $cursoModuloId)
            ->where('curso_modulo.curso_id', $cursoId)
            ->where('modulos.activo', true)
            ->select('curso_modulo.*')
            ->first();
        if (!$cursoModulo) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'curso_modulo_id' => 'El módulo seleccionado no pertenece al curso de los grupos.',
            ]);
        }

        return [
            'grupos' => $grupos,
            'curso_id' => $cursoId,
            'empresa_id' => $empresaId,
            'curso_modulo' => $cursoModulo,
        ];
    }

    //.................................. gruposDisponibles ....................................................
    public function gruposDisponibles()
    {
        $usuario = $this->usuarioActual();

        $administradorGrupos = $this->esAdministradorGeneral(
            $usuario,
            'grupos.editar'
        );

        $administradorSesiones = $this->esAdministradorGeneral(
            $usuario,
            'sesiones.editar'
        );

        return DB::table('grupos')
            ->join('temporadas', 'temporadas.id', '=', 'grupos.temporada_id')
            ->join('cursos', 'cursos.id', '=', 'grupos.curso_id')
            ->join('centros', 'centros.id', '=', 'grupos.centro_id')
            ->whereColumn('centros.empresa_id', 'temporadas.empresa_id')
            ->where('grupos.estado', 'en_curso')
            ->when(!$administradorGrupos, function ($consulta) use ($usuario) {
                $consulta->where('centros.empresa_id', $usuario->empresa_id)
                    ->whereExists(function ($subconsulta) use ($usuario) {
                        $subconsulta->selectRaw('1')
                            ->from('v_usuarios_permisos as vp')
                            ->where('vp.usuario_id', $usuario->id)
                            ->where('vp.permiso', 'grupos.editar')
                            ->where(function ($ambito) {
                                $ambito->whereNull('vp.centro_id')
                                    ->orWhereColumn('vp.centro_id', 'grupos.centro_id');
                            });
                    });
            })
            ->when(!$administradorSesiones, function ($consulta) use ($usuario) {
                $consulta->where('centros.empresa_id', $usuario->empresa_id)
                    ->whereExists(function ($subconsulta) use ($usuario) {
                        $subconsulta->selectRaw('1')
                            ->from('v_usuarios_permisos as vp')
                            ->where('vp.usuario_id', $usuario->id)
                            ->where('vp.permiso', 'sesiones.editar')
                            ->where(function ($ambito) {
                                $ambito->whereNull('vp.centro_id')
                                    ->orWhereColumn('vp.centro_id', 'grupos.centro_id');
                            });
                    });
            })
            ->select(
                'grupos.id',
                'grupos.nombre',
                'grupos.curso_id',
                'grupos.centro_id',
                'grupos.fecha_inicio',
                'grupos.fecha_fin',
                'cursos.nombre as curso_nombre',
                'centros.nombre as centro_nombre'
            )
            ->orderBy('centros.nombre')
            ->orderBy('grupos.nombre')
            ->get();
    }

    //.................................. modulosDisponibles ....................................................
    public function modulosDisponibles(array $grupoIds)
    {
        $grupoIds = array_values(array_unique(array_map('intval', $grupoIds)));

        if (empty($grupoIds)) {
            return collect();
        }

        $grupos = $this->gruposDisponibles()
            ->whereIn('id', $grupoIds);

        if ($grupos->count() !== count($grupoIds)) {
            return collect();
        }

        $cursos = $grupos->pluck('curso_id')->unique();

        if ($cursos->count() !== 1) {
            return collect();
        }

        return CursoModulo::with('modulo')
            ->where('curso_id', $cursos->first())
            ->whereHas('modulo', function ($consulta) {
                $consulta->where('activo', true);
            })
            ->orderBy('orden')
            ->get();
    }


    //.................................. docentesDisponibles ....................................................
    public function docentesDisponibles(
        array $grupoIds,
        int $moduloId,
        string $fecha,
        string $horaInicio,
        string $horaFin
    ) {
        $grupoIds = array_values(array_unique(array_map('intval', $grupoIds)));

        if (empty($grupoIds)) {
            return collect();
        }

        $grupos = $this->gruposDisponibles()
            ->whereIn('id', $grupoIds);

        if ($grupos->count() !== count($grupoIds)) {
            return collect();
        }

        $centroIds = $grupos->pluck('centro_id')->unique();

        $empresaIds = DB::table('centros')
            ->whereIn('id', $centroIds)
            ->pluck('empresa_id')
            ->unique();

        if ($empresaIds->count() !== 1) {
            return collect();
        }

        $cursoModulo = $this->modulosDisponibles($grupoIds)
            ->firstWhere('id', $moduloId);

        if (!$cursoModulo) {
            return collect();
        }

        $moduloId = (int) $cursoModulo->modulo_id;

        $diaSemana = \Carbon\Carbon::parse($fecha)->dayOfWeekIso;

        $profesoresModulo = DB::table('profesor_modulo')
            ->where('modulo_id', $moduloId)
            ->pluck('profesor_id');

        if ($profesoresModulo->isEmpty()) {
            return collect();
        }

        return ProfesorEmpresa::with(['profesor.persona'])
            ->whereIn('empresa_id', $empresaIds)
            ->whereIn('profesor_id', $profesoresModulo)
            ->where('fecha_inicio', '<=', $fecha)
            ->where(function ($consulta) use ($fecha) {
                $consulta->whereNull('fecha_fin')
                    ->orWhere('fecha_fin', '>=', $fecha);
            })
            ->whereHas('profesor', function ($consulta) use (
                $diaSemana,
                $fecha,
                $horaInicio,
                $horaFin
            ) {
                $consulta->where('activo', true)
                    ->whereHas('disponibilidades', function ($disponibilidad) use (
                        $diaSemana,
                        $fecha,
                        $horaInicio,
                        $horaFin
                    ) {
                        $disponibilidad
                            ->where('dia_semana', $diaSemana)
                            ->where('hora_inicio', '<=', $horaInicio)
                            ->where('hora_fin', '>=', $horaFin)
                            ->where(function ($consulta) use ($fecha) {
                                $consulta->whereNull('fecha_inicio')
                                    ->orWhere('fecha_inicio', '<=', $fecha);
                            })
                            ->where(function ($consulta) use ($fecha) {
                                $consulta->whereNull('fecha_fin')
                                    ->orWhere('fecha_fin', '>=', $fecha);
                            });
                    })
                    ->whereDoesntHave('ausencias', function ($ausencia) use ($fecha) {
                        $ausencia
                            ->where('fecha_inicio', '<=', $fecha)
                            ->where('fecha_fin', '>=', $fecha);
                    });
            })
            ->get();
    }

    //.................................. espaciosDisponibles ....................................................
    public function espaciosDisponibles(array $grupoIds)
    {
        $grupoIds = array_values(array_unique(array_map('intval', $grupoIds)));

        if (empty($grupoIds)) {
            return collect();
        }

        $grupos = $this->gruposDisponibles()
            ->whereIn('id', $grupoIds);

        if ($grupos->count() !== count($grupoIds)) {
            return collect();
        }

        $centroIds = $grupos->pluck('centro_id')->unique();

        // Una sesión presencial debe pertenecer a un único centro.
        if ($centroIds->count() !== 1) {
            return collect();
        }

        return Espacios::query()
            ->where('centro_id', $centroIds->first())
            ->where('activo', true)
            ->where('reservable', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'centro_id']);
    }

    //.................................. idsEditables ....................................................
    public function idsEditables(): array
    {
        return $this->consultaSesiones('sesiones.editar')
            ->pluck('id')
            ->all();
    }

    //.................................. crear ....................................................
    public function crear(array $datos): Sesiones
    {
        $datos = $this->validarDatosSesion($datos);

        return DB::transaction(function () use ($datos) {

            $resultado = $this->validarGruposYModulo(
                $datos['grupo_ids'],
                (int) $datos['curso_modulo_id'],
                $datos['fecha']
            );

            if ($datos['modalidad'] === 'presencial') {
                $centroEspacioId = DB::table('espacios')
                    ->where('id', $datos['espacio_id'])
                    ->value('centro_id');

                $centrosGrupos = $resultado['grupos']
                    ->pluck('centro_id')
                    ->unique();

                if (
                    $centroEspacioId === null
                    || $centrosGrupos->count() !== 1
                    || (int) $centrosGrupos->first() !== (int) $centroEspacioId
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'espacio_id' => 'En una sesión presencial, todos los grupos deben pertenecer al mismo centro que el aula seleccionada.',
                    ]);
                }
            }

            $grupoPrincipal = $resultado['grupos']->first();

            $usuarioRolId = $this->usuarioRolAuditoria(
                (int) $grupoPrincipal->centro_id
            );

            $this->validarDocentes(
                $datos['profesor_empresa_ids'],
                (int) $resultado['empresa_id'],
                (int) $resultado['curso_modulo']->modulo_id,
                $datos['fecha'],
                $datos['hora_inicio'],
                $datos['hora_fin']
            );

            $sesion = Sesiones::create([
                'fecha' => $datos['fecha'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'modalidad' => $datos['modalidad'],
                'enlace' => $datos['modalidad'] === 'online'
                    ? $datos['enlace']
                    : null,
                'estado' => $datos['estado'],
                'observaciones' => $datos['observaciones'] ?? null,
                'persona_id_created' => $usuarioRolId,
                'persona_id_updated' => $usuarioRolId,
            ]);

            foreach ($resultado['grupos'] as $grupo) {
                $sesion->grupos()->create([
                    'grupo_id' => $grupo->id,
                    'curso_modulo_id' => $datos['curso_modulo_id'],
                    'persona_id_created' => $usuarioRolId,
                    'persona_id_updated' => $usuarioRolId,
                ]);
            }

            foreach ($datos['profesor_empresa_ids'] as $profesorEmpresaId) {
                $sesion->docentes()->create([
                    'profesor_empresa_id' => $profesorEmpresaId,
                    'persona_id_created' => $usuarioRolId,
                    'persona_id_updated' => $usuarioRolId,
                ]);
            }

            if (
                $datos['modalidad'] === 'presencial'
                && $datos['estado'] !== 'cancelada'
            ) {
                app(ReservasEspaciosService::class)->crearParaSesion(
                    (int) $datos['espacio_id'],
                    (int) $sesion->id,
                    $datos,
                    $usuarioRolId
                );
            }

            return $sesion->load([
                'grupos.grupo.curso',
                'grupos.cursoModulo.modulo',
                'docentes.profesorEmpresa.profesor.persona',
                'reservaEspacio.espacio',
            ]);
        });
    }


    //.................................. actualizar ....................................................
    public function actualizar(int $sesionId, array $datos): Sesiones
    {
        $datos = $this->validarDatosSesion($datos);

        return DB::transaction(function () use ($sesionId, $datos) {

            $sesion = $this->consultaSesiones('sesiones.editar')
                ->whereKey($sesionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sesion->estado !== 'programada') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'sesion' => 'Solo se pueden modificar sesiones programadas.',
                ]);
            }

            // Comprobar los centros de los grupos que ya tenía la sesión.
            $centrosActuales = DB::table('sesion_grupo')
                ->join('grupos', 'grupos.id', '=', 'sesion_grupo.grupo_id')
                ->where('sesion_grupo.sesion_id', $sesion->id)
                ->distinct()
                ->pluck('grupos.centro_id');

            foreach ($centrosActuales as $centroId) {
                $this->autorizarCentro((int) $centroId, 'sesiones.editar');
            }

            $resultado = $this->validarGruposYModulo(
                $datos['grupo_ids'],
                (int) $datos['curso_modulo_id'],
                $datos['fecha']
            );

            // Si ya hay asistencias, no cambiar los grupos ni el módulo.
            if ($sesion->asistencias()->exists()) {
                $gruposActuales = $sesion->grupos
                    ->pluck('grupo_id')
                    ->map(fn($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all();

                $gruposNuevos = collect($datos['grupo_ids'])
                    ->map(fn($id) => (int) $id)
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $modulosActuales = $sesion->grupos
                    ->pluck('curso_modulo_id')
                    ->unique()
                    ->map(fn($id) => (int) $id);

                if (
                    $gruposActuales !== $gruposNuevos
                    || $modulosActuales->count() !== 1
                    || (int) $modulosActuales->first() !== (int) $datos['curso_modulo_id']
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'grupo_ids' => 'No se pueden cambiar los grupos ni el módulo de una sesión que ya tiene asistencias registradas.',
                    ]);
                }
            }

            // En modalidad presencial, todos los grupos deben compartir
            // el centro del espacio reservado.
            if ($datos['modalidad'] === 'presencial') {
                $centroEspacioId = DB::table('espacios')
                    ->where('id', $datos['espacio_id'])
                    ->value('centro_id');

                $centrosGrupos = $resultado['grupos']
                    ->pluck('centro_id')
                    ->unique();

                if (
                    $centroEspacioId === null
                    || $centrosGrupos->count() !== 1
                    || (int) $centrosGrupos->first() !== (int) $centroEspacioId
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'espacio_id' => 'En una sesión presencial, todos los grupos deben pertenecer al mismo centro que el aula seleccionada.',
                    ]);
                }
            }

            $grupoPrincipal = $resultado['grupos']->first();

            $usuarioRolId = $this->usuarioRolAuditoria(
                (int) $grupoPrincipal->centro_id
            );

            $this->validarDocentes(
                $datos['profesor_empresa_ids'],
                (int) $resultado['empresa_id'],
                (int) $resultado['curso_modulo']->modulo_id,
                $datos['fecha'],
                $datos['hora_inicio'],
                $datos['hora_fin'],
                (int) $sesion->id
            );

            $reserva = $sesion->reservaEspacio;

            // Si pasa de presencial a online, cancelar la reserva anterior.
            if (
                $sesion->modalidad === 'presencial'
                && $datos['modalidad'] === 'online'
                && $reserva
                && in_array($reserva->estado, ['pendiente', 'confirmada'], true)
            ) {
                app(ReservasEspaciosService::class)->cancelarParaSesion(
                    (int) $reserva->id,
                    (int) $sesion->id,
                    $usuarioRolId,
                    'Cambio de modalidad de la sesión a online'
                );
            }

            // Actualizar los datos de la sesión antes de sincronizar
            // la reserva, para que sus validaciones usen los nuevos datos.
            $sesion->update([
                'fecha' => $datos['fecha'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'modalidad' => $datos['modalidad'],
                'enlace' => $datos['modalidad'] === 'online'
                    ? $datos['enlace']
                    : null,
                'observaciones' => $datos['observaciones'] ?? null,
                'persona_id_updated' => $usuarioRolId,
            ]);

            // Sincronizar la reserva de espacio.
            if ($datos['modalidad'] === 'presencial') {
                if ($reserva) {
                    app(ReservasEspaciosService::class)->actualizarParaSesion(
                        (int) $reserva->id,
                        (int) $sesion->id,
                        (int) $datos['espacio_id'],
                        $datos,
                        $usuarioRolId
                    );
                } else {
                    app(ReservasEspaciosService::class)->crearParaSesion(
                        (int) $datos['espacio_id'],
                        (int) $sesion->id,
                        $datos,
                        $usuarioRolId
                    );
                }
            }

            // Sincronizar grupos conservando los registros que continúan.
            $gruposExistentes = $sesion->grupos()->get()->keyBy('grupo_id');
            $gruposNuevos = collect($datos['grupo_ids'])
                ->map(fn($id) => (int) $id)
                ->unique();

            foreach ($gruposExistentes as $grupoId => $relacion) {
                if (!$gruposNuevos->contains((int) $grupoId)) {
                    $relacion->delete();
                }
            }

            foreach ($gruposNuevos as $grupoId) {
                $relacion = $gruposExistentes->get($grupoId);

                if ($relacion) {
                    if ((int) $relacion->curso_modulo_id !== (int) $datos['curso_modulo_id']) {
                        $relacion->update([
                            'curso_modulo_id' => $datos['curso_modulo_id'],
                            'persona_id_updated' => $usuarioRolId,
                        ]);
                    }
                } else {
                    $sesion->grupos()->create([
                        'grupo_id' => $grupoId,
                        'curso_modulo_id' => $datos['curso_modulo_id'],
                        'persona_id_created' => $usuarioRolId,
                        'persona_id_updated' => $usuarioRolId,
                    ]);
                }
            }

            // Sincronizar docentes conservando los registros que continúan.
            $docentesExistentes = $sesion->docentes()->get()->keyBy('profesor_empresa_id');
            $docentesNuevos = collect($datos['profesor_empresa_ids'])
                ->map(fn($id) => (int) $id)
                ->unique();

            foreach ($docentesExistentes as $profesorEmpresaId => $relacion) {
                if (!$docentesNuevos->contains((int) $profesorEmpresaId)) {
                    $relacion->delete();
                }
            }

            foreach ($docentesNuevos as $profesorEmpresaId) {
                $relacion = $docentesExistentes->get($profesorEmpresaId);

                if ($relacion) {
                    $relacion->update([
                        'persona_id_updated' => $usuarioRolId,
                    ]);
                } else {
                    $sesion->docentes()->create([
                        'profesor_empresa_id' => $profesorEmpresaId,
                        'persona_id_created' => $usuarioRolId,
                        'persona_id_updated' => $usuarioRolId,
                    ]);
                }
            }

            return $sesion->fresh([
                'grupos.grupo.curso',
                'grupos.cursoModulo.modulo',
                'docentes.profesorEmpresa.profesor.persona',
                'reservaEspacio.espacio',
                'asistencias',
            ]);
        });
    }
}
