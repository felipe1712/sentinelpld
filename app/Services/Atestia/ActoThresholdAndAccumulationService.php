<?php

namespace App\Services\Atestia;

use App\Models\AtestiaActo;
use App\Models\AtestiaActividadVulnerable;
use App\Models\AtestiaNotaria;
use App\Models\AtestiaParametro;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ActoThresholdAndAccumulationService
{
    /**
     * Calcula el monto computable, su equivalente en UMAs según la fecha de
     * otorgamiento y determina si el acto/operación genera obligación de
     * identificación y de aviso por sí mismo o por acumulación (6 meses).
     */
    public function evaluateActo(AtestiaActo $acto): array
    {
        $fechaOtorgamiento = Carbon::parse($acto->fecha_otorgamiento);
        $umaValor = (float) AtestiaParametro::getValor('uma_diaria_mxn', 117.31, $fechaOtorgamiento);

        $clave = $acto->actividad_vulnerable_clave
            ?: AtestiaNotaria::withoutGlobalScopes()->where('id', $acto->notaria_id)->value('actividad_vulnerable_clave')
            ?: ($acto->apartado === 'B' ? '17-XII-B' : '17-XII-A');

        $baseMax = max(
            (float) $acto->valor_precio,
            (float) $acto->valor_catastral,
            (float) $acto->valor_comercial,
            (float) $acto->monto_garantia
        );

        // Reglamento Art. 6: sin contribuciones ni accesorios para el cómputo del umbral
        $computable = max(0.0, $baseMax - (float) $acto->contribuciones_accesorios);
        $umas = $umaValor > 0 ? round($computable / $umaValor, 2) : 0.0;

        $actividad = AtestiaActividadVulnerable::findByClave($clave);
        $reqId = $this->evaluateIdentificacion($actividad, $umas);

        $acto->update([
            'actividad_vulnerable_clave' => $clave,
            'monto_computable_umbral'    => $computable,
            'uma_valor_aplicado'         => $umaValor,
            'valor_en_umas'              => $umas,
            'requiere_identificacion'    => $reqId,
        ]);

        if (in_array($clave, ['17-XII-A', '17-XII-B', '17-XII-D'], true)) {
            $apartadoEval = $clave === '17-XII-B' ? 'B' : 'A';
            $regla = config("atestia.catalogo_actos.{$apartadoEval}.{$acto->tipo_inciso}");
            if (! $regla || $acto->excepcion_financiera) {
                return $this->result($umas, false, false, false, null, $umaValor, null, $acto, $clave, $reqId);
            }

            // B-a (Corredores): solo aplica si se utiliza fe pública en el avalúo (Reglamento Art. 29)
            if ($apartadoEval === 'B' && $acto->tipo_inciso === 'a' && ! $acto->fe_publica_en_avaluo) {
                return $this->result($umas, false, false, false, null, $umaValor, null, $acto, $clave, $reqId);
            }

            if ($regla['siempre_aviso']) {
                return $this->result($umas, true, false, false, $regla['canal'], $umaValor, 0.0, $acto, $clave, $reqId);
            }

            $umbralUmas = (float) AtestiaParametro::getValor($regla['umbral_clave'], 0, $fechaOtorgamiento);
            if ($umbralUmas > 0 && $umas >= $umbralUmas) {
                return $this->result($umas, true, false, false, $regla['canal'], $umaValor, $umbralUmas, $acto, $clave, $reqId);
            }

            $cercaUmbral = $umbralUmas > 0 && $umas >= ($umbralUmas * 0.80) && $umas < $umbralUmas;
            $acumulaAlcanza = false;
            if ($regla['acumula'] && $umbralUmas > 0) {
                $acumulaAlcanza = $this->checkSixMonthAccumulation($acto, $umbralUmas, $umaValor, $clave, true);
            }

            return $this->result($umas, $acumulaAlcanza, $acumulaAlcanza, $cercaUmbral, $regla['canal'], $umaValor, $umbralUmas, $acto, $clave, $reqId);
        }

        // Evaluación general para fracciones Art. 17 I..XI, XIII..XVI
        if (! $actividad || $acto->excepcion_financiera) {
            return $this->result($umas, false, false, false, null, $umaValor, null, $acto, $clave, $reqId);
        }

        // Excepción Art. 27 Bis fr. III RCG para 17-V: primera venta con banca de desarrollo/vivienda y 100% vía Sistema Financiero
        if ($clave === '17-V' && ($acto->excepcion_art27_bis || ($acto->es_primera_venta && $acto->excepcion_art27_bis))) {
            return $this->result($umas, false, false, false, $actividad->canal_aviso ?: 'portal', $umaValor, (float) $actividad->umbral_aviso_umas, $acto, $clave, $reqId, true);
        }

        $canal = $actividad->canal_aviso ?: 'portal';

        if ($actividad->umbral_aviso_tipo === 'siempre') {
            return $this->result($umas, true, false, false, $canal, $umaValor, 0.0, $acto, $clave, $reqId);
        }

        if ($actividad->umbral_aviso_tipo === 'comision_o_operacion') {
            $umbralOp = (float) ($actividad->umbral_aviso_umas ?? 210);
            $umbralCom = (float) ($actividad->umbral_comision_umas ?? 4);
            $comisionUmas = $umaValor > 0 ? round(((float) $acto->monto_comision) / $umaValor, 2) : 0.0;
            $requiere = ($umas >= $umbralOp) || ($comisionUmas >= $umbralCom);
            $cerca = ! $requiere && $umbralOp > 0 && $umas >= ($umbralOp * 0.80);

            return $this->result($umas, $requiere, false, $cerca, $canal, $umaValor, $umbralOp, $acto, $clave, $reqId);
        }

        if ($actividad->umbral_aviso_tipo === 'subactos') {
            $sub = $actividad->subactos_json[$acto->subtipo] ?? null;
            if (! $sub) {
                return $this->result($umas, false, false, false, $canal, $umaValor, null, $acto, $clave, $reqId);
            }
            if (! empty($sub['siempre_aviso'])) {
                return $this->result($umas, true, false, false, $canal, $umaValor, 0.0, $acto, $clave, $reqId);
            }
            $umbralUmas = (float) ($sub['umbral_umas'] ?? 0);
            $requiere = $umbralUmas > 0 && $umas >= $umbralUmas;
            $cerca = ! $requiere && $umbralUmas > 0 && $umas >= ($umbralUmas * 0.80);

            return $this->result($umas, $requiere, false, $cerca, $canal, $umaValor, $umbralUmas, $acto, $clave, $reqId);
        }

        $umbralUmas = (float) ($actividad->umbral_aviso_umas ?? 0);
        if ($umbralUmas > 0 && $umas >= $umbralUmas) {
            return $this->result($umas, true, false, false, $canal, $umaValor, $umbralUmas, $acto, $clave, $reqId);
        }

        $cercaUmbral = $umbralUmas > 0 && $umas >= ($umbralUmas * 0.80) && $umas < $umbralUmas;
        $acumulaAlcanza = false;
        if ($actividad->permite_acumulacion && $umbralUmas > 0) {
            $acumulaAlcanza = $this->checkSixMonthAccumulation($acto, $umbralUmas, $umaValor, $clave, false);
        }

        return $this->result($umas, $acumulaAlcanza, $acumulaAlcanza, $cercaUmbral, $canal, $umaValor, $umbralUmas, $acto, $clave, $reqId);
    }

    protected function evaluateIdentificacion(?AtestiaActividadVulnerable $actividad, float $umas): bool
    {
        if (! $actividad || $actividad->umbral_identificacion_tipo === 'siempre') {
            return true;
        }
        if ($actividad->umbral_identificacion_tipo === 'uma' && $actividad->umbral_identificacion_umas !== null) {
            return $umas >= (float) $actividad->umbral_identificacion_umas;
        }
        return true;
    }

    protected function checkSixMonthAccumulation(
        AtestiaActo $acto,
        float $umbralUmas,
        float $umaValor,
        string $clave,
        bool $filterByInciso
    ): bool {
        $ventanaMeses = (int) AtestiaParametro::getValor('ventana_acumulacion_meses', 6);
        $fechaRef = Carbon::parse($acto->fecha_otorgamiento);
        $desde = $fechaRef->copy()->subMonths($ventanaMeses)->toDateString();
        $hasta = $fechaRef->toDateString();

        $clienteIds = $acto->partes()->pluck('cliente_id');
        if ($clienteIds->isEmpty()) {
            return false;
        }

        foreach ($clienteIds as $clienteId) {
            $q = DB::table('atestia_actos as a')
                ->join('atestia_acto_partes as ap', 'ap.acto_id', '=', 'a.id')
                ->where('a.tenant_id', $acto->tenant_id)
                ->where('ap.cliente_id', $clienteId)
                ->where('a.excepcion_financiera', false)
                ->where('a.excepcion_art27_bis', false)
                ->whereNotIn('a.estado', ['abstencion'])
                ->whereDate('a.fecha_otorgamiento', '>=', $desde)
                ->whereDate('a.fecha_otorgamiento', '<=', $hasta);

            if ($filterByInciso) {
                $q->where('a.apartado', $acto->apartado)
                  ->where('a.tipo_inciso', $acto->tipo_inciso);
            } else {
                $q->where('a.actividad_vulnerable_clave', $clave);
            }

            $sumaMxn = $q->sum('a.monto_computable_umbral');
            $sumaUmas = $umaValor > 0 ? ($sumaMxn / $umaValor) : 0.0;
            if ($sumaUmas >= $umbralUmas) {
                return true;
            }
        }

        return false;
    }

    protected function result(
        float $umas,
        bool $requiereAviso,
        bool $porAcumulacion,
        bool $cercaUmbral,
        ?string $canal,
        float $umaAplicada,
        ?float $umbralAplicableUmas,
        AtestiaActo $acto,
        string $clave = '17-XII-A',
        bool $requiereIdentificacion = true,
        bool $exentoArt27Bis = false
    ): array {
        $fechaLimite = null;
        if ($requiereAviso) {
            $fechaActo = Carbon::parse($acto->fecha_protocolizacion ?? $acto->fecha_otorgamiento);
            $fechaLimite = $fechaActo->copy()->addMonthNoOverflow()->day(17)->toDateString();
        }

        return [
            'actividad_clave'         => $clave,
            'requiere_identificacion' => $requiereIdentificacion,
            'exento_art27_bis'        => $exentoArt27Bis,
            'valor_en_umas'           => $umas,
            'uma_aplicada'            => $umaAplicada,
            'umbral_aplicable_umas'   => $umbralAplicableUmas,
            'inciso'                  => in_array($clave, ['17-XII-A', '17-XII-B', '17-XII-D'], true)
                ? "{$acto->apartado}-{$acto->tipo_inciso}"
                : $clave,
            'requiere_aviso'          => $requiereAviso,
            'por_acumulacion'         => $porAcumulacion,
            'cerca_umbral'            => $cercaUmbral,
            'canal'                   => $canal,
            'fecha_limite_aviso'      => $fechaLimite,
        ];
    }
}
