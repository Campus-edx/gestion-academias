<?php

// Dirección del archivo: carpeta app/Http/Controllers/Buscador (NUEVA).
namespace App\Http\Controllers\Buscador;

use App\Http\Controllers\Controlador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// BUSCADOR GLOBAL (mejora 2 · Jira SCRUM-386 Consultar alumnos por empresa).
// La caja de la barra superior manda aquí lo escrito (?q=...). Se busca a la vez en:
//   · Alumnos y tutores: por nombre, apellidos, "nombre apellidos", DNI, teléfono o correo.
//   · Cursos y grupos: por nombre (solo los de mi empresa; el administrador general, todos).
// Si solo hay UN resultado, se entra directamente en su ficha.
class BuscadorController extends Controlador
{
    // Cuántos resultados como mucho por bloque (para no sacar listas enormes).
    private const MAXIMO = 20;

    // Estados de grupo en los que todavía se puede matricular (los mismos que en Ocupación).
    private const ESTADOS_VIVOS = ['planificado', 'abierto', 'en_curso'];

    // Ruta GET /buscar
    public function index(Request $request): View|RedirectResponse
    {
        $texto = trim((string) $request->query('q', ''));

        // Filtro por empresa (SCRUM-386):
        //   · Administrador general: desplegable con todas las empresas ("" = todas).
        //   · Resto: casilla "solo alumnos matriculados en mi empresa".
        $veTodas = $this->veTodasLasEmpresas();
        $empresaFiltro = null;
        if ($veTodas && ctype_digit((string) $request->query('empresa', ''))) {
            $empresaFiltro = (int) $request->query('empresa');
        } elseif (! $veTodas && $request->boolean('solo_mi_empresa')) {
            $empresaFiltro = (int) ($request->user()->empresa_id ?? 0);
        }

        $resultados = ['alumnos' => collect(), 'tutores' => collect(), 'cursos' => collect(), 'grupos' => collect()];

        // Con menos de 2 letras no se busca (saldría media base de datos).
        if (mb_strlen($texto) >= 2) {
            $resultados = [
                'alumnos' => $this->alumnos($texto, $empresaFiltro),
                'tutores' => $this->tutores($texto, $empresaFiltro),
                'cursos' => $this->cursos($texto),
                'grupos' => $this->grupos($texto),
            ];

            // UN solo resultado en total → directo a su ficha (sin filtros activos, para no despistar).
            $total = collect($resultados)->sum(fn ($bloque) => $bloque->count());
            if ($total === 1 && $empresaFiltro === null) {
                return redirect($this->enlaceUnico($resultados));
            }
        }

        return view('buscador.index', $resultados + [
            'texto' => $texto,
            'veTodas' => $veTodas,
            'empresaFiltro' => $empresaFiltro,
            'empresas' => $veTodas
                ? DB::table('empresas')->where('activo', true)->orderBy('razon_social')->get(['id', 'razon_social', 'nombre_comercial'])
                : collect(),
            'maximo' => self::MAXIMO,
        ]);
    }

    // ── ALUMNOS ─────────────────────────────────────────────────────────────
    // Los alumnos son FICHA ÚNICA compartida entre empresas (SCRUM-224): se encuentran todos.
    // De cada uno se enseñan sus matrículas activas, pero solo en grupos de MI empresa.
    private function alumnos(string $texto, ?int $empresaFiltro)
    {
        $alumnos = DB::table('alumnos as a')
            ->join('personas as p', 'p.id', '=', 'a.persona_id')
            ->where(fn ($donde) => $this->buscarPersona($donde, $texto))
            // Filtro por empresa: que tenga alguna matrícula (no anulada) en un grupo de esa empresa.
            ->when($empresaFiltro !== null, fn ($q) => $q->whereExists(fn ($sub) => $sub->selectRaw('1')
                ->from('inscripciones as i')
                ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
                ->join('centros as ce', 'ce.id', '=', 'g.centro_id')
                ->whereColumn('i.alumno_id', 'a.id')
                ->where('i.estado', '<>', 'anulada')
                ->where('ce.empresa_id', $empresaFiltro)))
            ->orderBy('p.apellidos')->orderBy('p.nombre')
            ->limit(self::MAXIMO)
            ->get(['a.id', 'a.activo', 'p.nombre', 'p.apellidos', 'p.numero_documento', 'p.telefono',
                'p.correo_electronico', 'p.fecha_nacimiento']);

        if ($alumnos->isEmpty()) {
            return $alumnos;
        }

        // Sus matrículas activas en grupos de mi empresa, en UNA consulta para todos.
        $matriculas = $this->soloMiEmpresa(
            DB::table('inscripciones as i')
                ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
                ->join('cursos as c', 'c.id', '=', 'g.curso_id')
                ->join('centros as ce', 'ce.id', '=', 'g.centro_id')
                ->whereIn('i.alumno_id', $alumnos->pluck('id'))
                ->where('i.estado', 'activa'),
            'ce.empresa_id'
        )
            ->orderBy('c.nombre')
            ->get(['i.alumno_id', 'g.id as grupo_id', 'g.nombre as grupo', 'c.nombre as curso'])
            ->groupBy('alumno_id');

        // Se añade a cada alumno su edad y sus grupos.
        return $alumnos->map(function ($alumno) use ($matriculas) {
            $alumno->edad = $alumno->fecha_nacimiento ? Carbon::parse($alumno->fecha_nacimiento)->age : null;
            $alumno->grupos = $matriculas->get($alumno->id, collect());

            return $alumno;
        });
    }

