<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AtestiaPep extends Model
{
    use HasTenant, HasUuids;

    protected $table = 'atestia_peps';

    protected $fillable = [
        'tenant_id', 'cliente_id', 'persona_relacionada_id', 'nombre_completo',
        'ambito', 'cargo', 'fecha_inicio', 'fecha_fin', 'fuente', 'fecha_consulta',
    ];

    protected $casts = [
        'fecha_inicio'   => 'date',
        'fecha_fin'      => 'date',
        'fecha_consulta' => 'date',
    ];

    public function vinculos(): HasMany
    {
        return $this->hasMany(AtestiaVinculoPep::class, 'pep_id');
    }
}
