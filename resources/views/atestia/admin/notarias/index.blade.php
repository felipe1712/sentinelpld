@extends('atestia.layout.master')
@section('title', 'Notarías y Clientes')

@section('main-content')
<div class="container-fluid">
    <div class="row m-1">
        <div class="col-12">
            <h4 class="main-title">Sujetos Obligados y Clientes (Art. 17 LFPIORPI)</h4>
        </div>
    </div>

    <div class="row">
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Nuevo Sujeto Obligado / Cliente</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('atestia.admin.notarias.store') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Nombre Comercial / Razón Social</label>
                                <input type="text" name="nombre_comercial" class="form-control" placeholder="Ej. Inmobiliaria del Valle o Notaría 12" required>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="form-label">RFC Sujeto Obligado</label>
                                <input type="text" name="rfc" class="form-control" maxlength="13" required>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="form-label">No. Patente / Registro</label>
                                <input type="text" name="numero_fedatario" class="form-control" placeholder="Opcional">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Titular / Representante Encargado</label>
                                <input type="text" name="titular" class="form-control" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Actividad Vulnerable <span class="text-danger">*</span></label>
                                <select name="actividad_vulnerable_clave" id="select-actividad-vulnerable" class="form-select" required>
                                    @foreach($actividades as $act)
                                        <option value="{{ $act->clave }}"
                                                data-id-umbral="{{ $act->umbral_identificacion_tipo === 'siempre' ? 'Siempre' : ($act->umbral_identificacion_umas ? number_format($act->umbral_identificacion_umas, 0) . ' UMA' : 'Por verificar') }}"
                                                data-aviso-umbral="{{ $act->umbral_aviso_tipo === 'siempre' ? 'Siempre' : ($act->umbral_aviso_tipo === 'subactos' ? 'Por sub-acto' : ($act->umbral_aviso_umas ? number_format($act->umbral_aviso_umas, 0) . ' UMA' : 'N/A')) }}"
                                                data-art32="{{ $act->aplica_art32_efectivo ? number_format($act->art32_umbral_umas, 0) . ' UMA' : 'No aplica' }}"
                                                {{ $act->clave === '17-XII-A' ? 'selected' : '' }}>
                                            {{ $act->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="small text-muted mt-1" id="actividad-resumen"></div>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label">Plan</label>
                                <select name="perfil_servicio" class="form-select">
                                    <option value="pro">Pro</option>
                                    <option value="lite">Lite</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label">Entidad Federativa</label>
                                <input type="text" name="entidad_federativa" class="form-control" placeholder="Ej. CDMX, Jalisco">
                            </div>
                        </div>

                        <hr>
                        <h6 class="fw-bold mb-2">Usuario Administrador Inicial</h6>
                        <div class="row align-items-end">
                            <div class="col-md-3 mb-2">
                                <label class="form-label">Nombre</label>
                                <input type="text" name="admin_name" class="form-control" required>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label">Correo Electrónico</label>
                                <input type="email" name="admin_email" class="form-control" required>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label">Contraseña (mín. 8 caracteres)</label>
                                <input type="password" name="admin_password" class="form-control" minlength="8" required>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button type="submit" class="btn btn-primary w-100">Crear Cliente y Administrador</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Clientes Registrados</h5></div>
                <div class="card-body table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Cliente / Sujeto Obligado</th>
                                <th>Titular / RFC</th>
                                <th>Actividad</th>
                                <th>Plan</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($notarias as $notaria)
                                <tr>
                                    <td><strong>{{ $notaria->tenant?->name }}</strong></td>
                                    <td>
                                        <div>{{ $notaria->titular }}</div>
                                        <small class="text-muted">{{ $notaria->rfc }} · {{ $notaria->entidad_federativa }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary">{{ $notaria->actividad_vulnerable_clave ?? '17-XII-A' }}</span>
                                        <div class="small text-muted">{{ $notaria->actividadVulnerable?->nombre ?? $notaria->tipo_fedatario }}</div>
                                    </td>
                                    <td><span class="badge bg-info">{{ strtoupper($notaria->perfil_servicio) }}</span></td>
                                    <td>
                                        <span class="badge {{ $notaria->activo ? 'bg-success' : 'bg-danger' }}">
                                            {{ $notaria->activo ? 'Activa' : 'Suspendida' }}
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('atestia.admin.notarias.toggle', $notaria->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                {{ $notaria->activo ? 'Suspender' : 'Activar' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Sin notarías registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    {{ $notarias->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('select-actividad-vulnerable');
    const out = document.getElementById('actividad-resumen');
    if (!sel || !out) return;
    const render = () => {
        const opt = sel.options[sel.selectedIndex];
        if (!opt) return;
        out.textContent = `Identificación: ${opt.dataset.idUmbral} · Aviso: ${opt.dataset.avisoUmbral} · Efectivo Art. 32: ${opt.dataset.art32}`;
    };
    sel.addEventListener('change', render);
    render();
});
</script>
@endpush
@endsection
