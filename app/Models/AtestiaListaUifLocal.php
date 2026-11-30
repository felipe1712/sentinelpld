<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Model;

class AtestiaListaUifLocal extends Model
{
    use HasTenant;

    protected $table = 'atestia_lista_uif_local';

    protected $fillable = [
        'tenant_id', 'nombre_normalizado', 'rfc_bindex', 'curp_bindex',
        'registro_cifrado', 'fuente_oficio', 'cargado_por', 'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];
}
