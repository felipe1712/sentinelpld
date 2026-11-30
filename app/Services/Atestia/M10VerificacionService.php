<?php

namespace App\Services\Atestia;

use App\Models\AtestiaActo;
use App\Models\AtestiaAlerta;
use App\Models\AtestiaCliente;
use App\Models\AtestiaEvidenciaVerificacion;
use App\Models\AtestiaListaUifLocal;
use App\Services\Atestia\Contracts\ConectorVerificacion;
use App\Services\Pld\PldCryptoService;

class M10VerificacionService
{
    public function __construct(private readonly PldCryptoService $crypto) {}

    public function registrarVerificacion(
        AtestiaCliente $cliente,
        ConectorVerificacion $conector,
        array $context = [],
        bool $esReconsulta = false
    ): AtestiaEvidenciaVerificacion {
        $payload = $esReconsulta
            ? $conector->reconsultar($cliente, $context)
            : $conector->consultar($cliente, $context);

        $prev = AtestiaEvidenciaVerificacion::where('cliente_id', $cliente->id)
            ->orderByDesc('version')
            ->first();

        $version = ($prev?->version ?? 0) + 1;
        $hashPrev = $prev?->hash;
        $hash = hash('sha256', ($hashPrev ?? 'GENESIS') . '|' . json_encode($payload, JSON_UNESCAPED_UNICODE));

        $inconsistencia = ! empty($payload['inconsistencia_detectada']);

        $evidencia = AtestiaEvidenciaVerificacion::create([
            'tenant_id'                => $cliente->tenant_id,
            'cliente_id'               => $cliente->id,
            'proveedor'                => $payload['proveedor'] ?? $conector->key(),
            'reporte_id'               => $payload['reporte_id'] ?? ('REP-' . now()->format('YmdHis')),
            'version'                  => $version,
            'hash_prev'                => $hashPrev,
            'hash'                     => $hash,
            'resultado_json'           => $payload,
            'inconsistencia_detectada' => $inconsistencia,
            'fecha_consulta'           => now(),
        ]);

        if ($inconsistencia) {
            AtestiaAlerta::create([
                'tenant_id'    => $cliente->tenant_id,
                'notaria_id'   => $cliente->notaria_id,
                'cliente_id'   => $cliente->id,
                'regla_id'     => 'A18',
                'es_orpi'      => false,
                'severidad'    => 'MEDIA',
                'estado'       => 'nueva',
                'titulo'       => 'Cliente con información inconsistente entre fuentes (M10)',
                'detalle_json' => ['evidencia_id' => $evidencia->id, 'proveedor' => $evidencia->proveedor],
                'sla_vence_en' => now()->addWeekdays(2),
            ]);
        }

        return $evidencia;
    }

    public function loadLocalUifEntry(
        int $tenantId,
        string $nombre,
        ?string $rfc = null,
        ?string $curp = null,
        ?string $oficio = null,
        ?int $userId = null
    ): AtestiaListaUifLocal {
        $norm = $this->normalizeName($nombre);
        $rfcClean = $rfc ? strtoupper(trim($rfc)) : null;
        $curpClean = $curp ? strtoupper(trim($curp)) : null;

        return AtestiaListaUifLocal::create([
            'tenant_id'          => $tenantId,
            'nombre_normalizado' => $norm,
            'rfc_bindex'         => $rfcClean ? $this->crypto->blindIndex($rfcClean) : null,
            'curp_bindex'        => $curpClean ? $this->crypto->blindIndex($curpClean) : null,
            'registro_cifrado'   => $this->crypto->encrypt(json_encode([
                'nombre' => $nombre,
                'rfc'    => $rfcClean,
                'curp'   => $curpClean,
                'oficio' => $oficio,
            ], JSON_UNESCAPED_UNICODE)),
            'fuente_oficio'      => $oficio,
            'cargado_por'        => $userId,
            'activo'             => true,
        ]);
    }

    /**
     * Compara cliente contra lista UIF local cifrada; si coincide dispara A03 (T06).
     */
    public function checkLocalUifList(AtestiaCliente $cliente, ?AtestiaActo $acto = null): ?AtestiaAlerta
    {
        $nombreNorm = $this->normalizeName($cliente->nombre_razon_social);

        $match = AtestiaListaUifLocal::where('tenant_id', $cliente->tenant_id)
            ->where('activo', true)
            ->where(function ($q) use ($cliente, $nombreNorm) {
                if ($cliente->rfc_bindex) {
                    $q->orWhere('rfc_bindex', $cliente->rfc_bindex);
                }
                $q->orWhere('nombre_normalizado', $nombreNorm);
            })
            ->first();

        if (! $match) {
            return null;
        }

        return AtestiaAlerta::create([
            'tenant_id'    => $cliente->tenant_id,
            'notaria_id'   => $cliente->notaria_id,
            'acto_id'      => $acto?->id,
            'cliente_id'   => $cliente->id,
            'regla_id'     => 'A03',
            'es_orpi'      => false,
            'severidad'    => 'CRITICA',
            'estado'       => 'nueva',
            'titulo'       => 'Coincidencia en lista local UIF (Art. 27 / 38 Acuerdo - Aviso 24h)',
            'detalle_json' => [
                'lista_uif_id'  => $match->id,
                'fuente_oficio' => $match->fuente_oficio,
            ],
            'sla_vence_en' => now()->endOfDay(),
        ]);
    }

    private function normalizeName(string $name): string
    {
        $upper = mb_strtoupper(trim($name), 'UTF-8');
        return preg_replace('/\s+/', ' ', $upper) ?? $upper;
    }
}
