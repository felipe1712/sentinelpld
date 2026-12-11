<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AtestiaActividadVulnerable extends Model
{
    protected $table = 'atestia_actividades_vulnerables';

    protected $fillable = [
        'clave',
        'fraccion_ley',
        'nombre',
        'umbral_identificacion_tipo',
        'umbral_identificacion_umas',
        'umbral_aviso_tipo',
        'umbral_aviso_umas',
        'umbral_comision_umas',
        'permite_acumulacion',
        'canal_aviso',
        'aplica_art32_efectivo',
        'art32_umbral_umas',
        'subactos_json',
        'tooltips_json',
        'notas_normativas',
        'estatus_fuente',
        'activo',
    ];

    protected $casts = [
        'umbral_identificacion_umas' => 'decimal:2',
        'umbral_aviso_umas'          => 'decimal:2',
        'umbral_comision_umas'       => 'decimal:2',
        'permite_acumulacion'        => 'boolean',
        'aplica_art32_efectivo'      => 'boolean',
        'art32_umbral_umas'          => 'decimal:2',
        'subactos_json'              => 'array',
        'tooltips_json'              => 'array',
        'activo'                     => 'boolean',
    ];

    public static function findByClave(?string $clave): ?self
    {
        if (! $clave) {
            return null;
        }

        return static::where('clave', $clave)->first();
    }
}
