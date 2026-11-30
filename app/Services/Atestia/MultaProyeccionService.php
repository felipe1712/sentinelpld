<?php

namespace App\Services\Atestia;

use App\Models\AtestiaHallazgo;
use App\Models\AtestiaParametro;
use App\Models\AtestiaProyeccionMulta;

class MultaProyeccionService
{
    /**
     * Calcula y registra la proyección económica de multa por hallazgo
     * usando parámetros versionados (LFPIORPI Arts. 53, 54, 55 y 60).
     * Estimación informativa, no opinión legal.
     */
    public function calculateForHallazgo(
        AtestiaHallazgo $hallazgo,
        string $supuestoKey = 'art53_i_iv',
        float $valorActoCuantificable = 0.0
    ): AtestiaProyeccionMulta {
        $uma = (float) AtestiaParametro::getValor('uma_diaria_mxn', 117.31);
        $rangos = (array) AtestiaParametro::getValor('multas_lfpiorpi_json', [
            'art53_i_iv'   => ['min_uma' => 200, 'max_uma' => 2000, 'fuente' => 'LFPIORPI Art. 54 fr. I'],
            'art53_v'      => ['min_uma' => 2000, 'max_uma' => 10000, 'fuente' => 'LFPIORPI Art. 54 fr. II'],
            'art53_vi_vii' => ['min_uma' => 10000, 'max_uma' => 65000, 'pct_min' => 10, 'pct_max' => 100, 'fuente' => 'LFPIORPI Art. 54 fr. III'],
        ]);

        $rango = $rangos[$supuestoKey] ?? $rangos['art53_i_iv'];
        $minMxn = round(($rango['min_uma'] ?? 200) * $uma, 2);
        $maxMxn = round(($rango['max_uma'] ?? 2000) * $uma, 2);
        $base = "UMA \${$uma} × [{$rango['min_uma']}–{$rango['max_uma']} UMA]";

        if ($supuestoKey === 'art53_vi_vii' && $valorActoCuantificable > 0) {
            $pctMin = round($valorActoCuantificable * (($rango['pct_min'] ?? 10) / 100), 2);
            $pctMax = round($valorActoCuantificable * (($rango['pct_max'] ?? 100) / 100), 2);
            $minMxn = max($minMxn, $pctMin);
            $maxMxn = max($maxMxn, $pctMax);
            $base .= " vs 10%–100% del valor del acto (el que resulte mayor)";
        }

        return AtestiaProyeccionMulta::updateOrCreate(
            ['hallazgo_id' => $hallazgo->id],
            [
                'tenant_id'              => $hallazgo->tenant_id,
                'supuesto_normativo_ref' => $supuestoKey,
                'rango_min'              => $minMxn,
                'rango_max'              => $maxMxn,
                'base_calculo'           => $base,
                'parametro_ver'          => '2026-11-30',
                'nota'                   => 'Estimación informativa, no opinión legal. Posible reducción hasta 50% o condonación única por corrección espontánea (Art. 55); reincidencia en 2 años agrava sanción (Art. 60).',
            ]
        );
    }
}
