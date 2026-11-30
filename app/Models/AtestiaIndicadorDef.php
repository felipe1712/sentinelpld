<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtestiaIndicadorDef extends Model
{
    use HasTenant;

    protected $table = 'atestia_indicadores_def';

    protected $fillable = [
        'tenant_id', 'metodologia_id', 'elemento', 'clave', 'nombre',
        'etiqueta', 'escala_0_3_json', 'criterio_valoracion', 'peso',
        'justificacion_peso', 'fuente_dato', 'aprobado_por', 'aprobado_en', 'vigente_desde',
    ];

    protected $casts = [
        'escala_0_3_json' => 'array',
        'peso'            => 'decimal:2',
        'aprobado_en'     => 'datetime',
        'vigente_desde'   => 'date',
    ];

    public function metodologia(): BelongsTo
    {
        return $this->belongsTo(AtestiaMetodologia::class, 'metodologia_id');
    }
}