    // ── TUTORES ─────────────────────────────────────────────────────────────
    // También ficha única. De cada uno se enseñan sus alumnos.
    private function tutores(string $texto, ?int $empresaFiltro)
    {
        $tutores = DB::table('tutores as t')
            ->join('personas as p', 'p.id', '=', 't.persona_id')
            ->where(fn ($donde) => $this->buscarPersona($donde, $texto))
            // Filtro por empresa: que alguno de sus alumnos esté matriculado en esa empresa.
            ->when($empresaFiltro !== null, fn ($q) => $q->whereExists(fn ($sub) => $sub->selectRaw('1')
                ->from('tutor_alumno as ta')
                ->join('inscripciones as i', 'i.alumno_id', '=', 'ta.alumno_id')
                ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
                ->join('centros as ce', 'ce.id', '=', 'g.centro_id')
                ->whereColumn('ta.tutor_id', 't.id')
                ->where('i.estado', '<>', 'anulada')
                ->where('ce.empresa_id', $empresaFiltro)))
            ->orderBy('p.apellidos')->orderBy('p.nombre')
            ->limit(self::MAXIMO)
            ->get(['t.id', 'p.nombre', 'p.apellidos', 'p.numero_documento', 'p.telefono', 'p.correo_electronico']);

        if ($tutores->isEmpty()) {
            return $tutores;
        }

        $susAlumnos = DB::table('tutor_alumno as ta')
            ->join('alumnos as a', 'a.id', '=', 'ta.alumno_id')
            ->join('personas as p', 'p.id', '=', 'a.persona_id')
            ->whereIn('ta.tutor_id', $tutores->pluck('id'))
            ->orderBy('p.nombre')
            ->get(['ta.tutor_id', 'a.id as alumno_id', 'p.nombre', 'p.apellidos'])
            ->groupBy('tutor_id');

        return $tutores->map(function ($tutor) use ($susAlumnos) {
            $tutor->alumnos = $susAlumnos->get($tutor->id, collect());

            return $tutor;
        });
    }

    // ── CURSOS (de mi empresa) ─────────────────────────────────────────────
    private function cursos(string $texto)
    {
        return $this->soloMiEmpresa(DB::table('cursos as c'), 'c.empresa_id')
            ->where('c.nombre', 'like', "%{$texto}%")
            // Grupos que todavía admiten alumnos y sus plazas libres (vista v_grupos_plazas).
            ->leftJoin('v_grupos_plazas as vp', function ($union) {
                $union->on('vp.curso_id', '=', 'c.id')->whereIn('vp.estado', self::ESTADOS_VIVOS);
            })
            ->groupBy('c.id', 'c.nombre', 'c.activo')
            ->orderBy('c.nombre')
            ->limit(self::MAXIMO)
            ->get([
                'c.id', 'c.nombre', 'c.activo',
                DB::raw('COUNT(vp.id) as grupos_vivos'),
                DB::raw('COALESCE(SUM(GREATEST(vp.plazas_libres, 0)), 0) as plazas_libres'),
            ]);
    }

    // ── GRUPOS (de centros de mi empresa) ──────────────────────────────────
    private function grupos(string $texto)
    {
        return $this->soloMiEmpresa(
            DB::table('grupos as g')
                ->join('cursos as c', 'c.id', '=', 'g.curso_id')
                ->join('centros as ce', 'ce.id', '=', 'g.centro_id')
                ->join('v_grupos_plazas as vp', 'vp.id', '=', 'g.id'),
            'ce.empresa_id'
        )
            ->where(fn ($donde) => $donde->where('g.nombre', 'like', "%{$texto}%")
                ->orWhereRaw("CONCAT(c.nombre, ' ', g.nombre) LIKE ?", ["%{$texto}%"]))
            ->orderBy('c.nombre')->orderBy('g.nombre')
            ->limit(self::MAXIMO)
            ->get(['g.id', 'g.nombre', 'g.estado', 'c.nombre as curso', 'ce.nombre as centro',
                'vp.matriculados', 'vp.capacidad_maxima', 'vp.plazas_libres']);
    }

    // Condición común para buscar una persona: nombre, apellidos, "nombre apellidos", DNI,
    // teléfono o correo. El DNI y el teléfono se comparan sin espacios ni guiones.
    private function buscarPersona($donde, string $texto): void
    {
        $limpio = strtoupper(str_replace([' ', '-', '.'], '', $texto));

        $donde->where('p.nombre', 'like', "%{$texto}%")
            ->orWhere('p.apellidos', 'like', "%{$texto}%")
            ->orWhereRaw("CONCAT(p.nombre, ' ', p.apellidos) LIKE ?", ["%{$texto}%"])
            ->orWhere('p.correo_electronico', 'like', "%{$texto}%");

        // Si lo escrito eran solo espacios o guiones, no se compara con DNI ni teléfono (saldrían todos).
        if ($limpio !== '') {
            $donde->orWhereRaw("REPLACE(REPLACE(UPPER(p.numero_documento), ' ', ''), '-', '') LIKE ?", ["%{$limpio}%"])
                ->orWhereRaw("REPLACE(REPLACE(p.telefono, ' ', ''), '-', '') LIKE ?", ["%{$limpio}%"]);
        }
    }

    // La ficha del único resultado encontrado.
    private function enlaceUnico(array $resultados): string
    {
        return match (true) {
            $resultados['alumnos']->isNotEmpty() => route('alumnos.edit', $resultados['alumnos']->first()->id),
            $resultados['tutores']->isNotEmpty() => route('tutores.edit', $resultados['tutores']->first()->id),
            $resultados['cursos']->isNotEmpty() => route('ocupacion.curso', $resultados['cursos']->first()->id),
            default => route('ocupacion.grupo', $resultados['grupos']->first()->id),
        };
    }
}
