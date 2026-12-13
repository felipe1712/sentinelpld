<?php

namespace App\Services\Atestia;

use App\Models\AtestiaActo;
use App\Models\AtestiaGradoRiesgo;
use App\Models\AtestiaNotaria;
use App\Models\AtestiaPago;

class AtestiaNotariaEbrService
{
    /**
     * Genera los insumos de 12 meses para la EBR institucional (M3) y calcula
     * el Nivel de Riesgo de la Notaría (Doc 02 §4.7).
     */
    public function generateInstitutionalReport(AtestiaNotaria $notaria): array
    {
        $desde = now()->subMonths(12)->toDateString();

        $primerActo = AtestiaActo::where('notaria_id', $notaria->id)
            ->orderBy('fecha_otorgamiento')
            ->first();

        // T13: Si la notaría tiene menos de 12 meses de datos, marca datos_proyectados=true
        $datosProyectados = ! $primerActo || $primerActo->fecha_otorgamiento->greaterThan(now()->subMonths(12));

        $actos = AtestiaActo::where('notaria_id', $notaria->id)
            ->whereDate('fecha_otorgamiento', '>=', $desde)
            ->get();

        $totalActos = max(1, $actos->count());
        $actoIdsConAviso = \App\Models\AtestiaAviso::where('notaria_id', $notaria->id)
            ->get()
            ->flatMap(fn ($av) => (array) $av->acto_ids)
            ->unique()
            ->all();

        $actosObligados = $actos->filter(function ($a) use ($actoIdsConAviso) {
            return in_array($a->id, $actoIdsConAviso, true)
                || in_array($a->tipo_inciso, ['b', 'c', 'e'], true);
        })->count();
        $mezclaActos = round(($actosObligados / $totalActos) * 100, 2);

        $grados = AtestiaGradoRiesgo::where('notaria_id', $notaria->id)
            ->where('calculado_en', '>=', now()->subMonths(12))
            ->get();
        $totalGrados = max(1, $grados->count());
        $clientesAlto = $grados->where('valor', 'ALTO')->count();
        $mezclaClientes = round(($clientesAlto / $totalGrados) * 100, 2);

        $pagosEfectivoBloqueados = AtestiaPago::where('tenant_id', $notaria->tenant_id)
            ->where('bloqueado_art32', true)
            ->whereDate('fecha', '>=', $desde)
            ->count();
        $canalesYPagos = min(100.0, $pagosEfectivoBloqueados * 25.0);
        $exposicionGeografica = 15.0; // Base parametrizable por entidad federativa

        $indice = round(
            (0.30 * $mezclaActos) +
            (0.30 * $mezclaClientes) +
            (0.20 * $exposicionGeografica) +
            (0.20 * $canalesYPagos),
            2
        );

        $nivel = match (true) {
            $indice >= 65.0 => 'ALTO',
            $indice >= 35.0 => 'MEDIO',
            default         => 'BAJO',
        };

        return [
            'corte_desde'          => $desde,
            'datos_proyectados'    => $datosProyectados,
            'total_actos_12m'      => $actos->count(),
            'indice_notaria'       => $indice,
            'nivel_riesgo'         => $nivel,
            'auditoria_aplicable'  => $nivel === 'ALTO'
                ? 'Auditor Externo Independiente Certificado UIF (Art. 45)'
                : 'Auditoría Interna o Externa (Art. 44)',
            'componentes' => [
                'mezcla_actos'          => $mezclaActos,
                'mezcla_clientes'       => $mezclaClientes,
                'exposicion_geografica' => $exposicionGeografica,
                'canales_y_pagos'       => $canalesYPagos,
            ],
            'desglose' => [
                [
                    'elemento' => 'Mezcla de Actos (30%)',
                    'valor'    => $mezclaActos,
                    'peso'     => 0.30,
                    'aporte'   => round(0.30 * $mezclaActos, 2),
                    'fuente'   => "{$actosObligados} de {$actos->count()} actos con aviso / obligación directa",
                ],
                [
                    'elemento' => 'Mezcla de Clientes (30%)',
                    'valor'    => $mezclaClientes,
                    'peso'     => 0.30,
                    'aporte'   => round(0.30 * $mezclaClientes, 2),
                    'fuente'   => "{$clientesAlto} de {$grados->count()} evaluaciones en grado ALTO (últimos 12m)",
                ],
                [
                    'elemento' => 'Exposición Geográfica (20%)',
                    'valor'    => $exposicionGeografica,
                    'peso'     => 0.20,
                    'aporte'   => round(0.20 * $exposicionGeografica, 2),
                    'fuente'   => 'Base parametrizada por entidad federativa (' . ($notaria->entidad_federativa ?? 'N/D') . ')',
                ],
                [
                    'elemento' => 'Canales y Pagos en Efectivo (20%)',
                    'valor'    => $canalesYPagos,
                    'peso'     => 0.20,
                    'aporte'   => round(0.20 * $canalesYPagos, 2),
                    'fuente'   => "{$pagosEfectivoBloqueados} intentos de pago bloqueados Art. 32 (25 pts c/u, máx. 100)",
                ],
            ],
            'criterio_auditoria' => $nivel === 'ALTO'
                ? 'Art. 45 LFPIORPI: Nivel de riesgo ALTO requiere Auditor Externo Independiente Certificado por la UIF (sin conflicto de interés ni prestación previa de servicios de cumplimiento/asesoría PLD a la notaría).'
                : 'Art. 44 LFPIORPI: Nivel de riesgo BAJO o MEDIO permite Auditoría Interna o Externa anual. En caso de optar por auditor externo, aplica la regla de independencia y ausencia de conflicto de interés del Art. 45.',
        ];
    }
}
