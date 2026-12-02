<?php

// Dirección del archivo: carpeta app/Http/Controllers.
namespace App\Http\Controllers\Pagos;

// Modelos que usa esta pantalla.
use App\Models\Pagos\AplicacionesPago;
use App\Models\Pagos\Pagos;
use App\Http\Controllers\Controlador;

// Piezas de Laravel.
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Controlador de PAGOS y de su APLICACIÓN a facturas.
// Jira: SCRUM-366 Gestionar pagos (368 registro, 369 medio de pago, 370 consultar)
//       y SCRUM-371 Aplicar pagos a facturas (373 varios pagos por factura,
//       374 un pago entre varias facturas, 375 estados: los calcula v_facturas).
// Cómo se trabaja: 1) se registra el pago (cuánto, quién, cómo, cuándo);
//                  2) en su ficha se reparte entre las facturas pendientes de ese pagador.
// Permisos: ver con 'facturas.ver'; registrar, aplicar y quitar con 'pagos.registrar'.
class PagosController extends Controlador
{
      // LISTADO (ruta GET /pagos), con filtro por pagador (SCRUM-370).
    public function index(Request $request): View
    {
        $this->authorize('facturas.ver');

        $pagadorId = $request->query('pagador_persona_id');

        // Igual que en FacturasController: el administrador general elige empresa;
        // quien tiene empresa solo ve la suya.
        $empresasVisibles = $this->empresasVisibles($request);
        $porDefecto = $request->user()->empresa_id ?? $empresasVisibles->first()?->id;
        $empresaId = (int) $request->query('empresa_id', $porDefecto);
        if (! $empresasVisibles->contains('id', $empresaId)) {
            $empresaId = (int) $porDefecto;
        }

        $pagos = Pagos::query()
            ->join('personas as p', 'p.id', '=', 'pagos.pagador_persona_id')
            ->join('metodos_pago as m', 'm.id', '=', 'pagos.metodo_pago_id')
            ->where('pagos.empresa_id', $empresaId)
            ->when($pagadorId, fn ($q) => $q->where('pagos.pagador_persona_id', $pagadorId))
            ->select('pagos.*', 'p.nombre', 'p.apellidos', 'm.nombre as metodo')
            ->withSum('aplicaciones as aplicado', 'importe_aplicado')
            ->orderByDesc('pagos.fecha')
            ->orderByDesc('pagos.id')
            ->get();

        return view('pagos.index', [
            'pagos' => $pagos,
            'pagadores' => $this->pagadores($request, $empresaId),
            'pagadorId' => $pagadorId,
            'empresaId' => $empresaId,
            'empresasVisibles' => $empresasVisibles,
        ]);
    }

     // FORMULARIO PARA REGISTRAR UN PAGO (ruta GET /pagos/crear).
    public function create(Request $request): View
    {
        $this->authorize('pagos.registrar');

        $empresaId = $this->empresaDeTrabajo($request);

        return view('pagos.formulario', [
            'pagadores' => $this->pagadores($request, $empresaId),
            'metodos' => DB::table('metodos_pago')->where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            'pagadorElegido' => $request->query('pagador_persona_id'),
            'empresaId' => $empresaId,
            // Solo para el administrador general (sin empresa): desplegable para elegir empresa.
            'empresasParaCobrar' => $request->user()->empresa_id === null
                ? $this->empresasVisibles($request)
                : collect(),
        ]);
    }

     // GUARDAR UN PAGO (ruta POST /pagos).
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('pagos.registrar');

        $empresaId = $this->empresaDeTrabajo($request);

        $datos = $request->validate([
            'pagador_persona_id' => ['required', Rule::in($this->pagadores($request, $empresaId)->pluck('id')->all())],
            'metodo_pago_id' => ['required', Rule::exists('metodos_pago', 'id')->where('activo', 1)],
            'fecha' => ['required', 'date'],
            'importe' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'referencia' => ['nullable', 'string', 'max:100'],
        ], [
            'pagador_persona_id.required' => 'Elige quién paga.',
            'pagador_persona_id.in' => 'Esa persona no tiene facturas en la empresa elegida.',
            'metodo_pago_id.required' => 'Elige cómo ha pagado.',
            'fecha.required' => 'Indica la fecha del cobro.',
            'importe.required' => 'Escribe el importe cobrado.',
            'importe.numeric' => 'El importe tiene que ser un número (por ejemplo, 65.34).',
            'importe.gt' => 'El importe tiene que ser mayor que cero.',
        ]);

