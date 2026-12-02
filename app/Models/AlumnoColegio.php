<?php

// Dirección del archivo dentro del proyecto: carpeta app/Models (junto a TutorAlumno, que es parecido).
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// NUEVO (SCRUM-514, subtarea SCRUM-576): modelo AlumnoColegio, tabla "alumno_colegio".
// Una fila = en qué colegio y en qué nivel estaba un alumno UN curso académico.
// Todas sus filas juntas son su HISTORIAL ACADÉMICO (SCRUM-578).
// La base de datos solo deja UNA fila por alumno y curso académico (UNIQUE alumno_id + curso_academico).
class AlumnoColegio extends Model
{
    protected $table = 'alumno_colegio';

    protected $fillable = [
        'alumno_id',
        'colegio_id',
        'nivel_id',          // Opcional: 1º Primaria, 2º ESO... (tabla niveles).
        'curso_academico',   // Siempre "AAAA-AAAA", por ejemplo "2025-2026".
        'persona_id_created',
        'persona_id_updated',
    ];

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumnos::class, 'alumno_id');
    }

    public function colegio(): BelongsTo
    {
        return $this->belongsTo(Colegios::class, 'colegio_id');
    }

    public function nivel(): BelongsTo
    {
        return $this->belongsTo(Niveles::class, 'nivel_id');
    }

    // El curso académico de HOY: de septiembre a diciembre es "este año-el siguiente";
    // de enero a agosto, "el anterior-este año". Ej.: en diciembre de 2026 → "2026-2027".
    public static function cursoActual(): string
    {
        $anio = (int) now()->format('Y');
        $inicio = (int) now()->format('n') >= 9 ? $anio : $anio - 1;

        return $inicio . '-' . ($inicio + 1);
    }
}
