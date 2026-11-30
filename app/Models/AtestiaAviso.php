<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AtestiaAviso extends Model
{
    use HasTenant, HasUuids;

    protected $table = 'atestia_avisos';

    protected $fillable = [
        'tenant_id', 'notaria_id', 'acto_ids', 'tipo', 'canal', 'fecha_limite',
        'estado', 'es_modificatorio', 'aviso_original_id', 'folio_modificacion',
        'descripcion_modificacion', 'modificatorio_emitido',
        'paquete_cifrado', 'acuse_folio', 'acuse_cifrado', 'presentado_en',
    ];

    protected $casts = [
        'acto_ids'              => 'array',
        'fecha_limite'          => 'date',
        'presentado_en'         => 'datetime',
        'es_modificatorio'      => 'boolean',
        'modificatorio_emitido' => 'boolean',
    ];
}
