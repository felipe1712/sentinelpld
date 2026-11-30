<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AtestiaHallazgo extends Model
{
    use HasTenant, HasUuids;

    protected $table = 'atestia_hallazgos';

    protected $fillable = [
        'tenant_id', 'notaria_id', 'origen', 'periodo', 'obligacion_ref',
        'calificacion', 'recomendacion_texto', 'descripcion', 'evidencia_ref',
        'estado', 'hallazgo_previo_id',
    ];

    public function acciones(): HasMany
    {
        return $this->hasMany(AtestiaAccionCorrectiva::class, 'hallazgo_id');
    }

    public function proyeccionMulta(): HasOne
    {
        return $this->hasOne(AtestiaProyeccionMulta::class, 'hallazgo_id');
    }

    public function hallazgoPrevio(): BelongsTo
    {
        return $this->belongsTo(self::class, 'hallazgo_previo_id');
    }
}
