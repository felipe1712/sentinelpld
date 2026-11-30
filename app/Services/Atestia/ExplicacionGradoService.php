<?php

namespace App\Services\Atestia;

use App\Models\AtestiaCliente;
use App\Models\AtestiaGradoRiesgo;

class ExplicacionGradoService
{
    public function buildPayload(AtestiaCliente $cliente, AtestiaGradoRiesgo $grado): array
    {
        return [
            'cliente_id'        => $cliente->id,
            'nombre'            => $cliente->nombre_razon_social,
            'tipo'              => $cliente->tipo,
            'grado_id'          => $grado->id,
            'valor'             => $grado->valor,
            'puntaje'           => (float) $grado->puntaje,
            'regla_forzada'     => $grado->regla_forzada,
            'metodologia_ver'   => $grado->metodologia_ver,
            'disparado_por'     => $grado->disparado_por,
            'calculado_en'      => $grado->calculado_en?->toIso8601String(),
            'inherentes'        => $grado->inherentes_json,
            'mitigantes'        => $grado->mitigantes_json,
            'residuales'        => $grado->residuales_json,
            'factores_detalle'  => $grado->factores_json,
        ];
    }
}
