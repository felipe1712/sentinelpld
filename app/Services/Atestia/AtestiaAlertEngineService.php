<?php

namespace App\Services\Atestia;

use App\Models\AtestiaActo;
use App\Models\AtestiaAlerta;
use App\Models\AtestiaCliente;
use App\Models\AtestiaPago;
use App\Models\AtestiaParametro;

class AtestiaAlertEngineService
{
    public function evaluateActoAlerts(AtestiaActo $acto, AtestiaCliente $cliente): array
    {
        $created = [];
        $cliente->loadMissing(['ultimoGradoRiesgo', 'personasRelacionadas']);

        // A01: Cliente Grado ALTO inicia acto
        if ($cliente->ultimoGradoRiesgo && $cliente->ultimoGradoRiesgo->valor === 'ALTO') {
            $created[] = $this->createAlert($acto, $cliente, 'A01', 'ALTA', 'Cliente Grado ALTO inicia acto');
        }

        // A05: Acto fuera del perfil transaccional
        $ultimoPerfil = $cliente->gradosRiesgo()->exists()
            ? \App\Models\AtestiaPerfilTransaccional::where('cliente_id', $cliente->id)->latest('calculado_en')->first()
            : null;
        if ($ultimoPerfil && (float) $ultimoPerfil->monto_max_mensual > 0 && (float) $acto->monto_computable_umbral > ((float) $ultimoPerfil->monto_max_mensual * 1.5)) {
            $created[] = $this->createAlert($acto, $cliente, 'A05', 'MEDIA', 'Acto fuera del perfil transaccional del cliente', false, [
                'monto_acto'   => (float) $acto->monto_computable_umbral,
                'perfil_max'   => (float) $ultimoPerfil->monto_max_mensual,
            ]);
        }

        // A10 [ORPI]: Precio vs valor catastral/avalúo con brecha > param%
        $brechaMax = (float) AtestiaParametro::getValor('brecha_catastral_pct', 45);
        $precio = (float) $acto->valor_precio;
        $ref = max((float) $acto->valor_catastral, (float) $acto->valor_comercial);
        if ($precio > 0 && $ref > 0) {
            $brechaPct = (abs($precio - $ref) / $ref) * 100.0;
            if ($brechaPct > $brechaMax) {
                $created[] = $this->createAlert($acto, $cliente, 'A10', 'INFORMATIVA', "Precio vs valor catastral/avalúo con brecha > {$brechaMax}% [ORPI]", true, [
                    'brecha_pct' => round($brechaPct, 2),
                    'umbral_pct' => $brechaMax,
                ]);
            }
        }

        // A14: Poder irrevocable de dominio o administración (Informativa, siempre aviso)
        if ($acto->apartado === 'A' && $acto->tipo_inciso === 'b') {
            $created[] = $this->createAlert($acto, $cliente, 'A14', 'INFORMATIVA', 'Poder irrevocable de dominio o administración (siempre aviso)');
        }

        // A15: Mutuo con acreedor no financiero (Informativa, siempre aviso)
        if (($acto->apartado === 'A' && $acto->tipo_inciso === 'e') || ($acto->apartado === 'B' && $acto->tipo_inciso === 'd')) {
            $created[] = $this->createAlert($acto, $cliente, 'A15', 'INFORMATIVA', 'Mutuo o crédito con acreedor no financiero (siempre aviso)');
        }

        // A16: Beneficiario Controlador no identificado o incompleto en PM / FID
        if (in_array($cliente->tipo, ['PM', 'FID'], true) && $cliente->personasRelacionadas->where('rol', 'BC')->isEmpty()) {
            $created[] = $this->createAlert($acto, $cliente, 'A16', 'ALTA', 'Beneficiario Controlador no identificado o incompleto');
        }

        // A17: Reevaluación de grado vencida (> 6 meses)
        if ($cliente->ultimoGradoRiesgo && $cliente->ultimoGradoRiesgo->calculado_en->lt(now()->subMonths(6))) {
            $created[] = $this->createAlert($acto, $cliente, 'A17', 'MEDIA', 'Reevaluación semestral de grado de riesgo vencida (> 6 meses)');
        }

        return $created;
    }

    public function evaluatePagoAlerts(AtestiaActo $acto, AtestiaPago $pago): ?AtestiaAlerta
    {
        // A12 [ORPI]: Pago por tercero no vinculado
        if ($pago->tercero_no_vinculado) {
            return $this->createAlert($acto, null, 'A12', 'MEDIA', 'Pago realizado por tercero no vinculado [ORPI]', true, [
                'pago_id'        => $pago->id,
                'tercero_nombre' => $pago->tercero_nombre,
                'monto'          => (float) $pago->monto,
            ]);
        }

        return null;
    }

    protected function createAlert(
        ?AtestiaActo $acto,
        ?AtestiaCliente $cliente,
        string $reglaId,
        string $severidad,
        string $titulo,
        bool $esOrpi = false,
        array $detalle = []
    ): AtestiaAlerta {
        return AtestiaAlerta::create([
            'tenant_id'    => $acto?->tenant_id ?? $cliente->tenant_id,
            'notaria_id'   => $acto?->notaria_id ?? $cliente->notaria_id,
            'acto_id'      => $acto?->id,
            'cliente_id'   => $cliente?->id,
            'regla_id'     => $reglaId,
            'es_orpi'      => $esOrpi,
            'severidad'    => $severidad,
            'estado'       => 'nueva',
            'titulo'       => $titulo,
            'detalle_json' => $detalle,
            'sla_vence_en' => $severidad === 'CRITICA' ? now()->endOfDay() : now()->addWeekdays(2),
        ]);
    }
}
