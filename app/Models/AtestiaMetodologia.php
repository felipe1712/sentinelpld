<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AtestiaMetodologia extends Model
{
    use HasTenant, HasUuids;

    protected $table = 'atestia_metodologias';

    protected $fillable = [
        'tenant_id', 'notaria_id', 'version', 'estado',
        'element_weights_json', 'aprobado_por', 'aprobado_en', 'notas_cambio',
    ];

    protected $casts = [
        'element_weights_json' => 'array',
        'aprobado_en'          => 'datetime',
    ];

    public function indicadores(): HasMany
    {
        return $this->hasMany(AtestiaIndicadorDef::class, 'metodologia_id');
    }

    public function mitigantes(): HasMany
    {
        return $this->hasMany(AtestiaMitiganteDef::class, 'metodologia_id');
    }
}
