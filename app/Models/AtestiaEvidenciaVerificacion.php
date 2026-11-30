<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtestiaEvidenciaVerificacion extends Model
{
    use HasTenant, HasUuids;

    protected $table = 'atestia_evidencias_verificacion';

    protected $fillable = [
        'tenant_id', 'cliente_id', 'proveedor', 'reporte_id', 'version',
        'hash_prev', 'hash', 'resultado_json', 'inconsistencia_detectada', 'fecha_consulta',
    ];

    protected $casts = [
        'resultado_json'           => 'array',
        'inconsistencia_detectada' => 'boolean',
        'fecha_consulta'           => 'datetime',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(AtestiaCliente::class, 'cliente_id');
    }
}
