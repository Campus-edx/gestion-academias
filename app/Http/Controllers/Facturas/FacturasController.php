<?php

namespace App\Http\Controllers\Facturas;

// Modelos que usa esta pantalla.
use App\Models\Facturas\Facturas;
use App\Models\Facturas\LineasFactura;
use App\Models\Facturas\SeriesFactura;
use App\Http\Controllers\Controlador;
// Piezas de Laravel.
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Controlador de FACTURAS (Jira: SCRUM-359 Generar facturas: 362 generación, 363 importes,
// 364 impuestos y 365 estados).
// Genera la factura de un mes para un pagador: una línea por cada matrícula activa que paga,
// con su tarifa y su descuento. Las facturas son de la empresa del usuario.
// No se modifican ni se borran: se ANULAN con una rectificativa.
// Permisos: ver con 'facturas.ver'; generar y anular con 'facturas.emitir'.
class FacturasController extends Controlador
{
    // LISTADO Y CONSULTAS (ruta GET /facturas).
    // Filtros (SCRUM-376): estado de cobro (377 pendientes, 378 pagadas, 379 pagadas en parte),
    // solo vencidas, pagador y empresa (380). Arriba, los totales de lo filtrado.
    public function index(Request $request): View
    {
        $this->authorize('facturas.ver');

        $estado = $request->query('estado', '');
        $pagadorId = $request->query('pagador_persona_id');
        $soloVencidas = $request->boolean('vencidas');

        // NUEVO (consultas): la empresa. Quien solo ve su empresa no puede elegir otra: si escribe
        // otra en la dirección, se ignora y se usa la suya.
        // Sin empresa (administrador general): por defecto, la primera de la lista.
        $empresasVisibles = $this->empresasVisibles($request);
        $porDefecto = $request->user()->empresa_id ?? $empresasVisibles->first()?->id;
        $empresaId = (int) $request->query('empresa_id', $porDefecto);
        if (! $empresasVisibles->contains('id', $empresaId)) {
            $empresaId = (int) $porDefecto;
        }

        // v_facturas ya trae el número completo, los totales, lo cobrado, lo pendiente,
        // el estado de cobro y si está vencida. Aquí solo se filtra.
        $facturas = DB::table('v_facturas')
            ->where('empresa_id', $empresaId)
            // OJO: estado_cobro es un texto CALCULADO en la vista (un CASE). MariaDB le pone la colación
            // de la conexión con la que se cargó el .sql, que puede no ser la de Laravel (utf8mb4_unicode_ci),
            // y entonces comparar da el error "Illegal mix of collations". COLLATE fija la misma para los dos.
            ->when($estado !== '', fn ($q) => $q->whereRaw('estado_cobro COLLATE utf8mb4_unicode_ci = ?', [$estado]))
            ->when($pagadorId, fn ($q) => $q->where('pagador_persona_id', $pagadorId))
            ->when($soloVencidas, fn ($q) => $q->where('vencida', 1))
            ->orderByDesc('fecha_emision')
            ->orderByDesc('id')
            ->get();

        // TOTALES de lo que se ve, solo de las facturas que cuentan: ordinarias emitidas.
        // Las anuladas y sus rectificativas se compensan entre sí y no se suman.
        // where() sobre una colección (no sobre la base de datos): filtra la lista ya traída.
        $queCuentan = $facturas->where('tipo_serie', 'ordinaria')->where('estado', 'emitida');
        $totales = [
            'facturado' => $queCuentan->sum('total'),
            'cobrado' => $queCuentan->sum('cobrado'),
            'pendiente' => $queCuentan->sum('pendiente'),
            'vencido' => $queCuentan->where('vencida', 1)->sum('pendiente'),
            
            // Desglose informativo del facturado: v_facturas ya trae base e IVA por línea.
            'base' => $queCuentan->sum('base_imponible'),
            'iva' => $queCuentan->sum('total_iva'),

        ];

        return view('facturas.index', [
            'facturas' => $facturas,
            'totales' => $totales,
            'estado' => $estado,
            'pagadorId' => $pagadorId,
            'soloVencidas' => $soloVencidas,
            'empresaId' => $empresaId,
            'empresasVisibles' => $empresasVisibles,
            // Pagadores con facturas en la empresa elegida (para el filtro).
            'pagadoresConFacturas' => DB::table('v_facturas as f')
                ->join('personas as p', 'p.id', '=', 'f.pagador_persona_id')
                ->where('f.empresa_id', $empresaId)
                ->select('p.id', 'p.nombre', 'p.apellidos')
                ->distinct()
                ->orderBy('p.apellidos')
                ->get(),
        ]);
    }

    // FORMULARIO PARA GENERAR (ruta GET /facturas/crear).
    public function create(Request $request): View
    {
        $this->authorize('facturas.emitir');

        // La empresa que factura: la del usuario; el administrador general la elige arriba del formulario.
        $empresaId = $this->empresaDeTrabajo($request);

        return view('facturas.formulario', [
            'pagadores' => $this->pagadores($request, $empresaId),
            'empresaId' => $empresaId,
            // Solo para el administrador general (sin empresa): el desplegable para cambiar de empresa.
            'empresasParaFacturar' => $request->user()->empresa_id === null ? $this->empresasVisibles($request) : collect(),
        ]);
    }

    // GENERAR LA FACTURA DE UN MES (ruta POST /facturas).
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('facturas.emitir');

        // La empresa que factura (el administrador general la manda en el formulario, campo oculto).
        $empresaId = $this->empresaDeTrabajo($request);

        $datos = $request->validate([
            // Solo se puede facturar a alguien que paga alguna matrícula de esa empresa.
            'pagador_persona_id' => ['required', Rule::in($this->pagadores($request, $empresaId)->pluck('id')->all())],
            // date_format:Y-m = un mes como 2026-11 (lo que envía un campo type="month").
            'mes' => ['required', 'date_format:Y-m'],
            'fecha_emision' => ['required', 'date'],
            'fecha_vencimiento' => ['required', 'date', 'after_or_equal:fecha_emision'],
        ], [
            'pagador_persona_id.required' => 'Elige a quién se factura.',
            'pagador_persona_id.in' => 'Esa persona no paga ninguna matrícula activa con tarifa en tu empresa.',
            'mes.required' => 'Elige el mes que se factura.',
            'fecha_vencimiento.after_or_equal' => 'El vencimiento no puede ser anterior a la emisión.',
        ]);

        // El pagador: sus datos se COPIAN en la factura. Sin documento no hay factura válida.
        $pagador = DB::table('personas')->where('id', $datos['pagador_persona_id'])->first();
        if (empty($pagador->numero_documento)) {
            return back()->withInput()->withErrors([
                'pagador_persona_id' => 'Esa persona no tiene documento (DNI/NIE). Complétalo en su ficha antes de facturarle.',
            ]);
        }

        // Las líneas que tocan este mes (cada una ya con su precio, descuento e IVA).
        $lineas = $this->lineasPendientes($request, $empresaId, (int) $pagador->id, $datos['mes']);

        if (empty($lineas)) {
            return back()->withInput()->withErrors([
                'mes' => 'No hay nada pendiente de facturar a esa persona en ese mes (o ya está facturado).',
            ]);
        }

        // Todo en una transacción: el número, la factura y sus líneas, o nada.
        $factura = DB::transaction(function () use ($empresaId, $datos, $pagador, $lineas) {
            $serie = $this->serieBloqueada($empresaId, 'ordinaria', Carbon::parse($datos['fecha_emision'])->year);
            $serie->increment('ultimo_numero');

            $factura = Facturas::create([
                'serie_factura_id' => $serie->id,
                'numero' => $serie->ultimo_numero,
                'pagador_persona_id' => $pagador->id,
                'pagador_nombre' => trim($pagador->nombre . ' ' . $pagador->apellidos),
                'pagador_documento' => $pagador->numero_documento,
                'fecha_emision' => $datos['fecha_emision'],
                'fecha_vencimiento' => $datos['fecha_vencimiento'],
                'estado' => 'emitida',
                'persona_id_created' => $this->usuarioRolId(),
            ]);

            foreach ($lineas as $linea) {
                LineasFactura::create($linea + [
                    'factura_id' => $factura->id,
                    'persona_id_created' => $this->usuarioRolId(),
                ]);
            }

            return $factura;
        });

        return redirect()->route('facturas.show', $factura)->with('success', 'Factura emitida.');
    }

    // VER UNA FACTURA (ruta GET /facturas/{factura}).
    public function show(Request $request, Facturas $factura): View
    {
        $this->authorize('facturas.ver');

        $resumen = $this->resumen($request, $factura);

        return view('facturas.show', [
            'factura' => $resumen,
            // NUEVO (consultas): los botones de anular y cobrar solo salen en las de mi empresa.
            // El administrador general (sin empresa) puede actuar en las de todas.
            'esDeMiEmpresa' => $this->veTodasLasEmpresas() || (int) $resumen->empresa_id === (int) $request->user()->empresa_id,
            'lineas' => DB::table('v_lineas_factura')->where('factura_id', $factura->id)->orderBy('id')->get(),
            // Si está anulada, su rectificativa; si es rectificativa, la factura que anula.
            'rectificativa' => DB::table('v_facturas')->where('factura_rectificada_id', $factura->id)->first(),
            'rectificada' => $factura->factura_rectificada_id
                ? DB::table('v_facturas')->where('id', $factura->factura_rectificada_id)->first() : null,
            // NUEVO (capítulo de pagos): los cobros aplicados a esta factura (SCRUM-373: puede tener varios).
            'cobros' => DB::table('aplicaciones_pago as a')
                ->join('pagos as p', 'p.id', '=', 'a.pago_id')
                ->join('metodos_pago as m', 'm.id', '=', 'p.metodo_pago_id')
                ->where('a.factura_id', $factura->id)
                ->select('p.id as pago_id', 'p.fecha', 'm.nombre as metodo', 'a.importe_aplicado')
                ->orderBy('p.fecha')
                ->get(),
        ]);
    }

    // ANULAR (ruta PUT /facturas/{factura}/anular): marca la factura como anulada y emite
    // una RECTIFICATIVA con las mismas líneas en negativo. Así la contabilidad cuadra.
    public function anular(Request $request, Facturas $factura): RedirectResponse
    {
        $this->authorize('facturas.emitir');

        // true: solo se anulan facturas de MI empresa (otra empresa se puede consultar, no tocar).
        $resumen = $this->resumen($request, $factura, true);

        if ($resumen->tipo_serie !== 'ordinaria' || $resumen->estado !== 'emitida') {
            return back()->withErrors(['factura' => 'Solo se puede anular una factura ordinaria emitida.']);
        }
        // Si ya se ha cobrado algo, primero hay que devolver o reasignar ese cobro.
        if ((float) $resumen->cobrado > 0) {
            return back()->withErrors(['factura' => 'Esta factura tiene cobros aplicados. Quítalos antes de anularla.']);
        }

        $rectificativa = DB::transaction(function () use ($resumen, $factura) {
            // La rectificativa va en la serie de la empresa de la factura que se anula.
            $serie = $this->serieBloqueada((int) $resumen->empresa_id, 'rectificativa', now()->year);
            $serie->increment('ultimo_numero');

            $rectificativa = Facturas::create([
                'serie_factura_id' => $serie->id,
                'numero' => $serie->ultimo_numero,
                'pagador_persona_id' => $factura->pagador_persona_id,
                'pagador_nombre' => $factura->pagador_nombre,
                'pagador_documento' => $factura->pagador_documento,
                'pagador_direccion' => $factura->pagador_direccion,
                'fecha_emision' => now()->toDateString(),
                'fecha_vencimiento' => now()->toDateString(),
                'estado' => 'emitida',
                'factura_rectificada_id' => $factura->id,
                'persona_id_created' => $this->usuarioRolId(),
            ]);

            // Las mismas líneas con la cantidad en negativo: así su total es el de la original en negativo.
            foreach ($factura->lineas as $linea) {
                LineasFactura::create([
                    'factura_id' => $rectificativa->id,
                    'inscripcion_id' => $linea->inscripcion_id,
                    'concepto' => 'Anulación: ' . $linea->concepto,
                    'cantidad' => -1 * (float) $linea->cantidad,
                    'precio_unitario' => $linea->precio_unitario,
                    'descuento_importe' => -1 * (float) $linea->descuento_importe,
                    'iva_porcentaje' => $linea->iva_porcentaje,
                    'persona_id_created' => $this->usuarioRolId(),
                ]);
            }

            $factura->update(['estado' => 'anulada', 'persona_id_updated' => $this->usuarioRolId()]);

            return $rectificativa;
        });

        return redirect()->route('facturas.show', $rectificativa)
            ->with('success', 'Factura anulada. Esta es su rectificativa. Ese mes se puede volver a facturar.');
    }

    // ─── Métodos privados ───

    // La fila de v_facturas de esta factura, comprobando que se puede ver (si no, 404).
    // CAMBIA (consultas): para VER basta con que sea de una empresa visible (paso de consultas);
    // para ANULAR tiene que ser de MI empresa ($soloMiEmpresa = true).
    private function resumen(Request $request, Facturas $factura, bool $soloMiEmpresa = false): object
    {
        $resumen = DB::table('v_facturas')->where('id', $factura->id)->first();
        abort_if(! $resumen, 404);

        // "Mi empresa": la del usuario; el administrador general (sin empresa), cualquiera.
        $permitida = $soloMiEmpresa
            ? $this->veTodasLasEmpresas() || (int) $resumen->empresa_id === (int) $request->user()->empresa_id
            : $this->empresasVisibles($request)->contains('id', (int) $resumen->empresa_id);
        abort_unless($permitida, 404);

        return $resumen;
    }

    // NUEVO (consultas, SCRUM-380): las empresas cuyas facturas puede consultar el usuario.
    // Se usa el MISMO criterio que para anular y crear pagos (veTodasLasEmpresas): solo el
    // administrador general vigente y sin centro trabaja por encima de las empresas y las ve
    // todas; los demás, solo la suya. Así el listado y las acciones no pueden discrepar.
    private function empresasVisibles(Request $request)
    {
        return DB::table('empresas')
            ->when(! $this->veTodasLasEmpresas(), fn ($q) => $q->where('id', $request->user()->empresa_id ?? 0))
            ->orderBy('razon_social')
            ->get(['id', 'razon_social', 'nombre_comercial']);
    }

    // La serie de mi empresa para ese año y tipo, BLOQUEADA hasta que termine la transacción
    // (lockForUpdate): si otra persona está facturando a la vez, espera su turno.
    // Si no existe (primera factura del año), se crea.
    private function serieBloqueada(int $empresaId, string $tipo, int $anio): SeriesFactura
    {
        $buscar = ['empresa_id' => $empresaId, 'tipo' => $tipo, 'anio' => $anio];

        SeriesFactura::query()->firstOrCreate($buscar, [
            'codigo' => SeriesFactura::CODIGOS[$tipo],
            'ultimo_numero' => 0,
            'persona_id_created' => $this->usuarioRolId(),
        ]);

        return SeriesFactura::query()->where($buscar)->lockForUpdate()->firstOrFail();
    }

    // NUEVO (usuarios sin empresa): la empresa con la que se factura. La del usuario; si no tiene
    // (administrador general), la que elige en el formulario (empresa_id) o, si no elige, la primera.
    private function empresaDeTrabajo(Request $request): int
    {
        if ($request->user()->empresa_id !== null) {
            return (int) $request->user()->empresa_id;
        }

        abort_unless($this->veTodasLasEmpresas(), 403);

        $visibles = $this->empresasVisibles($request);
        $elegida = (int) $request->input('empresa_id', 0);
        if ($visibles->contains('id', $elegida)) {
            return $elegida;
        }

        abort_if($visibles->isEmpty(), 404);

        return (int) $visibles->first()->id;
    }

    // Las matrículas activas con tarifa de ESA empresa: de aquí salen los pagadores y las líneas.
    private function matriculasFacturables(Request $request, int $empresaId)
    {
        return DB::table('inscripciones as i')
            ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
            ->join('centros as ce', 'ce.id', '=', 'g.centro_id')
            ->join('cursos as c', 'c.id', '=', 'g.curso_id')
            ->join('tarifas as t', 't.id', '=', 'i.tarifa_id')        // Sin tarifa no se puede facturar.
            ->leftJoin('descuentos as d', 'd.id', '=', 'i.descuento_id') // El descuento es opcional.
            ->where('ce.empresa_id', $empresaId)
            ->where('i.estado', 'activa');
    }

    // Personas que pagan alguna matrícula facturable de esa empresa (para el desplegable).
    private function pagadores(Request $request, int $empresaId)
    {
        return $this->matriculasFacturables($request, $empresaId)
            ->join('personas as p', 'p.id', '=', 'i.pagador_persona_id')
            ->select('p.id', 'p.nombre', 'p.apellidos', 'p.numero_documento')
            ->distinct()
            ->orderBy('p.apellidos')
            ->get();
    }

    // LAS LÍNEAS DE LA FACTURA de un pagador para un mes ("2026-11").
    // Una por matrícula que toque cobrar ese mes y que no esté ya facturada.
    private function lineasPendientes(Request $request, int $empresaId, int $pagadorId, string $mes): array
    {
        $inicio = Carbon::createFromFormat('Y-m-d', $mes . '-01')->startOfDay();
        $fin = $inicio->copy()->endOfMonth();

        $matriculas = $this->matriculasFacturables($request, $empresaId)
            ->where('i.pagador_persona_id', $pagadorId)
            ->where('i.fecha_alta', '<=', $fin->toDateString())   // Ya matriculado ese mes.
            ->select('i.id', 'i.fecha_alta', 'c.nombre as curso', 'g.nombre as grupo',
                't.importe', 't.iva_porcentaje', 't.periodicidad', 'd.tipo as descuento_tipo', 'd.valor as descuento_valor')
            ->orderBy('i.id')
            ->get();

        $lineas = [];
        foreach ($matriculas as $m) {
            // ¿Toca cobrar esta matrícula este mes? Depende de la periodicidad de su tarifa.
            // Meses desde el mes de alta: alta en septiembre y factura de diciembre = 3.
            $alta = Carbon::parse($m->fecha_alta);
            $meses = ($inicio->year * 12 + $inicio->month) - ($alta->year * 12 + $alta->month);

            $toca = match ($m->periodicidad) {
                'mensual' => true,                 // Todos los meses.
                'trimestral' => $meses % 3 === 0,  // El mes de alta y cada 3 meses.
                'anual' => $meses % 12 === 0,      // El mes de alta y cada 12 meses.
                'curso_completo' => true,          // Una sola vez (se comprueba abajo).
                default => false,
            };
            if (! $toca) {
                continue;
            }

            // La etiqueta que va en el concepto y que evita facturar dos veces lo mismo.
            $etiqueta = $m->periodicidad === 'curso_completo' ? 'pago único' : $inicio->format('m/Y');

            // ¿Ya está en otra factura emitida (no anulada)?
            $yaFacturada = DB::table('lineas_factura as l')
                ->join('facturas as f', 'f.id', '=', 'l.factura_id')
                ->where('f.estado', 'emitida')
                ->where('l.inscripcion_id', $m->id)
                ->where('l.cantidad', '>', 0)   // Las rectificativas (en negativo) no cuentan.
                ->where('l.concepto', 'like', '%(' . $etiqueta . ')')
                ->exists();
            if ($yaFacturada) {
                continue;
            }

            // El descuento, en euros: si es un %, se calcula; si es un importe, como mucho el precio.
            $importe = (float) $m->importe;
            $descuento = match ($m->descuento_tipo) {
                'porcentaje' => round($importe * (float) $m->descuento_valor / 100, 2),
                'importe' => min((float) $m->descuento_valor, $importe),
                default => 0,
            };

            $lineas[] = [
                'inscripcion_id' => $m->id,
                'concepto' => "{$m->curso} · {$m->grupo} ({$etiqueta})",
                'cantidad' => 1,
                'precio_unitario' => $importe,
                'descuento_importe' => $descuento,
                'iva_porcentaje' => $m->iva_porcentaje,
            ];
        }

        return $lineas;
    }
}