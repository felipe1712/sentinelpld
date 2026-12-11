<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AtestiaSatFormatoCampo extends Model
{
    protected $table = 'atestia_sat_formato_campos';

    protected $fillable = [
        'actividad_clave',
        'sat_clave',
        'formato_nombre',
        'archivo_origen',
        'hoja',
        'orden',
        'campo_key',
        'etiqueta',
        'tipo',
        'tooltip',
    ];
}
