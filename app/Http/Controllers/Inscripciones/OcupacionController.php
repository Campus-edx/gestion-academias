<?php

// Dirección del archivo: carpeta app/Http/Controllers/Inscripciones.
namespace App\Http\Controllers\Inscripciones;

// La clase base de todos los controladores está en la carpeta de arriba: hay que traerla con "use".
use App\Http\Controllers\Controlador;
use App\Models\Cursos;
// Piezas de Laravel.
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// Controlador de OCUPACIÓN (solo consulta): cómo de llenos están los cursos y sus grupos.
// Tres pantallas, de más general a más concreta:
//   1. /ocupacion                 → los cursos, con sus grupos, plazas, inscritos y plazas libres.
//   2. /ocupacion/cursos/{curso}  → los grupos de ese curso, con su horario y su ocupación.
//   3. /ocupacion/grupos/{grupo}  → los alumnos de ese grupo, y un buscador para matricular a otro.
// Las plazas las calcula la base de datos en la vista v_grupos_plazas (cuenta solo las inscripciones
// activas). Los grupos son de la Persona 3: aquí solo se leen, sin su modelo.
// Cada empresa ve lo suyo; el administrador general, lo de todas (ayudas de Controlador.php).
class OcupacionController extends Controlador
{
    // Estados de un grupo que todavía cuentan (los finalizados y cancelados ya no ocupan plazas).
    private const ESTADOS_VIVOS = ['planificado', 'abierto', 'en_curso'];

    // 1. LISTADO DE CURSOS (ruta GET /ocupacion), con buscador por nombre.
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar', ''));

        // Un curso con sus grupos vivos: leftJoin para que salgan también los que no tienen grupos.
        // Las sumas salen de v_grupos_plazas (una fila por grupo).
        // OJO: MariaDB exige poner en groupBy todas las columnas que no son sumas ni cuentas.
        $consulta = DB::table('cursos as c')
            ->join('empresas as e', 'e.id', '=', 'c.empresa_id')
            ->leftJoin('grupos as g', function ($union) {
                $union->on('g.curso_id', '=', 'c.id')->whereIn('g.estado', self::ESTADOS_VIVOS);
            })
            ->leftJoin('v_grupos_plazas as vp', 'vp.id', '=', 'g.id')
            ->where('c.activo', true)
            ->when($buscar !== '', fn ($q) => $q->where('c.nombre', 'like', "%{$buscar}%"))
            ->groupBy('c.id', 'c.nombre', 'c.empresa_id', 'e.nombre_comercial', 'e.razon_social')
            ->orderBy('c.nombre')
            ->select([
                'c.id', 'c.nombre', 'e.nombre_comercial', 'e.razon_social',
                DB::raw('COUNT(g.id) AS grupos'),
                DB::raw('COALESCE(SUM(vp.capacidad_maxima), 0) AS plazas'),
                DB::raw('COALESCE(SUM(vp.matriculados), 0) AS inscritos'),
                DB::raw('COALESCE(SUM(vp.plazas_libres), 0) AS libres'),
                // Grupos que todavía no llegan al mínimo de alumnos para abrir.
                DB::raw('COALESCE(SUM(vp.alcanza_minimo = 0), 0) AS sin_minimo'),
            ]);

