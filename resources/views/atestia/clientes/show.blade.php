@extends('atestia.layout.master')
@section('title', 'Detalle de Expediente: ' . $cliente->nombre_razon_social)

@section('main-content')
<div class="container-fluid">
    <div class="row m-1 mb-3">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="main-title mb-0">{{ $cliente->nombre_razon_social }}</h4>
                <small class="text-muted">
                    Expediente Único v{{ $cliente->version }} · Tipo: <strong>{{ $cliente->tipo }}</strong> ·
                    {{ $cliente->expediente_completo ? 'Expediente Completo' : 'Expediente Incompleto' }}
                </small>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('atestia.clientes.explicacion-grado', $cliente->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="ti ti-file-text me-1"></i> Explicación del Grado (JSON)
                </a>
                <a href="{{ route('atestia.clientes.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="ti ti-arrow-left me-1"></i> Volver a Expedientes
                </a>
            </div>
        </div>
    </div>

    @php
        $ultimoGrado = $cliente->gradosRiesgo->first();
        $riesgoClass = match($ultimoGrado?->valor) {
            'ALTO'  => 'bg-danger',
            'MEDIO' => 'bg-warning text-dark',
            'BAJO'  => 'bg-success',
            default => 'bg-secondary',
        };
        $bcList = $cliente->personasRelacionadas->where('rol', 'BC');
    @endphp

    <div class="row mb-3">
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Datos del Expediente (M1)</h6></div>
                <div class="card-body">
                    <p class="mb-1"><strong>RFC:</strong> {{ $rfcDescifrado ?: 'No capturado' }}</p>
                    <p class="mb-1"><strong>CURP:</strong> {{ $curpDescifrada ?: 'No capturada' }}</p>
                    <p class="mb-1"><strong>Identificación:</strong> {{ $cliente->tipo_identificacion ?: 'No especificada' }} {{ $cliente->identificacion_numero }}</p>
                    <p class="mb-1"><strong>Anexo Aplicable:</strong> {{ $cliente->esquema_anexo_codigo }} (ver. {{ $cliente->esquema_anexo_ver }})</p>
                    <p class="mb-1"><strong>Beneficiario Controlador:</strong>
                        @if($bcList->isNotEmpty())
                            {{ $bcList->pluck('nombre_completo')->join(', ') }}
                        @else
                            <span class="text-muted">{{ in_array($cliente->tipo, ['PM', 'FID']) ? 'Pendiente' : 'N/A (PF)' }}</span>
                        @endif
                    </p>
                    <p class="mb-0"><strong>Vigencia desde:</strong> {{ $cliente->vigente_desde?->format('Y-m-d H:i') }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Grado de Riesgo EBR (M4)</h6></div>
                <div class="card-body">
                    @if($ultimoGrado)
                        <div class="mb-2">
                            <span class="badge {{ $riesgoClass }} fs-6">{{ $ultimoGrado->valor }} ({{ $ultimoGrado->puntaje }} pts)</span>
                            @if($ultimoGrado->regla_forzada)
                                <span class="badge bg-dark ms-1">{{ $ultimoGrado->regla_forzada }}</span>
                            @endif
                        </div>
                        <p class="mb-1 small"><strong>Metodología:</strong> {{ $ultimoGrado->metodologia_ver }}</p>
                        <p class="mb-1 small"><strong>Calculado:</strong> {{ $ultimoGrado->calculado_en?->format('Y-m-d H:i') }} ({{ $ultimoGrado->disparado_por }})</p>
                        @if($ultimoGrado->residuales_json)
                            <div class="small text-muted mt-2">
                                Clientes: {{ $ultimoGrado->residuales_json['clientes'] ?? 0 }} ·
                                Actos: {{ $ultimoGrado->residuales_json['actos'] ?? 0 }} ·
                                Geografía: {{ $ultimoGrado->residuales_json['geografia'] ?? 0 }} ·
                                Canales: {{ $ultimoGrado->residuales_json['canales'] ?? 0 }}
                            </div>
                        @endif
                    @else
                        <span class="text-muted">Sin evaluación registrada.</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Resumen de Actividad</h6></div>
                <div class="card-body">
                    @php
                        $totalOperado = $partes->sum(fn ($p) => (float) ($p->acto?->monto_computable_umbral ?? 0));
                    @endphp
                    <p class="mb-1"><strong>Operaciones / Actos:</strong> {{ $partes->count() }}</p>
                    <p class="mb-1"><strong>Monto Total Operado:</strong> ${{ number_format($totalOperado, 2) }} MXN</p>
                    <p class="mb-1"><strong>Alertas Asociadas:</strong> {{ $alertas->count() }} ({{ $alertas->whereIn('estado', ['nueva', 'en_revision'])->count() }} abiertas)</p>
                    <p class="mb-0"><strong>Vínculos PEP:</strong> {{ $cliente->vinculosPep->count() }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">Historial de Actos y Operaciones ({{ $partes->count() }})</h5></div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Instrumento / Folio</th>
                        <th>Fecha</th>
                        <th>Actividad / Inciso</th>
                        <th>Rol</th>
                        <th>Monto Computable</th>
                        <th>UMAs</th>
                        <th>Pagos</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($partes as $parte)
                        @php $acto = $parte->acto; @endphp
                        @if($acto)
                            <tr>
                                <td><strong>{{ $acto->instrumento_no ?? 'S/N' }}</strong></td>
                                <td>{{ $acto->fecha_otorgamiento?->format('Y-m-d') }}</td>
                                <td>
                                    {{ $acto->actividad_vulnerable_clave ?? ($acto->apartado . '-' . $acto->tipo_inciso) }}
                                    @if($acto->excepcion_art27_bis)
                                        <span class="badge bg-info text-dark">Exento Art. 27 Bis</span>
                                    @endif
                                </td>
                                <td>{{ ucfirst($parte->rol) }}</td>
                                <td>${{ number_format((float) $acto->monto_computable_umbral, 2) }}</td>
                                <td>{{ number_format((float) $acto->valor_en_umas, 2) }} UMA</td>
                                <td>
                                    @forelse($acto->pagos as $pago)
                                        <div class="small">
                                            {{ ucfirst($pago->forma) }}: ${{ number_format((float) $pago->monto, 2) }}
                                            @if($pago->bloqueado_art32)
                                                <span class="badge bg-danger">Bloqueo Art. 32</span>
                                            @endif
                                        </div>
                                    @empty
                                        <span class="text-muted small">—</span>
                                    @endforelse
                                </td>
                                <td><span class="badge bg-primary">{{ $acto->estado }}</span></td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">Sin actos u operaciones registradas para este cliente.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Alertas del Cliente ({{ $alertas->count() }})</h5></div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Regla</th>
                        <th>Severidad</th>
                        <th>Título</th>
                        <th>Estado</th>
                        <th>Análisis</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($alertas as $alerta)
                        <tr>
                            <td><strong>{{ $alerta->regla_id }}</strong></td>
                            <td><span class="badge {{ $alerta->severidad === 'CRITICA' ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $alerta->severidad }}</span></td>
                            <td>{{ $alerta->titulo }}</td>
                            <td>{{ $alerta->estado }}</td>
                            <td class="small text-muted">{{ $alerta->analisis_escrito ?: 'Pendiente de revisión' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Sin alertas asociadas a este cliente.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
