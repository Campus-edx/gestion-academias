<?php

namespace Database\Seeders;

use App\Models\CondicionesEconomicas;
use App\Models\ModalidadesRetributivas;
use App\Models\Personas;
use App\Models\ProfesorEmpresa;
use App\Models\Profesores;
use App\Models\TiposVinculacion;
use App\Models\Usuarios;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LiquidacionesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $hoy = now()->toDateString();
        $autonomo = TiposVinculacion::where('codigo', 'AUTONOMO')->firstOrFail();
        $asalariado = TiposVinculacion::where('codigo', 'ASALARIADO')->firstOrFail();

        $profes = [
            // nombre, apellidos, dni, nacimiento, email, centro, tipo_vinculacion, precio_hora_ref, irpf, modalidad, campos condicion
            ['Laura',  'Méndez Ruiz', '10000001A', '1990-05-12', 'laura.profesor@demo.local',  1, 'autonomo',  $autonomo->id,  22.00, 15.00, 'HORA_SIMPLE',       ['precio_hora_presencial' => 22.00]],
            ['Carlos', 'Ortega Gil',   '10000002B', '1985-03-20', 'carlos.profesor@demo.local', 3, 'autonomo',  $autonomo->id,  25.00, 15.00, 'HORA_DIFERENCIADA', ['precio_hora_presencial' => 25.00, 'precio_hora_virtual' => 20.00]],
            ['Marta',  'Solís Vega',   '10000003C', '1988-11-02', 'marta.profesor@demo.local',  1, 'autonomo',  $autonomo->id,  null,  15.00, 'FIJO_MENSUAL',      ['importe_fijo_mensual' => 1800.00]],
            ['Javier', 'Ruiz Pardo',   '10000004D', '1982-07-15', 'javier.profesor@demo.local', 1, 'autonomo',  $autonomo->id,  null,  15.00, 'BRUTO_ANUAL',       ['salario_bruto_anual' => 30000.00, 'numero_pagas' => 14, 'mes_paga_extra_1' => 6, 'mes_paga_extra_2' => 12]],
            ['Pablo',  'Vega Soto',    '10000005E', '1979-01-30', 'pablo.profesor@demo.local',  1, 'autonomo',  $autonomo->id,  null,  15.00, 'BRUTO_ANUAL',       ['salario_bruto_anual' => 24000.00, 'numero_pagas' => 12]],
            ['Elena',  'Mora Díaz',    '10000006F', '1992-09-09', 'elena.profesor@demo.local',  1, 'autonomo',  $autonomo->id,  null,   7.00, 'CURSO_CERRADO',     ['importe_curso_cerrado' => 1500.00, 'grupo_id' => 3, 'curso_id' => 1, 'prorratear_curso' => false]],
            ['Sergio', 'Luna Rey',     '10000007G', '1987-04-18', 'sergio.profesor@demo.local', 1, 'autonomo',  $autonomo->id,  null,  15.00, 'CURSO_CERRADO',     ['importe_curso_cerrado' => 1200.00, 'grupo_id' => 1, 'curso_id' => 1, 'prorratear_curso' => true]],
            ['Ana',    'Beltrán Gil',  '10000008H', '1991-02-14', 'ana.profesor@demo.local',    1, 'empleado',  $asalariado->id, 18.00, 15.00, 'HORA_SIMPLE',      ['precio_hora_presencial' => 18.00]],
        ];

        foreach ($profes as [$nombre, $apellidos, $dni, $nac, $email, $centroId, $tipoVinc, $tipoVincId, $precioHora, $irpf, $modalidadCodigo, $campos]) {
            $persona = Personas::updateOrCreate(
                ['tipo_documento' => 'dni', 'numero_documento' => $dni],
                ['nombre' => $nombre, 'apellidos' => $apellidos, 'fecha_nacimiento' => $nac, 'correo_electronico' => $email]
            );

            $profesor = Profesores::updateOrCreate(
                ['persona_id' => $persona->id],
                ['especialidad' => 'Formación', 'activo' => 1]
            );

            $usuario = Usuarios::updateOrCreate(
                ['correo_electronico' => $email],
                [
                    'empresa_id' => 1,
                    'persona_id' => $persona->id,
                    'nombre' => "$nombre $apellidos",
                    'contrasena' => 'Profesor1234!', // el cast "hashed" del modelo lo cifra
                    'activo' => 1,
                ]
            );

            DB::table('usuario_rol')->updateOrInsert(
                ['usuario_id' => $usuario->id, 'rol_id' => 5, 'centro_id' => $centroId],
                ['fecha_inicio' => $hoy, 'fecha_fin' => null, 'updated_at' => now(), 'created_at' => now()]
            );

            $vinculacion = ProfesorEmpresa::updateOrCreate(
                ['profesor_id' => $profesor->id, 'empresa_id' => 1, 'fecha_inicio' => '2026-01-01'],
                [
                    'tipo_vinculacion' => $tipoVinc,
                    'tipo_vinculacion_id' => $tipoVincId,
                    'precio_hora' => $precioHora,
                    'irpf_porcentaje' => $irpf,
                    'fecha_fin' => null,
                ]
            );

            $modalidad = ModalidadesRetributivas::where('codigo', $modalidadCodigo)->firstOrFail();

            CondicionesEconomicas::updateOrCreate(
                ['profesor_empresa_id' => $vinculacion->id, 'fecha_inicio' => '2026-01-01'],
                array_merge([
                    'modalidad_retributiva_id' => $modalidad->id,
                    'fecha_fin' => null,
                    'activo' => 1,
                ], $campos)
            );
        }

        $this->seedCuentas($hoy);
        $this->seedSesionesDemo();
    }

    private function seedCuentas(string $hoy): void
    {
        $cuentas = [
            ['cuentas@demo.local', 'Responsable Cuentas Horizonte', 1],
            ['cuentas.submarina@demo.local', 'Responsable Cuentas Submarina', 3],
        ];

        foreach ($cuentas as [$email, $nombre, $empresaId]) {
            $usuario = Usuarios::updateOrCreate(
                ['correo_electronico' => $email],
                [
                    'empresa_id' => $empresaId,
                    'persona_id' => null,
                    'nombre' => $nombre,
                    'contrasena' => 'Cuentas1234!',
                    'activo' => 1,
                ]
            );

            DB::table('usuario_rol')->updateOrInsert(
                ['usuario_id' => $usuario->id, 'rol_id' => 2, 'centro_id' => null],
                ['fecha_inicio' => $hoy, 'fecha_fin' => null, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    private function seedSesionesDemo(): void
    {
        $laura = ProfesorEmpresa::query()
            ->whereHas('profesor.persona', fn ($q) => $q->where('numero_documento', '10000001A'))
            ->where('empresa_id', 1)->first();

        $carlos = ProfesorEmpresa::query()
            ->whereHas('profesor.persona', fn ($q) => $q->where('numero_documento', '10000002B'))
            ->where('empresa_id', 1)->first();

        if (! $laura || ! $carlos) {
            $this->command?->warn('No se han encontrado las vinculaciones de Laura/Carlos. Se omiten sesiones demo.');
            return;
        }

        $base = Carbon::today();

        $sesiones = [
            // [vinculacion_id, fecha, hora_inicio, hora_fin, modalidad, enlace, estado]
            [$laura->id,  $base->copy()->subDays(8)->toDateString(), '16:00:00', '18:00:00', 'presencial', null, 'impartida'],
            [$laura->id,  $base->copy()->subDays(6)->toDateString(), '16:00:00', '17:30:00', 'online',     'https://meet.demo.test/laura', 'impartida'],
            [$laura->id,  $base->toDateString(),                     '16:00:00', '18:00:00', 'presencial', null, 'impartida'],
            [$laura->id,  $base->copy()->addDays(6)->toDateString(), '16:00:00', '18:00:00', 'presencial', null, 'programada'], // futura: no debe entrar
            [$laura->id,  $base->copy()->subDays(4)->toDateString(), '16:00:00', '18:00:00', 'presencial', null, 'cancelada'],  // cancelada: no debe entrar

            [$carlos->id, $base->copy()->subDays(7)->toDateString(), '10:00:00', '12:00:00', 'online',     'https://meet.demo.test/carlos', 'impartida'],
            [$carlos->id, $base->copy()->subDays(5)->toDateString(), '10:00:00', '12:00:00', 'presencial', null, 'impartida'],
        ];

        foreach ($sesiones as [$vinculacionId, $fecha, $ini, $fin, $modalidad, $enlace, $estado]) {
            $existe = DB::table('sesiones')
                ->join('sesion_docente', 'sesion_docente.sesion_id', '=', 'sesiones.id')
                ->where('sesion_docente.profesor_empresa_id', $vinculacionId)
                ->where('sesiones.fecha', $fecha)
                ->where('sesiones.hora_inicio', $ini)
                ->exists();

            if ($existe) {
                continue;
            }

            $sesionId = DB::table('sesiones')->insertGetId([
                'fecha' => $fecha,
                'hora_inicio' => $ini,
                'hora_fin' => $fin,
                'modalidad' => $modalidad,
                'enlace' => $enlace,
                'estado' => $estado,
                'observaciones' => 'Sesión demo liquidaciones',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('sesion_grupo')->insert([
                'sesion_id' => $sesionId,
                'grupo_id' => 1,
                'curso_modulo_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('sesion_docente')->insert([
                'sesion_id' => $sesionId,
                'profesor_empresa_id' => $vinculacionId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Ausencia de Laura el día de su sesión online (hoy - 6 días)
        $profesorIdLaura = DB::table('profesor_empresa')->where('id', $laura->id)->value('profesor_id');
        $fechaAusencia = Carbon::today()->subDays(6)->toDateString();

        $yaExiste = DB::table('ausencias_profesores')
            ->where('profesor_id', $profesorIdLaura)
            ->where('fecha_inicio', $fechaAusencia)
            ->where('fecha_fin', $fechaAusencia)
            ->exists();

        if (! $yaExiste) {
            DB::table('ausencias_profesores')->insert([
                'profesor_id' => $profesorIdLaura,
                'motivo_ausencia_id' => 1, // vacaciones
                'fecha_inicio' => $fechaAusencia,
                'fecha_fin' => $fechaAusencia,
                'observaciones' => 'Ausencia demo para probar incidencia',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
