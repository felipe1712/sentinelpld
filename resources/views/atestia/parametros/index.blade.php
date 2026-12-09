@extends('atestia.layout.master')
@section('title', 'Parámetros Normativos')

@section('main-content')
<div class="container-fluid">
    <div class="row m-1">
        <div class="col-12">
            <h4 class="main-title">Parámetros Normativos (UMA, Umbrales y Anexo 12-A)</h4>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Clave</th>
                        <th>Descripción y Fuente</th>
                        <th>Vigente Desde</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($parametros as $param)
                        <tr>
                            <td><code>{{ $param->clave }}</code></td>
                            <td>
                                <div>{{ $param->descripcion }}</div>
                                <small class="text-muted">{{ $param->fuente }}</small>
                            </td>
                            <td>{{ $param->vigente_desde?->format('Y-m-d') }}</td>
                            <td>
                                <form method="POST" action="{{ route('atestia.parametros.update', $param->id) }}" class="d-flex gap-1">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="valor" value="{{ $param->valor }}" class="form-control form-control-sm" style="width:160px">
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Guardar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><h5 class="mb-0">Matriz Parametrizada de Actividades Vulnerables (Art. 17 LFPIORPI)</h5></div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Fracción</th>
                        <th>Actividad Vulnerable</th>
                        <th>Umbral Identificación</th>
                        <th>Umbral Aviso</th>
                        <th>Efectivo Art. 32</th>
                        <th>Estatus</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(($actividades ?? []) as $act)
                        <tr>
                            <td><code>{{ $act->clave }}</code></td>
                            <td>{{ $act->nombre }}</td>
                            <td>{{ $act->umbral_identificacion_tipo === 'siempre' ? 'Siempre' : ($act->umbral_identificacion_umas ? number_format($act->umbral_identificacion_umas, 0) . ' UMA' : 'Por verificar') }}</td>
                            <td>{{ $act->umbral_aviso_tipo === 'siempre' ? 'Siempre' : ($act->umbral_aviso_tipo === 'subactos' ? 'Por sub-acto' : ($act->umbral_aviso_umas ? number_format($act->umbral_aviso_umas, 0) . ' UMA' : 'N/A')) }}</td>
                            <td>{{ $act->aplica_art32_efectivo ? number_format($act->art32_umbral_umas, 0) . ' UMA' : 'No aplica' }}</td>
                            <td><span class="badge bg-secondary">{{ $act->estatus_fuente }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
</div>
@endsection
