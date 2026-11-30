<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtestiaProyeccionMulta extends Model
{
    use HasTenant, HasUuids;

    protected $table = 'atestia_proyecciones_multas';

    protected $fillable = [
        'tenant_id', 'hallazgo_id', 'supuesto_normativo_ref',
        'rango_min', 'rango_max', 'base_calculo', 'parametro_ver', 'nota',
    ];

    protected $casts = [
        'rango_min' => 'decimal:2',
        'rango_max' => 'decimal:2',
    ];

    public function hallazgo(): BelongsTo
    {
        return $this->belongsTo(AtestiaHallazgo::class, 'hallazgo_id');
    }
}
