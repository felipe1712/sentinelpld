<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtestiaAccionCorrectiva extends Model
{
    use HasTenant, HasUuids;

    protected $table = 'atestia_acciones_correctivas';

    protected $fillable = [
        'tenant_id', 'hallazgo_id', 'descripcion', 'responsable_id',
        'fecha_compromiso', 'estado', 'evidencia_cierre_ref',
        'reprogramaciones_json', 'verificada_por', 'verificada_en',
    ];

    protected $casts = [
        'fecha_compromiso'      => 'date',
        'reprogramaciones_json' => 'array',
        'verificada_en'         => 'datetime',
    ];

    public function hallazgo(): BelongsTo
    {
        return $this->belongsTo(AtestiaHallazgo::class, 'hallazgo_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }
}
