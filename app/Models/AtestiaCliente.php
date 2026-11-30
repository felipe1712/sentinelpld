<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AtestiaCliente extends Model
{
    use HasTenant, HasUuids;

    protected $table = 'atestia_clientes';

    protected $fillable = [
        'tenant_id', 'notaria_id', 'tipo', 'nombre_razon_social',
        'rfc_cifrado', 'rfc_bindex', 'curp_cifrado',
        'tipo_identificacion', 'identificacion_numero', 'datos_json',
        'esquema_anexo_ver', 'esquema_anexo_codigo', 'version',
        'vigente_desde', 'vigente_hasta', 'comprobante_domicilio_fecha',
        'expediente_completo', 'bc_firma_metodo', 'bc_firma_fecha',
        'relacion_negocios', 'revision_anual_vence_en', 'created_by',
    ];

    protected $casts = [
        'datos_json'                  => 'array',
        'vigente_desde'               => 'datetime',
        'vigente_hasta'               => 'datetime',
        'comprobante_domicilio_fecha' => 'date',
        'expediente_completo'         => 'boolean',
        'bc_firma_fecha'              => 'date',
        'relacion_negocios'           => 'boolean',
        'revision_anual_vence_en'     => 'date',
    ];

    public function personasRelacionadas(): HasMany
    {
        return $this->hasMany(AtestiaPersonaRelacionada::class, 'cliente_id');
    }

    public function gradosRiesgo(): HasMany
    {
        return $this->hasMany(AtestiaGradoRiesgo::class, 'cliente_id');
    }

    public function ultimoGradoRiesgo()
    {
        return $this->hasOne(AtestiaGradoRiesgo::class, 'cliente_id')->latestOfMany('calculado_en');
    }

    public function vinculosPep(): HasMany
    {
        return $this->hasMany(AtestiaVinculoPep::class, 'cliente_id');
    }
}