        $pago = Pagos::create($datos + [
            'empresa_id' => $empresaId,
            'persona_id_created' => $this->usuarioRolId(),
        ]);

        return redirect()->route('pagos.show', $pago)
            ->with('success', 'Pago registrado. Ahora repártelo entre sus facturas pendientes.');
    }

    // FICHA DEL PAGO (ruta GET /pagos/{pago}): sus datos, a qué facturas se ha aplicado
    // y las facturas pendientes de ese pagador para aplicarle lo que queda.
    public function show(Request $request, Pagos $pago): View
    {
        $this->authorize('facturas.ver');
        $this->comprobarEmpresa($request, $pago);

        return view('pagos.show', [
            'pago' => $pago,
            'pagador' => DB::table('personas')->where('id', $pago->pagador_persona_id)->first(),
            'metodo' => DB::table('metodos_pago')->where('id', $pago->metodo_pago_id)->value('nombre'),
            'sinAplicar' => $pago->sinAplicar(),
            // Sus aplicaciones, con el número de cada factura.
            'aplicaciones' => DB::table('aplicaciones_pago as a')
                ->join('v_facturas as f', 'f.id', '=', 'a.factura_id')
                ->where('a.pago_id', $pago->id)
                ->select('a.id', 'a.factura_id', 'a.importe_aplicado', 'f.numero_completo', 'f.total', 'f.pendiente')
                ->orderBy('a.id')
                ->get(),
            //'pendientes' => $this->facturasPendientes($request, $pago),
            'pendientes' => $this->facturasPendientes($pago),
        ]);
    }

    // APLICAR el pago a una o varias facturas (ruta POST /pagos/{pago}/aplicaciones).
    // Llega importes[id de factura] = euros. Las casillas vacías o a 0 se ignoran.
    public function aplicar(Request $request, Pagos $pago): RedirectResponse
    {
        $this->authorize('pagos.registrar');
        $this->comprobarEmpresa($request, $pago);

        $request->validate([
            'importes' => ['required', 'array'],
            'importes.*' => ['nullable', 'numeric', 'min:0'],
        ], [
            'importes.*.numeric' => 'Los importes tienen que ser números (por ejemplo, 65.34).',
        ]);

        // Solo las facturas con algo escrito: [id de factura => importe].
        $importes = collect($request->input('importes'))
            ->map(fn ($valor) => round((float) $valor, 2))
            ->filter(fn ($valor) => $valor > 0);

        if ($importes->isEmpty()) {
            return back()->withErrors(['importes' => 'Escribe cuánto va a cada factura.']);
        }

        // Todo en una transacción y con el pago BLOQUEADO (lockForUpdate): si dos personas
        // aplican el mismo pago a la vez, la segunda espera y ve lo que ya aplicó la primera.
        $error = DB::transaction(function () use ($request, $pago, $importes) {
            $pago = Pagos::query()->lockForUpdate()->findOrFail($pago->id);

            // Que no se reparta más dinero del que queda en el pago.
            if ($importes->sum() > $pago->sinAplicar() + 0.001) {
                return 'Estás repartiendo ' . $this->euros($importes->sum()) . ' y al pago solo le quedan ' . $this->euros($pago->sinAplicar()) . '.';
            }

            // Las facturas pendientes de este pagador: solo se puede aplicar a estas.
            //$pendientes = $this->facturasPendientes($request, $pago)->keyBy('id');
            $pendientes = $this->facturasPendientes($pago)->keyBy('id');

            foreach ($importes as $facturaId => $importe) {
                $factura = $pendientes->get($facturaId);
                if (! $factura) {
                    return 'Una de las facturas no es de este pagador o ya no tiene nada pendiente.';
                }
                // Que no se pague una factura por encima de lo que debe.
                if ($importe > (float) $factura->pendiente + 0.001) {
                    return 'A la factura ' . $factura->numero_completo . ' solo le quedan ' . $this->euros($factura->pendiente) . ' por pagar.';
                }

                // Si este pago ya tenía una parte en esta factura, se suma; si no, se crea.
                // (La base de datos no deja dos filas del mismo pago en la misma factura.)
                $existente = AplicacionesPago::query()->where('pago_id', $pago->id)->where('factura_id', $facturaId)->first();
                if ($existente) {
                    $existente->update([
                        'importe_aplicado' => (float) $existente->importe_aplicado + $importe,
                        'persona_id_updated' => $this->usuarioRolId(),
                    ]);
                } else {
                    AplicacionesPago::create([
                        'pago_id' => $pago->id,
                        'factura_id' => $facturaId,
                        'importe_aplicado' => $importe,
                        'persona_id_created' => $this->usuarioRolId(),
                    ]);
                }
            }

            return null; // Sin error.
        });

        if ($error) {
            return back()->withInput()->withErrors(['importes' => $error]);
        }

        return redirect()->route('pagos.show', $pago)->with('success', 'Pago aplicado. El estado de las facturas ya está actualizado.');
    }

    // QUITAR una aplicación (ruta DELETE /pagos/{pago}/aplicaciones/{aplicacion}).
    // Sirve para corregir un reparto mal hecho, o para poder anular una factura cobrada:
    // el dinero vuelve a quedar "sin aplicar" en el pago.
    public function quitar(Request $request, Pagos $pago, AplicacionesPago $aplicacion): RedirectResponse
    {
        $this->authorize('pagos.registrar');
        $this->comprobarEmpresa($request, $pago);
        abort_if((int) $aplicacion->pago_id !== (int) $pago->id, 404);

        $aplicacion->delete();

        return redirect()->route('pagos.show', $pago)->with('success', 'Aplicación quitada. Ese importe vuelve a estar sin aplicar.');
    }

    // ─── Métodos privados ───

    // Seguridad: un pago de otra empresa no se puede ver ni tocar.
    private function comprobarEmpresa(Request $request, Pagos $pago): void
    {
        //abort_if((int) $pago->empresa_id !== (int) $request->user()->empresa_id, 404);
        $this->abortarSiNoEsMiEmpresa((int) $pago->empresa_id);
    }

    // Personas a las que mi empresa ha emitido alguna factura ordinaria (para los desplegables).
   /* private function pagadores(Request $request)
    {
        return DB::table('v_facturas as f')
            ->join('personas as p', 'p.id', '=', 'f.pagador_persona_id')
            ->where('f.empresa_id', $request->user()->empresa_id)
            ->where('f.tipo_serie', 'ordinaria')
            ->select('p.id', 'p.nombre', 'p.apellidos')
            ->distinct()
            ->orderBy('p.apellidos')
            ->get();
    } */

     // Personas a las que la empresa elegida ha emitido alguna factura ordinaria.
    private function pagadores(Request $request, int $empresaId)
    {
        return DB::table('v_facturas as f')
            ->join('personas as p', 'p.id', '=', 'f.pagador_persona_id')
            ->where('f.empresa_id', $empresaId)
            ->where('f.tipo_serie', 'ordinaria')
            ->select('p.id', 'p.nombre', 'p.apellidos')
            ->distinct()
            ->orderBy('p.apellidos')
            ->get();
    }

    // Las facturas de ESE pagador, en mi empresa, ordinarias, emitidas (no anuladas) y con algo pendiente.
    // La más antigua primero: es la que normalmente se paga antes.
   /* private function facturasPendientes(Request $request, Pagos $pago)
    {
        return DB::table('v_facturas')
            ->where('empresa_id', $request->user()->empresa_id)
            ->where('pagador_persona_id', $pago->pagador_persona_id)
            ->where('tipo_serie', 'ordinaria')
            ->where('estado', 'emitida')
            ->where('pendiente', '>', 0)
            ->orderBy('fecha_emision')
            ->orderBy('id')
            ->get();
    }*/

    // Las facturas de ESE pagador, en la empresa DEL PAGO, ordinarias, emitidas y con pendiente.
    private function facturasPendientes(Pagos $pago)
    {
        return DB::table('v_facturas')
            ->where('empresa_id', $pago->empresa_id)
            ->where('pagador_persona_id', $pago->pagador_persona_id)
            ->where('tipo_serie', 'ordinaria')
            ->where('estado', 'emitida')
            ->where('pendiente', '>', 0)
            ->orderBy('fecha_emision')
            ->orderBy('id')
            ->get();
    }

    // Empresas cuyos pagos puede consultar el usuario (mismo criterio que facturas:
    // solo el administrador general vigente y sin centro ve todas).
    private function empresasVisibles(Request $request)
    {
        return DB::table('empresas')
            ->when(! $this->veTodasLasEmpresas(), fn ($q) => $q->where('id', $request->user()->empresa_id ?? 0))
            ->orderBy('razon_social')
            ->get(['id', 'razon_social', 'nombre_comercial']);
    }

    // Empresa con la que se registra el pago: la del usuario; si no tiene
    // (administrador general), la que elige en el formulario o la primera.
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
    

    // 1234.5 → "1.234,50 €" (para los mensajes).
    private function euros($importe): string
    {
        return number_format((float) $importe, 2, ',', '.') . ' €';
    }
}