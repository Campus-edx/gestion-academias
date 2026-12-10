<?php

namespace App\Models\Liquidaciones;

use App\Models\CondicionesEconomicas;
use App\Models\ModalidadesRetributivas;
use App\Models\ProfesorEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiquidacionProfesor extends Model
{
    protected $table = 'liquidaciones_profesor';

    protected $fillable = [
        'profesor_empresa_id',
        'condicion_economica_id',
        'modalidad_retributiva_id',
        'periodo_inicio',
        'periodo_fin',
        'anyo',
        'mes',
        'precio_hora',
        'iva_porcentaje',
        'irpf_porcentaje',
        'horas_presenciales',
        'horas_virtuales',
        'horas_totales',
        'importe_bruto',
        'iva_importe',
        'irpf_importe',
        'importe_neto',
        'estado',
        'fecha_generacion',
        'numero_factura_profesor',
        'fecha_pago',
        'profesor_aprobado_at',
        'profesor_aprobado_por',
        'aprobacion_profesor_metodo',
        'observaciones_profesor',
        'cuentas_aprobado_at',
        'cuentas_aprobado_por',
        'motivo_rechazo',
        'observaciones',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'periodo_inicio' => 'date',
            'periodo_fin' => 'date',
            'fecha_pago' => 'date',
            'fecha_generacion' => 'datetime',
            'profesor_aprobado_at' => 'datetime',
            'cuentas_aprobado_at' => 'datetime',
        ];
    }

    public function vinculacion(): BelongsTo
    {
        return $this->belongsTo(ProfesorEmpresa::class, 'profesor_empresa_id');
    }

    public function condicion(): BelongsTo
    {
        return $this->belongsTo(CondicionesEconomicas::class, 'condicion_economica_id');
    }

    public function modalidad(): BelongsTo
    {
        return $this->belongsTo(ModalidadesRetributivas::class, 'modalidad_retributiva_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(LiquidacionDetalleProfesor::class, 'liquidacion_profesor_id');
    }
}
