<?php

namespace App\Models;

use App\Traits\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AtestiaActo extends Model
{
    use HasTenant, HasUuids;

    protected $table = 'atestia_actos';

    protected $fillable = [
        'tenant_id', 'notaria_id', 'actividad_vulnerable_clave', 'apartado', 'tipo_inciso', 'subtipo', 'instrumento_no',
        'prioridad', 'tipo_alerta', 'descripcion_alerta', 'referencia_aviso',
        'persona_aviso_json', 'solicitante_material_json', 'datos_formato_json', 'xml_generado', 'xml_generado_en',
        'fecha_otorgamiento', 'fecha_protocolizacion', 'valor_precio', 'valor_catastral',
        'valor_comercial', 'monto_garantia', 'contribuciones_accesorios', 'monto_comision',
        'monto_computable_umbral', 'uma_valor_aplicado', 'valor_en_umas', 'requiere_identificacion', 'moneda',
        'excepcion_financiera', 'es_primera_venta', 'excepcion_art27_bis',
        'fe_publica_en_avaluo', 'estado', 'abstencion_motivo',
        'excepcion_firmada_por', 'excepcion_motivo', 'fecha_cierre', 'created_by',
    ];

    protected $casts = [
        'fecha_otorgamiento'        => 'date',
        'fecha_protocolizacion'     => 'date',
        'xml_generado_en'           => 'datetime',
        'fecha_cierre'              => 'datetime',
        'persona_aviso_json'        => 'array',
        'solicitante_material_json' => 'array',
        'datos_formato_json'        => 'array',
        'valor_precio'              => 'decimal:2',
        'valor_catastral'           => 'decimal:2',
        'valor_comercial'           => 'decimal:2',
        'monto_garantia'            => 'decimal:2',
        'contribuciones_accesorios' => 'decimal:2',
        'monto_comision'            => 'decimal:2',
        'monto_computable_umbral'   => 'decimal:2',
        'uma_valor_aplicado'        => 'decimal:4',
        'valor_en_umas'             => 'decimal:2',
        'requiere_identificacion'   => 'boolean',
        'excepcion_financiera'      => 'boolean',
        'es_primera_venta'          => 'boolean',
        'excepcion_art27_bis'       => 'boolean',
        'fe_publica_en_avaluo'      => 'boolean',
    ];

    public function partes(): HasMany
    {
        return $this->hasMany(AtestiaActoParte::class, 'acto_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(AtestiaPago::class, 'acto_id');
    }
}
