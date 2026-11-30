<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtestiaMitiganteDef extends Model
{
    use HasTenant;

    protected $table = 'atestia_mitigantes_def';

    protected $fillable = [
        'tenant_id', 'metodologia_id', 'elemento', 'nombre', 'efecto_max',
        'criterio_eficacia', 'evidencia_requerida', 'justificacion',
        'aprobado_por', 'aprobado_en',
    ];

    protected $casts = [
        'efecto_max'  => 'decimal:2',
        'aprobado_en' => 'datetime',
    ];

    public function metodologia(): BelongsTo
    {
        return $this->belongsTo(AtestiaMetodologia::class, 'metodologia_id');
    }
}
