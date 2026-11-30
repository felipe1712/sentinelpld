@extends('atestia.layout.master')
@section('title', 'Metodología EBR e Indicadores (CC-03)')

@section('main-content')
<div class="container-fluid">
    <div class="row mb-3">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Metodología EBR y Catálogo de Indicadores (CC-03)</h4>
                <small class="text-muted">Versión publicada: <strong>{{ $publicada->version }}</strong> · Notaría: {{ $notaria->titular }}</small>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-header">Indicadores Definidos ({{ $publicada->indicadores->count() }})</div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Elemento</th>
                        <th>Clave</th>
                        <th>Nombre</th>
                        <th>Etiqueta</th>
                        <th>Peso</th>
                        <th>Criterio de Valoración</th>
                        <th>Fuente de Dato</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($publicada->indicadores as $ind)
                        <tr>
                            <td><span class="badge bg-secondary">{{ strtoupper($ind->elemento) }}</span></td>
                            <td><code>{{ $ind->clave }}</code></td>
                            <td>{{ $ind->nombre }}</td>
                            <td><span class="badge bg-info">{{ $ind->etiqueta }}</span></td>
                            <td>{{ $ind->peso }}</td>
                            <td>{{ $ind->criterio_valoracion }}</td>
                            <td>{{ $ind->fuente_dato }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