        return view('ocupacion.index', [
            'cursos' => $this->soloMiEmpresa($consulta, 'c.empresa_id')->get(),
            'buscar' => $buscar,
            // Si ve todas las empresas, el listado enseña de qué empresa es cada curso.
            'verEmpresa' => $this->veTodasLasEmpresas(),
        ]);
    }

    // 2. LOS GRUPOS DE UN CURSO (ruta GET /ocupacion/cursos/{curso}).
    public function curso(Cursos $curso): View
    {
        // Seguridad: solo cursos de mi empresa (el administrador general, todos).
        $this->abortarSiNoEsMiEmpresa($curso->empresa_id);

        $grupos = DB::table('grupos as g')
            ->join('centros as ce', 'ce.id', '=', 'g.centro_id')
            ->join('v_grupos_plazas as vp', 'vp.id', '=', 'g.id')
            ->where('g.curso_id', $curso->id)
            // Primero los que están en marcha; los finalizados y cancelados, al final.
            ->orderByRaw("FIELD(g.estado, 'en_curso', 'abierto', 'planificado', 'finalizado', 'cancelado')")
            ->orderBy('g.fecha_inicio')
            ->get([
                'g.id', 'g.nombre', 'g.estado', 'g.fecha_inicio', 'g.fecha_fin', 'ce.nombre as centro',
                'vp.capacidad_maxima', 'vp.matriculados', 'vp.plazas_libres', 'vp.min_alumnos', 'vp.alcanza_minimo',
            ]);

        return view('ocupacion.curso', [
            'curso' => $curso,
            'grupos' => $grupos,
            'horarios' => $this->horarios($grupos->pluck('id')->all()),
        ]);
    }

    // 3. LOS ALUMNOS DE UN GRUPO (ruta GET /ocupacion/grupos/{grupo}).
    // ?estado=activas (por defecto) o todas (también las bajas; las anuladas nunca).
    // ?alumno=texto → busca alumnos para matricularlos en este grupo.
    public function grupo(Request $request, int $grupo): View
    {
        $datosGrupo = DB::table('grupos as g')
            ->join('cursos as c', 'c.id', '=', 'g.curso_id')
            ->join('centros as ce', 'ce.id', '=', 'g.centro_id')
            ->join('v_grupos_plazas as vp', 'vp.id', '=', 'g.id')
            ->where('g.id', $grupo)
            ->first([
                'g.id', 'g.nombre', 'g.estado', 'g.fecha_inicio', 'g.fecha_fin', 'g.curso_id',
                'c.nombre as curso', 'ce.nombre as centro', 'ce.empresa_id',
                'vp.capacidad_maxima', 'vp.matriculados', 'vp.plazas_libres', 'vp.min_alumnos', 'vp.alcanza_minimo',
            ]);

        abort_if(! $datosGrupo, 404);
        // Seguridad: el grupo tiene que ser de un centro de mi empresa (el administrador general, todos).
        $this->abortarSiNoEsMiEmpresa($datosGrupo->empresa_id);

        $estado = $request->query('estado', 'activas');

        $alumnos = DB::table('inscripciones as i')
            ->join('alumnos as a', 'a.id', '=', 'i.alumno_id')
            ->join('personas as p', 'p.id', '=', 'a.persona_id')
            ->join('personas as pag', 'pag.id', '=', 'i.pagador_persona_id')
            ->where('i.grupo_id', $datosGrupo->id)
            ->when($estado === 'activas', fn ($q) => $q->where('i.estado', 'activa'))
            ->when($estado !== 'activas', fn ($q) => $q->where('i.estado', '<>', 'anulada'))
            ->orderBy('p.apellidos')->orderBy('p.nombre')
            ->get([
                'i.id', 'i.alumno_id', 'i.estado', 'i.fecha_alta', 'i.fecha_baja',
                'p.nombre', 'p.apellidos', 'p.numero_documento', 'p.telefono', 'p.correo_electronico',
                'pag.nombre as pagador_nombre', 'pag.apellidos as pagador_apellidos',
            ]);

        // Buscador "Matricular a un alumno en este grupo": solo si el grupo admite alumnos y tiene plazas.
        $admite = in_array($datosGrupo->estado, self::ESTADOS_VIVOS, true) && $datosGrupo->plazas_libres > 0;
        $buscarAlumno = trim((string) $request->query('alumno', ''));
        $candidatos = collect();

        if ($admite && mb_strlen($buscarAlumno) >= 2) {
            // El DNI se compara sin espacios ni guiones y en mayúsculas.
            $dni = strtoupper(str_replace([' ', '-'], '', $buscarAlumno));

            $candidatos = DB::table('alumnos as a')
                ->join('personas as p', 'p.id', '=', 'a.persona_id')
                ->where('a.activo', true)
                ->where(function ($donde) use ($buscarAlumno, $dni) {
                    $donde->where('p.nombre', 'like', "%{$buscarAlumno}%")
                        ->orWhere('p.apellidos', 'like', "%{$buscarAlumno}%")
                        ->orWhereRaw("CONCAT(p.nombre, ' ', p.apellidos) LIKE ?", ["%{$buscarAlumno}%"])
                        ->orWhere('p.numero_documento', 'like', "%{$dni}%")
                        ->orWhere('p.telefono', 'like', "%{$buscarAlumno}%");
                })
                // Que no estén ya matriculados (activos) en este grupo.
                ->whereNotExists(function ($sub) use ($datosGrupo) {
                    $sub->selectRaw('1')->from('inscripciones as i2')
                        ->whereColumn('i2.alumno_id', 'a.id')
                        ->where('i2.grupo_id', $datosGrupo->id)
                        ->where('i2.estado', 'activa');
                })
                ->orderBy('p.apellidos')->orderBy('p.nombre')
                ->limit(10)
                ->get(['a.id', 'p.nombre', 'p.apellidos', 'p.numero_documento', 'p.telefono']);
        }

        return view('ocupacion.grupo', [
            'grupo' => $datosGrupo,
            'alumnos' => $alumnos,
            'estado' => $estado,
            'horario' => $this->horarios([$datosGrupo->id])->get($datosGrupo->id, collect()),
            'admite' => $admite,
            'buscarAlumno' => $buscarAlumno,
            'candidatos' => $candidatos,
        ]);
    }

    // Horario de cada grupo, agrupado por grupo: [grupo_id => [filas de v_horarios_grupos]].
    // Cada fila: dia ("Lunes"), hora_inicio y hora_fin.
    private function horarios(array $gruposIds)
    {
        return DB::table('v_horarios_grupos')
            ->whereIn('grupo_id', $gruposIds)
            ->orderBy('dia_semana')->orderBy('hora_inicio')
            ->get(['grupo_id', 'dia', 'hora_inicio', 'hora_fin'])
            ->groupBy('grupo_id');
    }
}
