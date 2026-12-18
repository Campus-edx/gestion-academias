<?php

namespace Database\Seeders;

use App\Models\ProfesorEmpresa;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PoblacionPruebasLiquidacionesSeeder extends Seeder
{
    /** Franjas horarias candidatas (inicio, fin). */
    private const SLOTS = [
        ['08:00:00', '09:30:00'],
        ['09:30:00', '11:00:00'],
        ['11:00:00', '12:30:00'],
        ['12:30:00', '14:00:00'],
        ['15:00:00', '16:30:00'],
        ['16:30:00', '18:00:00'],
        ['18:00:00', '19:30:00'],
        ['19:30:00', '21:00:00'],
    ];

    public function run(): void
    {
        $this->limpiarHuerfanas();
        $this->limpiarSeedExtraAnterior();

        $this->seedHorariosCentro();
        $this->seedEspacios();
        $this->seedSesiones();
    }

    // ----------------------------- limpieza -----------------------------

    /**
     * Borra sesiones SEED-EXTRA que se quedaron sin sesion_docente
     * (restos de ejecuciones fallidas). Son seguras de borrar.
     */
    private function limpiarHuerfanas(): void
    {
        $ids = DB::table('sesiones')
            ->where('observaciones', 'like', 'SEED-EXTRA:%')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('sesion_docente as sd')
                    ->whereColumn('sd.sesion_id', 'sesiones.id');
            })
            ->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $conDependencias = DB::table('asistencias')->whereIn('sesion_id', $ids)->exists()
            || DB::table('reservas_espacios')->whereIn('sesion_id', $ids)->exists();

        if ($conDependencias) {
            $this->command?->warn('Hay sesiones SEED-EXTRA huérfanas con asistencias/reservas; no se borran.');
            return;
        }

        // sesion_docente y sesion_grupo caen por FK ON DELETE CASCADE
        DB::table('sesiones')->whereIn('id', $ids)->delete();
    }

    /**
     * Reinicia los SEED-EXTRA anteriores SOLO si no tienen datos dependientes.
     * Si los tienen, no borra nada: la idempotencia se encarga de no duplicar.
     */
    private function limpiarSeedExtraAnterior(): void
    {
        $ids = DB::table('sesiones')->where('observaciones', 'like', 'SEED-EXTRA:%')->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $tieneHoras = DB::table('registros_horas_profesor as r')
            ->join('sesion_docente as sd', 'sd.id', '=', 'r.sesion_docente_id')
            ->whereIn('sd.sesion_id', $ids)
            ->exists();

        $tieneAsistencias = DB::table('asistencias')->whereIn('sesion_id', $ids)->exists();
        $tieneReservas = DB::table('reservas_espacios')->whereIn('sesion_id', $ids)->exists();

        if ($tieneHoras || $tieneAsistencias || $tieneReservas) {
            $this->command?->warn('No se reinician los SEED-EXTRA previos: tienen horas/asistencias/reservas. Solo se crearán los que falten.');
            return;
        }

        DB::table('sesiones')->whereIn('id', $ids)->delete();
    }

    // --------------------------- horarios ---------------------------------

    private function seedHorariosCentro(): void
    {
        $definiciones = [
            // centro_id, dias, apertura, cierre
            [1, [1, 2, 3, 4, 5], '08:00:00', '21:00:00'],
            [3, [1, 2, 3, 4, 5], '09:00:00', '20:00:00'],
            [5, [1, 2, 3, 4, 5], '09:00:00', '14:00:00'],
            [5, [1, 2, 3, 4, 5], '16:00:00', '20:00:00'],
        ];

        foreach ($definiciones as [$centroId, $dias, $apertura, $cierre]) {
            foreach ($dias as $dia) {
                DB::table('horarios_centro')->updateOrInsert(
                    [
                        'centro_id' => $centroId,
                        'dia_semana' => $dia,
                        'hora_apertura' => $apertura,
                    ],
                    [
                        'hora_cierre' => $cierre,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    // ---------------------------- espacios --------------------------------

    private function seedEspacios(): void
    {
        $espacios = [
            // centro_id, tipo_codigo, nombre, ubicacion, capacidad, superficie_m2, reservable, requiere_aprobacion
            [1, 'aula',        'Aula 101',             'Planta 1',   20, 35.00,  1, 0],
            [1, 'aula',        'Aula 102',             'Planta 1',   12, 24.00,  1, 0],
            [1, 'informatica', 'Sala Informática',     'Planta 2',   15, 40.00,  1, 1],
            [1, 'salon_actos', 'Salón de Actos',       'Planta baja',60, 120.00, 1, 1],
            [3, 'aula',        'Aula Norte A',         'Planta 1',   10, 20.00,  1, 0],
            [3, 'aula',        'Aula Norte B',         'Planta 1',    8, 18.00,  1, 0],
            [5, 'taller',      'Laboratorio Submarino','Planta -1',  16, 55.00,  1, 1],
            [5, 'aula',        'Aula Marina',          'Planta 0',   20, 38.00,  1, 0],
        ];

        foreach ($espacios as [$centroId, $tipoCodigo, $nombre, $ubicacion, $capacidad, $superficie, $reservable, $requiere]) {
            $tipoId = DB::table('tipos_espacio')->where('codigo', $tipoCodigo)->value('id');
            if (! $tipoId) {
                continue;
            }

            DB::table('espacios')->updateOrInsert(
                ['centro_id' => $centroId, 'nombre' => $nombre],
                [
                    'tipo_espacio_id' => $tipoId,
                    'ubicacion' => $ubicacion,
                    'capacidad' => $capacidad,
                    'superficie_m2' => $superficie,
                    'reservable' => $reservable,
                    'requiere_aprobacion' => $requiere,
                    'observaciones' => 'Espacio demo para pruebas',
                    'activo' => 1,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }

    // ---------------------------- sesiones --------------------------------

    private function seedSesiones(): void
    {
        $planes = [
            // dni, prefijo etiqueta, grupo_id, curso_modulo_id, nº, modalidades
            ['dni' => '10000001A', 'prefijo' => 'LAURA',  'grupo' => 1, 'cm' => 1, 'n' => 6, 'mods' => ['presencial', 'online']],
            ['dni' => '10000002B', 'prefijo' => 'CARLOS', 'grupo' => 3, 'cm' => 2, 'n' => 6, 'mods' => ['presencial', 'online']],
            ['dni' => '10000003C', 'prefijo' => 'MARTA',  'grupo' => 1, 'cm' => 1, 'n' => 4, 'mods' => ['presencial', 'online']],
            ['dni' => '10000004D', 'prefijo' => 'JAVIER', 'grupo' => 1, 'cm' => 2, 'n' => 2, 'mods' => ['presencial', 'online']],
            ['dni' => '10000005E', 'prefijo' => 'PABLO',  'grupo' => 1, 'cm' => 2, 'n' => 2, 'mods' => ['presencial']],
            ['dni' => '10000007G', 'prefijo' => 'SERGIO', 'grupo' => 1, 'cm' => 1, 'n' => 4, 'mods' => ['presencial', 'online']],
            ['dni' => '10000006F', 'prefijo' => 'ELENA',  'grupo' => 3, 'cm' => 2, 'n' => 2, 'mods' => ['presencial', 'online']],
            ['dni' => '10000008H', 'prefijo' => 'ANA',    'grupo' => 1, 'cm' => 1, 'n' => 2, 'mods' => ['presencial', 'online']],
        ];

        foreach ($planes as $plan) {
            $vinculacion = $this->vinculacionPorDni($plan['dni']);

            if (! $vinculacion) {
                $this->command?->warn("Sin vinculación para {$plan['dni']}; se omiten sus sesiones.");
                continue;
            }

            for ($i = 1; $i <= $plan['n']; $i++) {
                $label = 'SEED-EXTRA: ' . $plan['prefijo'] . '-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $modalidad = $plan['mods'][($i - 1) % count($plan['mods'])];

                if (! $this->crearEnHuecoLibre($vinculacion, $plan['grupo'], $plan['cm'], $modalidad, 'impartida', $label)) {
                    $this->command?->warn("No se encontró hueco libre para $label");
                }
            }
        }

        // Casos especiales
        $laura = $this->vinculacionPorDni('10000001A');
        if ($laura) {
            $this->crearEnHuecoLibre($laura, 1, 1, 'presencial', 'cancelada', 'SEED-EXTRA: LAURA-CANCELADA');
        }

        $carlos = $this->vinculacionPorDni('10000002B');
        if ($carlos) {
            $this->crearEnHuecoLibre($carlos, 3, 2, 'presencial', 'programada', 'SEED-EXTRA: CARLOS-PROGRAMADA');
            $this->seedAusenciaCarlos();
        }
    }

    /**
     * Busca el primer hueco libre (últimos 13 días, franjas de SLOTS) y crea
     * la sesión completa en una transacción. Si la etiqueta ya existe, no hace nada.
     */
    private function crearEnHuecoLibre(
        ProfesorEmpresa $vinculacion,
        int $grupoId,
        int $cursoModuloId,
        string $modalidad,
        string $estado,
        string $label
    ): bool {
        if ($this->labelExiste($label, (int) $vinculacion->id)) {
            return true;
        }

        $base = Carbon::today();

        for ($atras = 1; $atras <= 13; $atras++) {
            $fecha = $base->copy()->subDays($atras)->toDateString();

            foreach (self::SLOTS as [$ini, $fin]) {
                if ($this->hayConflicto((int) $vinculacion->profesor_id, $fecha, $ini, $fin)) {
                    continue;
                }

                try {
                    DB::transaction(function () use ($vinculacion, $grupoId, $cursoModuloId, $fecha, $ini, $fin, $modalidad, $estado, $label) {
                        $sesionId = DB::table('sesiones')->insertGetId([
                            'fecha' => $fecha,
                            'hora_inicio' => $ini,
                            'hora_fin' => $fin,
                            'modalidad' => $modalidad,
                            'enlace' => $modalidad === 'online'
                                ? 'https://meet.demo.test/' . Str::slug($label)
                                : null,
                            'estado' => $estado,
                            'observaciones' => $label,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        DB::table('sesion_grupo')->insert([
                            'sesion_id' => $sesionId,
                            'grupo_id' => $grupoId,
                            'curso_modulo_id' => $cursoModuloId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        DB::table('sesion_docente')->insert([
                            'sesion_id' => $sesionId,
                            'profesor_empresa_id' => $vinculacion->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    });

                    return true;
                } catch (QueryException $e) {
                    $this->command?->warn("Fallo al crear $label ($fecha $ini): " . $e->getMessage());
                    // se prueba el siguiente hueco
                }
            }
        }

        return false;
    }

    private function labelExiste(string $label, int $profesorEmpresaId): bool
    {
        return DB::table('sesiones as s')
            ->join('sesion_docente as sd', 'sd.sesion_id', '=', 's.id')
            ->where('s.observaciones', $label)
            ->where('sd.profesor_empresa_id', $profesorEmpresaId)
            ->exists();
    }

    /**
     * Misma lógica que pr_validar_sesion_docente:
     * - solape con sesión no cancelada del mismo profesor_id (todas sus vinculaciones)
     * - fecha dentro de una ausencia del profesor
     */
    private function hayConflicto(int $profesorId, string $fecha, string $ini, string $fin): bool
    {
        $solape = DB::table('sesiones as s')
            ->join('sesion_docente as sd', 'sd.sesion_id', '=', 's.id')
            ->join('profesor_empresa as pe', 'pe.id', '=', 'sd.profesor_empresa_id')
            ->where('pe.profesor_id', $profesorId)
            ->where('s.fecha', $fecha)
            ->where('s.estado', '<>', 'cancelada')
            ->where('s.hora_inicio', '<', $fin)
            ->where('s.hora_fin', '>', $ini)
            ->exists();

        if ($solape) {
            return true;
        }

        return DB::table('ausencias_profesores')
            ->where('profesor_id', $profesorId)
            ->where('fecha_inicio', '<=', $fecha)
            ->where('fecha_fin', '>=', $fecha)
            ->exists();
    }

    private function seedAusenciaCarlos(): void
    {
        $carlos = $this->vinculacionPorDni('10000002B');
        if (! $carlos) {
            return;
        }

        $profesorId = (int) $carlos->profesor_id;
        $base = Carbon::today();

        // Busca un día reciente SIN sesión de Carlos y registra ahí la ausencia.
        for ($atras = 1; $atras <= 13; $atras++) {
            $fecha = $base->copy()->subDays($atras)->toDateString();

            $tieneSesion = DB::table('sesiones as s')
                ->join('sesion_docente as sd', 'sd.sesion_id', '=', 's.id')
                ->join('profesor_empresa as pe', 'pe.id', '=', 'sd.profesor_empresa_id')
                ->where('pe.profesor_id', $profesorId)
                ->where('s.fecha', $fecha)
                ->where('s.estado', '<>', 'cancelada')
                ->exists();

            if ($tieneSesion) {
                continue;
            }

            $existe = DB::table('ausencias_profesores')
                ->where('profesor_id', $profesorId)
                ->where('fecha_inicio', $fecha)
                ->where('fecha_fin', $fecha)
                ->where('observaciones', 'Ausencia demo extra Carlos')
                ->exists();

            if (! $existe) {
                DB::table('ausencias_profesores')->insert([
                    'profesor_id' => $profesorId,
                    'motivo_ausencia_id' => 3, // asuntos personales
                    'fecha_inicio' => $fecha,
                    'fecha_fin' => $fecha,
                    'observaciones' => 'Ausencia demo extra Carlos',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return;
        }
    }

    private function vinculacionPorDni(string $dni): ?ProfesorEmpresa
    {
        return ProfesorEmpresa::query()
            ->whereHas('profesor.persona', fn ($q) => $q->where('numero_documento', $dni))
            ->where('empresa_id', 1)
            ->first();
    }
}
