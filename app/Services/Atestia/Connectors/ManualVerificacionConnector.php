<?php

namespace App\Services\Atestia\Connectors;

use App\Models\AtestiaCliente;
use App\Services\Atestia\Contracts\ConectorVerificacion;

class ManualVerificacionConnector implements ConectorVerificacion
{
    public function key(): string
    {
        return 'manual';
    }

    public function consultar(AtestiaCliente $cliente, array $context = []): array
    {
        return [
            'proveedor'                => $this->key(),
            'reporte_id'               => $context['reporte_id'] ?? ('MAN-' . now()->format('YmdHis')),
            'fuente'                   => $context['fuente'] ?? 'Captura manual del fedatario',
            'inconsistencia_detectada' => ! empty($context['inconsistencia_detectada']),
            'hallazgos'                => $context['hallazgos'] ?? [],
            'fecha_consulta'           => now()->toIso8601String(),
        ];
    }

    public function reconsultar(AtestiaCliente $cliente, array $context = []): array
    {
        return $this->consultar($cliente, $context);
    }
}
