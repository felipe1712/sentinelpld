<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AtestiaEsquemaAnexo extends Model
{
    protected $table = 'atestia_esquemas_anexo';

    protected $fillable = [
        'codigo',
        'nombre',
        'version',
        'vigente_desde',
        'vigente_hasta',
        'esquema_json',
        'activo',
    ];

    protected $casts = [
        'vigente_desde' => 'date',
        'vigente_hasta' => 'date',
        'esquema_json'  => 'array',
        'activo'        => 'boolean',
    ];

    public static function getVigente(string $codigo): ?self
    {
        return static::where('codigo', $codigo)
            ->where('activo', true)
            ->whereNull('vigente_hasta')
            ->orderByDesc('vigente_desde')
            ->first();
    }
}
