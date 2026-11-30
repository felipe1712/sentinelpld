@extends('atestia.layout.master')
@section('title', 'Hallazgos y Acciones Correctivas (M11)')

@section('main-content')
<div class="container-fluid">
    <div class="row mb-3">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Hallazgos y Acciones Correctivas (M11 · CC-01)</h4>
                <small class="text-muted">Proyección acumulada máxima (estimación informativa, no opinión legal): <strong>${{ number_format($proyeccionTotalMax, 2) }} MXN</strong></small>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div class="card-header">Hallazgos Registrados</div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Periodo</th>
                        <th>Origen</th>
                        <th>Obligación</th>
                        <th>Calificación (Art. 48)</th>
                        <th>Estado</th>
                        <th>Proyección Multa (MXN)</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($hallazgos as $h)
                        <tr>
                            <td>{{ $h->periodo }}</td>
                            <td>{{ $h->origen }}</td>
                            <td>{{ $h->obligacion_ref }}</td>
                            <td><span class="badge bg-warning text-dark">{{ $h->calificacion }}</span></td>
                            <td><span class="badge bg-primary">{{ $h->estado }}</span></td>
                            <td>
                                @if($h->proyeccionMulta)
                                    ${{ number_format($h->proyeccionMulta->rango_min, 2) }} – ${{ number_format($h->proyeccionMulta->rango_max, 2) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $h->acciones->count() }} acción(es)</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">Sin hallazgos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $hallazgos->links() }}
        </div>
    </div>
</div>
@endsection
