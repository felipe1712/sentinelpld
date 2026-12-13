<?php

namespace App\Services\Atestia;

use App\Models\AtestiaActo;
use App\Models\AtestiaActividadVulnerable;
use App\Models\AtestiaAlerta;
use App\Models\AtestiaNotaria;
use App\Models\AtestiaPago;
use App\Models\AtestiaParametro;
use Carbon\Carbon;

class CashMonitorService
{
    /**
     * Valida un pago contra las prohibiciones de efectivo (Art. 32) y
     * obligación de identificar forma de pago (Art. 33).
     */
    public function validatePago(AtestiaActo $acto, AtestiaPago $pago): array
    {
        $fechaRef = $acto->fecha_otorgamiento ? Carbon::parse($acto->fecha_otorgamiento) : now();
        $umbralEfectivo = $this->resolveArt32Threshold($acto, $fechaRef);
        $umbralArt33 = (float) AtestiaParametro::getValor('art33_forma_pago_umas', 8025, $fechaRef);
        $umaAplicada = (float) ($acto->uma_valor_aplicado ?: AtestiaParametro::getValor('uma_diaria_mxn', 117.31, $fechaRef));

        $bloqueado = false;
        $alertaPreventivaEfectivo = false;
        $faltaComprobante = false;

        if ($umbralEfectivo !== null && $pago->forma === 'efectivo' && (float) $acto->valor_en_umas >= $umbralEfectivo) {
            $efectivoTotalMxn = (float) AtestiaPago::where('acto_id', $acto->id)
                ->where('forma', 'efectivo')
                ->sum('monto');
            $efectivoTotalUmas = $umaAplicada > 0 ? round($efectivoTotalMxn / $umaAplicada, 2) : 0.0;

            if ($efectivoTotalUmas >= $umbralEfectivo) {
                $bloqueado = true;
                $pago->update(['bloqueado_art32' => true]);
                $acto->update(['estado' => 'bloqueado_efectivo']);

                // Retirar acto bloqueado del calendario de avisos mensuales pendientes
                $avisos = \App\Models\AtestiaAviso::where('tenant_id', $acto->tenant_id)
                    ->where('tipo', 'mensual')
                    ->whereIn('estado', ['borrador', 'pendiente_de_formato', 'listo_para_presentar'])
                    ->get();
                foreach ($avisos as $aviso) {
                    $ids = (array) $aviso->acto_ids;
                    if (in_array($acto->id, $ids, true)) {
                        $restantes = array_values(array_diff($ids, [$acto->id]));
                        if (empty($restantes)) {
                            $aviso->delete();
                        } else {
                            $aviso->update(['acto_ids' => $restantes]);
                        }
                    }
                }

                AtestiaAlerta::create([
                    'tenant_id'    => $acto->tenant_id,
                    'notaria_id'   => $acto->notaria_id,
                    'acto_id'      => $acto->id,
                    'regla_id'     => 'A08',
                    'es_orpi'      => false,
                    'severidad'    => 'CRITICA',
                    'estado'       => 'nueva',
                    'titulo'       => 'Pago en efectivo supera el tope permitido (Bloqueo Art. 32 LFPIORPI)',
                    'detalle_json' => [
                        'pago_id'             => $pago->id,
                        'monto'               => $pago->monto,
                        'efectivo_total_mxn'  => $efectivoTotalMxn,
                        'efectivo_total_umas' => $efectivoTotalUmas,
                        'valor_en_umas'       => $acto->valor_en_umas,
                        'umbral_art32'        => $umbralEfectivo,
                        'uma_aplicada'        => $umaAplicada,
                    ],
                    'sla_vence_en' => now()->endOfDay(),
                ]);
            } else {
                $alertaPreventivaEfectivo = true;
                AtestiaAlerta::create([
                    'tenant_id'    => $acto->tenant_id,
                    'notaria_id'   => $acto->notaria_id,
                    'acto_id'      => $acto->id,
                    'regla_id'     => 'A08',
                    'es_orpi'      => false,
                    'severidad'    => 'ALTA',
                    'estado'       => 'nueva',
                    'titulo'       => 'Pago parcial en efectivo en acto >= tope Art. 32 (requiere revisión)',
                    'detalle_json' => [
                        'pago_id'             => $pago->id,
                        'monto'               => $pago->monto,
                        'efectivo_total_mxn'  => $efectivoTotalMxn,
                        'efectivo_total_umas' => $efectivoTotalUmas,
                        'valor_en_umas'       => $acto->valor_en_umas,
                        'umbral_art32'        => $umbralEfectivo,
                        'uma_aplicada'        => $umaAplicada,
                    ],
                    'sla_vence_en' => now()->addWeekdays(2),
                ]);
            }
        }

        if ((float) $acto->valor_en_umas >= $umbralArt33 && empty($pago->comprobante_ref)) {
            $faltaComprobante = true;
            AtestiaAlerta::create([
                'tenant_id'    => $acto->tenant_id,
                'notaria_id'   => $acto->notaria_id,
                'acto_id'      => $acto->id,
                'regla_id'     => 'A09',
                'es_orpi'      => false,
                'severidad'    => 'ALTA',
                'estado'       => 'nueva',
                'titulo'       => 'Forma de pago sin comprobante en acto >= 8,025 UMA (Art. 33 LFPIORPI)',
                'detalle_json' => [
                    'pago_id'       => $pago->id,
                    'forma'         => $pago->forma,
                    'valor_en_umas' => $acto->valor_en_umas,
                    'umbral_art33'  => $umbralArt33,
                    'uma_aplicada'  => $umaAplicada,
                ],
                'sla_vence_en' => now()->addWeekdays(2),
            ]);
        }

        return [
            'bloqueado_art32'            => $bloqueado,
            'alerta_preventiva_efectivo' => $alertaPreventivaEfectivo,
            'falta_comprobante'          => $faltaComprobante,
            'valor_en_umas'     => (float) $acto->valor_en_umas,
            'umbral_art32'      => $umbralEfectivo,
            'uma_aplicada'      => $umaAplicada,
        ];
    }

    protected function resolveArt32Threshold(AtestiaActo $acto, Carbon $fechaRef): ?float
    {
        $clave = $acto->actividad_vulnerable_clave
            ?: AtestiaNotaria::withoutGlobalScopes()->where('id', $acto->notaria_id)->value('actividad_vulnerable_clave');

        if ($clave && ! in_array($clave, ['17-XII-A', '17-XII-B', '17-XII-D'], true)) {
            $actividad = AtestiaActividadVulnerable::findByClave($clave);
            if ($actividad) {
                if (! $actividad->aplica_art32_efectivo) {
                    return null;
                }
                return (float) ($actividad->art32_umbral_umas ?? 3210);
            }
        }

        if ($acto->apartado === 'A' && $acto->tipo_inciso === 'a') {
            return (float) AtestiaParametro::getValor('art32_efectivo_inmuebles_umas', 8025, $fechaRef);
        }

        return (float) AtestiaParametro::getValor('art32_efectivo_otros_umas', 3210, $fechaRef);
    }
}
