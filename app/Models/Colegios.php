<?php

// Dirección del archivo dentro del proyecto: carpeta app/Models.
// OJO: va en app/Models (sin subcarpeta) porque los modelos de contactos de Jerónimo
// (EntidadesCorreos, EntidadesDirecciones, EntidadesTelefonos) ya lo usan como App\Models\Colegios.
namespace App\Models;

use App\Models\Geografias\Municipios;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// NUEVO (SCRUM-514, subtarea SCRUM-575): modelo Colegios, tabla "colegios".
// Catálogo de colegios a los que van los alumnos (nombre + municipio). Es común a todas las empresas.
// No se borran: el que ya no se usa se desactiva (deja de salir en el desplegable).
class Colegios extends Model
{
    protected $table = 'colegios';

    protected $fillable = [
        'nombre',
        'municipio_id',
        'activo',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    // Municipio del colegio (puede no tenerlo).
    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipios::class, 'municipio_id');
    }

    // Alumnos que han ido o van a este colegio (uno por curso académico).
    public function alumnosPorCurso(): HasMany
    {
        return $this->hasMany(AlumnoColegio::class, 'colegio_id');
    }

    // "Colegio San José (Getafe)": para desplegables y listados.
    public function nombreConMunicipio(): string
    {
        return $this->municipio ? $this->nombre . ' (' . $this->municipio->nombre . ')' : $this->nombre;
    }
}