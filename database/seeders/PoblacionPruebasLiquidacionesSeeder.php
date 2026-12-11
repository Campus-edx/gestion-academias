<?php

namespace Database\Seeders;

use App\Models\ProfesorEmpresa;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PoblacionPruebasLiquidacionesSeeder extends Seeder
{
  public function run(): void
  {
    $this->seedHorariosCentro();
    $this->seedEspacios();
    $this->seedSesiones();
  }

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

  private function seedEspacios(): void
  {
    $espacios = [
      // centro_id, tipo_codigo, nombre, ubicacion, capacidad, superficie_m2, reservable, requiere_aprobacion
      [1, 'aula',         'Aula 101',            'Planta 1', 20, 35.00, 1, 0],
      [1, 'aula',         'Aula 102',            'Planta 1', 12, 24.00, 1, 0],
      [1, 'informatica',  'Sala Informática',    'Planta 2', 15, 40.00, 1, 1],
      [1, 'salon_actos',  'Salón de Actos',      'Planta baja', 60, 120.00, 1, 1],
      [3, 'aula',         'Aula Norte A',        'Planta 1', 10, 20.00, 1, 0],
      [3, 'aula',         'Aula Norte B',        'Planta 1',  8, 18.00, 1, 0],
      [5, 'taller',       'Laboratorio Submarino', 'Planta -1', 16, 55.00, 1, 1],
      [5, 'aula',         'Aula Marina',         'Planta 0', 20, 38.00, 1, 0],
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

  private function seedSesiones(): void
  {
    $laura   = $this->vinculacionPorDni('10000001A'); // hora simple
    $carlos  = $this->vinculacionPorDni('10000002B'); // hora diferenciada
    $marta   = $this->vinculacionPorDni('10000003C'); // fijo mensual
    $javier  = $this->vinculacionPorDni('10000004D'); // bruto anual 14
    $pablo   = $this->vinculacionPorDni('10000005E'); // bruto anual 12
    $elena   = $this->vinculacionPorDni('10000006F'); // curso cerrado sin prorrateo
    $sergio  = $this->vinculacionPorDni('10000007G'); // curso cerrado prorrateado
    $ana     = $this->vinculacionPorDni('10000008H'); // empleada (debe rechazarse al liquidar)

    $base = Carbon::today();
    $d = fn(int $dias) => $base->copy()->subDays($dias)->toDateString();

    // Todas con fecha <= hoy para que entren al generar el mes actual.
    // Formato: [vinculacion, fecha, ini, fin, modalidad, enlace, estado, grupo_id, curso_modulo_id, etiqueta]
    $sesiones = [
      // Laura (grupo 1, curso_modulo 1) - 6 sesiones = 10 h más
      [$laura,  $d(12), '09:00:00', '11:00:00', 'presencial', null, 'impartida', 1, 1, 'LAURA-01'],
      [$laura,  $d(11), '09:00:00', '10:30:00', 'online',     'https://meet.demo.test/laura-02', 'impartida', 1, 1, 'LAURA-02'],
      [$laura,  $d(10), '16:00:00', '18:00:00', 'presencial', null, 'impartida', 1, 1, 'LAURA-03'],
      [$laura,  $d(9),  '16:00:00', '17:00:00', 'online',     'https://meet.demo.test/laura-04', 'impartida', 1, 1, 'LAURA-04'],
      [$laura,  $d(3),  '10:00:00', '12:00:00', 'presencial', null, 'impartida', 1, 1, 'LAURA-05'],
      [$laura,  $d(1),  '10:00:00', '11:30:00', 'online',     'https://meet.demo.test/laura-06', 'impartida', 1, 1, 'LAURA-06'],
      // Laura cancelada (no debe entrar)
      [$laura,  $d(2),  '12:00:00', '13:00:00', 'presencial', null, 'cancelada', 1, 1, 'LAURA-CANCELADA'],

      // Carlos (grupo 3, curso_modulo 2) - 6 sesiones = 11 h
      [$carlos, $d(12), '10:00:00', '12:00:00', 'presencial', null, 'impartida', 3, 2, 'CARLOS-01'],
      [$carlos, $d(11), '10:00:00', '12:00:00', 'online',     'https://meet.demo.test/carlos-02', 'impartida', 3, 2, 'CARLOS-02'],
      [$carlos, $d(9),  '09:00:00', '11:00:00', 'presencial', null, 'impartida', 3, 2, 'CARLOS-03'],
      [$carlos, $d(8),  '09:00:00', '10:30:00', 'online',     'https://meet.demo.test/carlos-04', 'impartida', 3, 2, 'CARLOS-04'],
      [$carlos, $d(3),  '17:00:00', '19:00:00', 'presencial', null, 'impartida', 3, 2, 'CARLOS-05'],
      [$carlos, $d(1),  '17:00:00', '18:30:00', 'online',     'https://meet.demo.test/carlos-06', 'impartida', 3, 2, 'CARLOS-06'],
      // Carlos programada en pasado (entra porque no está cancelada y es <= hoy)
      [$carlos, $d(2),  '08:00:00', '09:00:00', 'presencial', null, 'programada', 3, 2, 'CARLOS-PROGRAMADA'],

      // Marta (fijo mensual, grupo 1) - 4 sesiones
      [$marta,  $d(12), '12:00:00', '14:00:00', 'presencial', null, 'impartida', 1, 1, 'MARTA-01'],
      [$marta,  $d(10), '12:00:00', '14:00:00', 'online',     'https://meet.demo.test/marta-02', 'impartida', 1, 1, 'MARTA-02'],
      [$marta,  $d(7),  '12:00:00', '13:30:00', 'presencial', null, 'impartida', 1, 1, 'MARTA-03'],
      [$marta,  $d(4),  '12:00:00', '13:30:00', 'presencial', null, 'impartida', 1, 1, 'MARTA-04'],

      // Javier (bruto anual 14, grupo 1) - 2 sesiones
      [$javier, $d(9),  '18:00:00', '20:00:00', 'presencial', null, 'impartida', 1, 2, 'JAVIER-01'],
      [$javier, $d(6),  '18:00:00', '19:00:00', 'online',     'https://meet.demo.test/javier-02', 'impartida', 1, 2, 'JAVIER-02'],

      // Pablo (bruto anual 12, grupo 1) - 2 sesiones
      [$pablo,  $d(9),  '08:00:00', '10:00:00', 'presencial', null, 'impartida', 1, 2, 'PABLO-01'],
      [$pablo,  $d(6),  '08:00:00', '09:00:00', 'presencial', null, 'impartida', 1, 2, 'PABLO-02'],

      // Sergio (curso cerrado prorrateado, grupo 1) - 4 sesiones
      [$sergio, $d(13), '15:00:00', '17:00:00', 'presencial', null, 'impartida', 1, 1, 'SERGIO-01'],
      [$sergio, $d(11), '15:00:00', '16:00:00', 'online',     'https://meet.demo.test/sergio-02', 'impartida', 1, 1, 'SERGIO-02'],
      [$sergio, $d(8),  '15:00:00', '17:00:00', 'presencial', null, 'impartida', 1, 1, 'SERGIO-03'],
      [$sergio, $d(5),  '15:00:00', '16:30:00', 'presencial', null, 'impartida', 1, 1, 'SERGIO-04'],

      // Elena (curso cerrado sin prorrateo, grupo 3) - 2 sesiones
      [$elena,  $d(10), '11:00:00', '13:00:00', 'presencial', null, 'impartida', 3, 2, 'ELENA-01'],
      [$elena,  $d(7),  '11:00:00', '12:00:00', 'online',     'https://meet.demo.test/elena-02', 'impartida', 3, 2, 'ELENA-02'],

      // Ana (empleada, grupo 1) - 2 sesiones (para ver que el parte se genera pero la liquidación debe rechazarse)
      [$ana,    $d(10), '09:00:00', '11:00:00', 'presencial', null, 'impartida', 1, 1, 'ANA-01'],
      [$ana,    $d(5),  '09:00:00', '10:00:00', 'online',     'https://meet.demo.test/ana-02', 'impartida', 1, 1, 'ANA-02'],
    ];

    foreach ($sesiones as [$vinculacion, $fecha, $ini, $fin, $modalidad, $enlace, $estado, $grupoId, $cursoModuloId, $etiqueta]) {
      if (! $vinculacion) {
        continue;
      }

      $observaciones = 'SEED-EXTRA: ' . $etiqueta;

      $sesionId = DB::table('sesiones')
        ->where('observaciones', $observaciones)
        ->where('fecha', $fecha)
        ->where('hora_inicio', $ini)
        ->value('id');

      if (! $sesionId) {
        $sesionId = DB::table('sesiones')->insertGetId([
          'fecha' => $fecha,
          'hora_inicio' => $ini,
          'hora_fin' => $fin,
          'modalidad' => $modalidad,
          'enlace' => $enlace,
          'estado' => $estado,
          'observaciones' => $observaciones,
          'created_at' => now(),
          'updated_at' => now(),
        ]);
      } else {
        DB::table('sesiones')->where('id', $sesionId)->update([
          'fecha' => $fecha,
          'hora_inicio' => $ini,
          'hora_fin' => $fin,
          'modalidad' => $modalidad,
          'enlace' => $enlace,
          'estado' => $estado,
          'updated_at' => now(),
        ]);
      }

      DB::table('sesion_grupo')->updateOrInsert(
        ['sesion_id' => $sesionId, 'grupo_id' => $grupoId],
        [
          'curso_modulo_id' => $cursoModuloId,
          'updated_at' => now(),
          'created_at' => now(),
        ]
      );

      DB::table('sesion_docente')->updateOrInsert(
        ['sesion_id' => $sesionId, 'profesor_empresa_id' => $vinculacion->id],
        [
          'updated_at' => now(),
          'created_at' => now(),
        ]
      );
    }

    $this->seedAusenciaCarlos();
  }

  private function seedAusenciaCarlos(): void
  {
    $carlos = $this->vinculacionPorDni('10000002B');
    if (! $carlos) {
      return;
    }

    $fecha = Carbon::today()->subDays(9)->toDateString(); // coincide con CARLOS-03

    $existe = DB::table('ausencias_profesores')
      ->where('profesor_id', $carlos->profesor_id)
      ->where('fecha_inicio', $fecha)
      ->where('fecha_fin', $fecha)
      ->where('observaciones', 'Ausencia demo extra Carlos')
      ->exists();

    if (! $existe) {
      DB::table('ausencias_profesores')->insert([
        'profesor_id' => $carlos->profesor_id,
        'motivo_ausencia_id' => 3, // asuntos personales
        'fecha_inicio' => $fecha,
        'fecha_fin' => $fecha,
        'observaciones' => 'Ausencia demo extra Carlos',
        'created_at' => now(),
        'updated_at' => now(),
      ]);
    }
  }

  private function vinculacionPorDni(string $dni): ?ProfesorEmpresa
  {
    return ProfesorEmpresa::query()
      ->whereHas('profesor.persona', fn($q) => $q->where('numero_documento', $dni))
      ->where('empresa_id', 1)
      ->first();
  }
}
