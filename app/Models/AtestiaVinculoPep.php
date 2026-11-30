<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtestiaVinculoPep extends Model
{
    use HasTenant, HasUuids;

    protected $table = 'atestia_vinculos_pep';

    protected $fillable = [
        'tenant_id', 'cliente_id', 'pep_id', 'tipo', 'grado_parentesco',
        'base_patrimonial', 'evidencia_ref', 'declarado_por', 'analisis_texto',
        'estado', 'vigente_desde', 'revisado_en',
    ];

    protected $casts = [
        'vigente_desde' => 'date',
        'revisado_en'   => 'datetime',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(AtestiaCliente::class, 'cliente_id');
    }

    public function pep(): BelongsTo
    {
        return $this->belongsTo(AtestiaPep::class, 'pep_id');
    }
}
