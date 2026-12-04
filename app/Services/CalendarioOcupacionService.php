<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DiasNoLectivos;
use App\Models\HorariosCentro;
use App\Models\Reservas\ReservasPeriodicas;
use App\Models\Reservas\ReservasEspacios;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Access\AuthorizationException;

class CalendarioOcupacionService
{
    public function __construct(
        protected EspaciosService $espaciosService,
        protected ReservasPeriodicasService $reservasPeriodicasService
    ) {}

    /**
     * Obtiene la ocupaci├│n mensual de un espacio.
     */
    public function obtenerCalendario(
        int $espacioId,
        int $anio,
        int $mes
    ): array {
        if (!checkdate($mes, 1, $anio)) {
            throw new \InvalidArgumentException('El mes o el a├▒o no son v├ílidos.');
        }

        // Comprueba primero que el usuario puede consultar el espacio.
        $espacio = $this->espaciosService->obtener($espacioId);

        $centroId = (int) $espacio->centro_id;

        // El calendario requiere adem├ís permiso para consultar reservas.
        if (!$this->reservasPeriodicasService->puedeVerEnCentro($centroId)) {
            throw new AuthorizationException(
                'No tienes permiso para consultar la ocupaci├│n de este espacio.'
            );
        }

        $inicioMes = Carbon::create($anio, $mes, 1)->startOfDay();
        $finMes = $inicioMes->copy()->endOfMonth();

        // Reservas peri├│dicas activas que coinciden con el mes.
        $reservasPeriodicas = ReservasPeriodicas::query()
            ->with('dias')
            ->where('espacio_id', $espacioId)
            ->where('estado', 'activa')
            ->whereDate('fecha_inicio', '<=', $finMes->toDateString())
            ->whereDate('fecha_fin', '>=', $inicioMes->toDateString())
            ->get();

        // Calcula los grupos y alumnos distintos de cada reserva peri├│dica.
        $ocupacionGrupos = collect();

        if ($reservasPeriodicas->isNotEmpty()) {
            $ocupacionGrupos = DB::table('horarios_grupo as hg')
                ->join('grupos as g', 'g.id', '=', 'hg.grupo_id')
                ->leftJoin('inscripciones as i', function ($join) {
                    $join->on('i.grupo_id', '=', 'g.id')
                        ->where('i.estado', '=', 'activa');
                })
                ->whereIn(
                    'hg.reserva_periodica_id',
                    $reservasPeriodicas->pluck('id')
                )
                ->select(
                    'hg.reserva_periodica_id',
                    DB::raw('COUNT(DISTINCT g.id) AS numero_grupos'),
                    DB::raw('COUNT(DISTINCT i.alumno_id) AS alumnos_distintos')
                )
                ->groupBy('hg.reserva_periodica_id')
                ->get()
                ->keyBy('reserva_periodica_id');
        }

        // Reservas puntuales del mes. Tambi├®n recuperamos las vinculadas
        // a una peri├│dica aunque est├®n canceladas, para poder identificar
        // las excepciones de d├¡as concretos.
        $reservasPuntuales = ReservasEspacios::query()
            ->where('espacio_id', $espacioId)
            ->whereBetween('fecha', [
                $inicioMes->toDateString(),
                $finMes->toDateString(),
            ])
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->get();

        // Calcula grupos y alumnos distintos de las reservas puntuales
        // que tienen una sesi├│n asociada.
        $ocupacionPuntuales = collect();

        $reservasConSesion = $reservasPuntuales
            ->whereNotNull('sesion_id');

        if ($reservasConSesion->isNotEmpty()) {
            $ocupacionPuntuales = DB::table('reservas_espacios as re')
                ->join('sesion_grupo as sg', 'sg.sesion_id', '=', 're.sesion_id')
                ->join('grupos as g', 'g.id', '=', 'sg.grupo_id')
                ->leftJoin('inscripciones as i', function ($join) {
                    $join->on('i.grupo_id', '=', 'g.id')
                        ->whereColumn('i.fecha_alta', '<=', 're.fecha')
                        ->where(function ($query) {
                            $query->whereNull('i.fecha_baja')
                                ->orWhereColumn('i.fecha_baja', '>', 're.fecha');
                        })
                        ->where('i.estado', '<>', 'anulada');
                })
                ->whereIn('re.id', $reservasConSesion->pluck('id'))
                ->select(
                    're.id as reserva_id',
                    DB::raw('COUNT(DISTINCT g.id) AS numero_grupos'),
                    DB::raw('COUNT(DISTINCT i.alumno_id) AS alumnos_distintos')
                )
                ->groupBy('re.id')
                ->get()
                ->keyBy('reserva_id');
        }

        // Horarios de apertura del centro.
        $horariosCentro = HorariosCentro::query()
            ->where('centro_id', $centroId)
            ->orderBy('dia_semana')
            ->orderBy('hora_apertura')
            ->get();

        // D├¡as no lectivos generales y espec├¡ficos del centro.
        $diasNoLectivos = DB::table('dias_no_lectivos')
            ->whereBetween('fecha', [
                $inicioMes->toDateString(),
                $finMes->toDateString(),
            ])
            ->where(function ($query) use ($centroId) {
                $query->whereNull('centro_id')
                    ->orWhere('centro_id', $centroId);
            })
            ->get()
            ->keyBy('fecha');

        $dias = [];

        for (
            $fecha = $inicioMes->copy();
            $fecha->lte($finMes);
            $fecha->addDay()
        ) {
            $fechaTexto = $fecha->toDateString();
            $diaSemana = $fecha->dayOfWeekIso;

            $ocupaciones = collect();

            // A├▒ade las ocurrencias de las reservas peri├│dicas.
            foreach ($reservasPeriodicas as $reserva) {
                if (
                    $fecha->lt(Carbon::parse($reserva->fecha_inicio)->startOfDay())
                    || $fecha->gt(Carbon::parse($reserva->fecha_fin)->startOfDay())
                ) {
                    continue;
                }

                $correspondeDia = $reserva->dias->contains(
                    fn($dia) => (int) $dia->dia_semana === $diaSemana
                );

                if (!$correspondeDia) {
                    continue;
                }

                // Si existe una reserva puntual vinculada a esta ocurrencia,
                // prevalece su estado para evitar duplicidades.
                $tieneOcurrenciaPuntual = $reservasPuntuales->contains(
                    fn($puntual) =>
                    (int) $puntual->reserva_periodica_id === (int) $reserva->id
                        && Carbon::parse($puntual->fecha)->toDateString() === $fechaTexto
                );

                if ($tieneOcurrenciaPuntual) {
                    continue;
                }

                $datosOcupacion = $ocupacionGrupos->get($reserva->id);

                $numeroGrupos = (int) ($datosOcupacion->numero_grupos ?? 0);
                $alumnosDistintos = (int) ($datosOcupacion->alumnos_distintos ?? 0);
                $capacidad = (int) $espacio->capacidad;

                $ocupaciones->push([
                    'origen' => 'periodica',
                    'reserva_id' => $reserva->id,
                    'tipo' => $reserva->tipo,
                    'motivo' => $reserva->motivo,
                    'hora_inicio' => $reserva->hora_inicio,
                    'hora_fin' => $reserva->hora_fin,
                    'estado' => 'confirmada',
                    'numero_grupos' => $numeroGrupos,
                    'alumnos_distintos' => $alumnosDistintos,
                    'capacidad' => $capacidad,
                    'plazas_libres' => max(0, $capacidad - $alumnosDistintos),
                ]);
            }

            // A├▒ade las reservas puntuales vigentes.
            foreach ($reservasPuntuales as $puntual) {
                if (
                    Carbon::parse($puntual->fecha)->toDateString() !== $fechaTexto
                    || !in_array($puntual->estado, ['pendiente', 'confirmada'], true)
                ) {
                    continue;
                }

                $datosOcupacion = $ocupacionPuntuales->get($puntual->id);

                $numeroGrupos = (int) ($datosOcupacion->numero_grupos ?? 0);

                $alumnosDistintos = $puntual->sesion_id !== null
                    ? (int) ($datosOcupacion->alumnos_distintos ?? 0)
                    : (int) ($puntual->asistentes_previstos ?? 0);

                $capacidad = (int) $espacio->capacidad;

                $ocupaciones->push([
                    'origen' => 'puntual',
                    'reserva_id' => $puntual->id,
                    'tipo' => $puntual->tipo,
                    'motivo' => $puntual->motivo,
                    'hora_inicio' => $puntual->hora_inicio,
                    'hora_fin' => $puntual->hora_fin,
                    'estado' => $puntual->estado,
                    'numero_grupos' => $numeroGrupos,
                    'alumnos_distintos' => $alumnosDistintos,
                    'capacidad' => $capacidad,
                    'plazas_libres' => max(0, $capacidad - $alumnosDistintos),
                    'tipo_conteo' => $puntual->sesion_id !== null
                        ? 'alumnos'
                        : 'asistentes_previstos',
                ]);
            }

            $tramosApertura = $horariosCentro
                ->where('dia_semana', $diaSemana)
                ->values();

            $tieneConfirmada = $ocupaciones->contains(
                fn($ocupacion) => $ocupacion['estado'] === 'confirmada'
            );

            $tienePendiente = $ocupaciones->contains(
                fn($ocupacion) => $ocupacion['estado'] === 'pendiente'
            );

            $esDiaNoLectivo = $diasNoLectivos->has($fechaTexto);

            $horarioDefinido = $horariosCentro->isNotEmpty();

            $centroCerrado = $horarioDefinido && $tramosApertura->isEmpty();

            $estadoDia = match (true) {
                $tieneConfirmada => 'ocupado',
                $tienePendiente => 'pendiente',
                $esDiaNoLectivo => 'no_lectivo',
                $centroCerrado => 'cerrado',
                !$horarioDefinido => 'sin_horario',
                default => 'disponible',
            };

            $franjasHorarias = collect();

            foreach ($tramosApertura as $tramo) {
                $horaInicio = Carbon::createFromFormat(
                    'H:i:s',
                    $tramo->hora_apertura
                );

                $horaCierre = Carbon::createFromFormat(
                    'H:i:s',
                    $tramo->hora_cierre
                );

                while ($horaInicio->copy()->addMinutes(30)->lte($horaCierre)) {
                    $franjaFin = $horaInicio->copy()->addMinutes(30);

                    $ocupacionFranja = $ocupaciones->first(
                        fn($ocupacion) =>
                        substr($ocupacion['hora_inicio'], 0, 5) < $franjaFin->format('H:i')
                            && substr($ocupacion['hora_fin'], 0, 5) > $horaInicio->format('H:i')
                    );

                    $franjasHorarias->push([
                        'hora_inicio' => $horaInicio->format('H:i'),
                        'hora_fin' => $franjaFin->format('H:i'),
                        'estado' => $ocupacionFranja['estado'] ?? 'disponible',
                        'ocupacion' => $ocupacionFranja,
                    ]);

                    $horaInicio = $franjaFin;
                }
            }

            $dias[$fechaTexto] = [
                'fecha' => $fechaTexto,
                'dia_semana' => $diaSemana,
                'estado' => $estadoDia,
                'ocupaciones' => $ocupaciones->values(),
                'horarios_apertura' => $tramosApertura,
                'franjas_horarias' => $franjasHorarias,
                'dia_no_lectivo' => $diasNoLectivos->has($fechaTexto),
                'descripcion_dia_no_lectivo' =>
                $diasNoLectivos->get($fechaTexto)?->descripcion,
            ];
        }

        return [
            'espacio' => $espacio,
            'anio' => $anio,
            'mes' => $mes,
            'inicio_mes' => $inicioMes,
            'fin_mes' => $finMes,
            'dias' => $dias,
            'horarios_definidos' => $horariosCentro->isNotEmpty(),
        ];
    }
}
