<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CondicionesEconomicas extends Model
{
    protected $table = 'condiciones_economicas';

    protected $fillable = [
        'profesor_empresa_id',
        'modalidad_retributiva_id',
        'fecha_inicio',
        'fecha_fin',
        'activo',
        'precio_hora_presencial',
        'precio_hora_virtual',
        'importe_fijo_mensual',
        'salario_bruto_anual',
        'numero_pagas',
        'mes_paga_extra_1',
        'mes_paga_extra_2',
        'importe_curso_cerrado',
        'curso_id',
        'grupo_id',
        'prorratear_curso',
        'observaciones',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'activo' => 'boolean',
            'prorratear_curso' => 'boolean',
            'precio_hora_presencial' => 'decimal:2',
            'precio_hora_virtual' => 'decimal:2',
            'importe_fijo_mensual' => 'decimal:2',
            'salario_bruto_anual' => 'decimal:2',
            'importe_curso_cerrado' => 'decimal:2',
        ];
    }

    public function vinculacion(): BelongsTo
    {
        return $this->belongsTo(ProfesorEmpresa::class, 'profesor_empresa_id');
    }

    public function modalidad(): BelongsTo
    {
        return $this->belongsTo(ModalidadesRetributivas::class, 'modalidad_retributiva_id');
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Cursos::class, 'curso_id');
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupos::class, 'grupo_id');
    }
}
