@extends('atestia.layout.master')
@section('title', 'Calendario de Avisos')

@section('main-content')
<div class="container-fluid">
    <div class="row m-1">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="main-title mb-0">Calendario de Avisos LFPIORPI (Día 17 del mes siguiente)</h4>
                <p class="text-muted mb-0">Uso exclusivo del Titular / Representante Encargado y Coordinador (Art. 63 fr. II). Los acuses se almacenan cifrados.</p>
            </div>
            <a href="{{ route('atestia.avisos.informe-ceros', ['mes' => now()->format('Ym')]) }}" class="btn btn-outline-primary btn-sm">
                <i class="ti ti-file-download me-1"></i> Descargar Informe en Ceros (Anexo 14)
            </a>
        </div>
    </div>

    @if(!empty($facilidadRfc) && $facilidadRfc['dias_habiles_extra'] > 0)
        <div class="alert alert-info py-2 mt-2">
            <strong>Facilidad Administrativa SAT (6° dígito RFC: {{ $facilidadRfc['sexto_digito_rfc'] }}):</strong>
            +{{ $facilidadRfc['dias_habiles_extra'] }} día(s) hábil(es) después del día 17.
            Fecha límite legal: <strong>{{ $facilidadRfc['fecha_limite_legal'] }}</strong> ·
            Con facilidad RFC: <strong>{{ $facilidadRfc['fecha_limite_facilidad'] }}</strong>.
        </div>
    @endif

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Canal</th>
                        <th>Fecha Límite</th>
                        <th>Actos Incluidos</th>
                        <th>Estado</th>
                        <th>Folio / Acuse</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($avisos as $aviso)
                        @php
                            $actosAviso = collect((array) $aviso->acto_ids)
                                ->map(fn ($aid) => $actosById->get($aid))
                                ->filter();
                            $vencido = $aviso->fecha_limite
                                && $aviso->fecha_limite->lt(now()->startOfDay())
                                && $aviso->estado !== 'presentado';
                        @endphp
                        <tr class="{{ $vencido ? 'table-danger' : '' }}">
                            <td>{{ strtoupper($aviso->tipo) }}</td>
                            <td><span class="badge bg-info">{{ strtoupper($aviso->canal) }}</span></td>
                            <td>
                                <strong>{{ $aviso->fecha_limite?->format('Y-m-d') }}</strong>
                                @if($vencido)
                                    <div><span class="badge bg-danger mt-1">VENCIDO ({{ $aviso->fecha_limite->diffInDays(now()->startOfDay()) }} días)</span></div>
                                @endif
                            </td>
                            <td>
                                @if($actosAviso->isNotEmpty())
                                    <div class="fw-bold f-s-12 mb-1">{{ $actosAviso->count() }} acto(s) agrupado(s):</div>
                                    <ul class="list-unstyled mb-0 f-s-12">
                                        @foreach($actosAviso as $a)
                                            <li>
                                                <a href="{{ route('atestia.actos.index') }}">
                                                    {{ $a->instrumento_no ?? 'S/N' }}
                                                </a>
                                                ({{ $a->actividad_vulnerable_clave ?? ($a->apartado . '-' . $a->tipo_inciso) }} · {{ number_format($a->valor_en_umas, 2) }} UMA)
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span class="text-muted f-s-12">Sin actos enlazados</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $aviso->estado === 'pendiente_de_formato' ? 'bg-warning text-dark' : 'bg-primary' }}">
                                    {{ $aviso->estado }}
                                </span>
                            </td>
                            <td>
                                @if($aviso->acuse_folio)
                                    <span class="text-success fw-bold">{{ $aviso->acuse_folio }}</span>
                                @else
                                    <form method="POST" action="{{ route('atestia.avisos.acuse', $aviso->id) }}" class="d-flex gap-1">
                                        @csrf
                                        <input type="text" name="acuse_folio" class="form-control form-control-sm" placeholder="Folio de acuse SAT/UIF" required>
                                        <button type="submit" class="btn btn-sm btn-success">Registrar Acuse</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $avisos->links() }}
        </div>
    </div>
</div>
@endsection
