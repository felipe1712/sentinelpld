@extends('atestia.layout.master')
@section('title', 'Actos e Instrumentos')

@section('main-content')
<div class="container-fluid">
    <div class="row m-1">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="main-title mb-0">Operaciones y Actos</h4>
            @if(!empty($actividad))
                <span class="badge bg-primary fs-6">
                    {{ $actividad->nombre }}
                </span>
            @endif
        </div>
    </div>

    @php
        $openListActos = ! $errors->any() && (request()->has('page') || session('success') || session('error'));
    @endphp

    <ul class="nav nav-tabs mb-3" id="actosTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ ! $openListActos ? 'active' : '' }}" id="nuevo-acto-tab" data-bs-toggle="tab" data-bs-target="#tab-nuevo-acto" type="button" role="tab">
                <i class="ti ti-plus me-1"></i> Registrar Nuevo Acto
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $openListActos ? 'active' : '' }}" id="listado-actos-tab" data-bs-toggle="tab" data-bs-target="#tab-listado-actos" type="button" role="tab">
                <i class="ti ti-list me-1"></i> Listado de Actos
                <span class="badge bg-secondary ms-1">{{ $actos->total() }}</span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="actosTabsContent">
        <div class="tab-pane fade {{ ! $openListActos ? 'show active' : '' }}" id="tab-nuevo-acto" role="tabpanel">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Registrar Nuevo Acto</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('atestia.actos.store') }}" id="form-acto">
                        @csrf
                        <input type="hidden" name="apartado" id="input-apartado" value="{{ $apartado }}">
                        <input type="hidden" name="actividad_vulnerable_clave" value="{{ $actividadClave ?? '17-XII-A' }}">

                        @if(!empty($esFedatario))
                        <div class="mb-2">
                            <label class="form-label">Formato UIF / Reporte XML (1 al 10)</label>
                            <select name="subtipo" id="select-subtipo" class="form-select">
                                <option value="">— Sin formato XML específico (ej. Inmueble A-a) —</option>
                                @foreach(($fepCatalogos['formatos'] ?? []) as $slug => $info)
                                    <option value="{{ $slug }}"
                                            data-apartado="{{ $info['apartado'] }}"
                                            data-inciso="{{ $info['inciso'] }}"
                                            {{ old('subtipo') === $slug ? 'selected' : '' }}>
                                        {{ $info['nombre'] }} ({{ $info['apartado'] }}-{{ $info['inciso'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Inciso LFPIORPI <span class="text-danger">*</span></label>
                            <select name="tipo_inciso" id="select-inciso" class="form-select @error('tipo_inciso') is-invalid @enderror" required>
                                @foreach($catalogo as $inciso => $info)
                                    <option value="{{ $inciso }}" {{ old('tipo_inciso') === $inciso ? 'selected' : '' }}>
                                        {{ strtoupper($apartado) }}-{{ $inciso }} · {{ $info['nombre'] }}
                                    </option>
                                @endforeach
                            </select>
                            @error('tipo_inciso')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @else
                        <input type="hidden" name="tipo_inciso" value="a">
                        @if(!empty($actividad?->subactos_json))
                            <div class="mb-2">
                                <label class="form-label">Subtipo de Operación ({{ $actividad->fraccion_ley }})</label>
                                <select name="subtipo" class="form-select">
                                    @foreach($actividad->subactos_json as $subKey => $subInfo)
                                        <option value="{{ $subKey }}">{{ $subInfo['nombre'] ?? $subKey }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        @if(($actividadClave ?? '') === '17-XVI')
                            <div class="mb-2">
                                <label class="form-label">Comisión Cobrada (MXN) — Umbral 4 UMA</label>
                                <input type="number" step="0.01" min="0" name="monto_comision" class="form-control" value="{{ old('monto_comision', 0) }}">
                            </div>
                        @endif
                        @endif
                        <div class="mb-2">
                            <label class="form-label">Compareciente / Cliente <span class="text-danger">*</span></label>
                            <select name="cliente_id" id="select-cliente" class="form-select @error('cliente_id') is-invalid @enderror" required>
                                <option value="">— Seleccionar cliente —</option>
                                @foreach($clientes as $c)
                                    <option value="{{ $c->id }}"
                                            data-tipo="{{ $c->tipo }}"
                                            data-nombre="{{ $c->nombre_razon_social }}"
                                            {{ old('cliente_id') === $c->id ? 'selected' : '' }}>
                                        {{ $c->nombre_razon_social }} ({{ $c->tipo }})
                                    </option>
                                @endforeach
                            </select>
                            @error('cliente_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Rol en el Acto <span class="text-danger">*</span></label>
                            <select name="rol_parte" class="form-select">
                                @foreach(['adquirente' => 'Adquirente', 'enajenante' => 'Enajenante', 'otorgante' => 'Otorgante', 'socio' => 'Socio', 'deudor' => 'Deudor', 'acreedor' => 'Acreedor'] as $val => $lbl)
                                    <option value="{{ $val }}" {{ old('rol_parte', 'adquirente') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label">Instrumento No.</label>
                                <input type="text" name="instrumento_no" class="form-control" value="{{ old('instrumento_no') }}" placeholder="Ej. 14,520">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label">Fecha Otorgamiento <span class="text-danger">*</span></label>
                                <input type="date" name="fecha_otorgamiento" class="form-control @error('fecha_otorgamiento') is-invalid @enderror" value="{{ old('fecha_otorgamiento', date('Y-m-d')) }}" required>
                                @error('fecha_otorgamiento')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="row" id="monto-base-row">
                            <div class="col-6 mb-2">
                                <label class="form-label">Precio / Monto (MXN)</label>
                                <input type="number" step="0.01" min="0" name="valor_precio" id="input-valor-precio" class="form-control @error('valor_precio') is-invalid @enderror" value="{{ old('valor_precio') }}">
                                @error('valor_precio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label">Valor Catastral (MXN)</label>
                                <input type="number" step="0.01" min="0" name="valor_catastral" class="form-control" value="{{ old('valor_catastral', '0') }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contribuciones y Accesorios (se excluyen de umbral)</label>
                            <input type="number" step="0.01" min="0" name="contribuciones_accesorios" class="form-control" value="{{ old('contribuciones_accesorios', '0') }}">
                        </div>

                        @include('atestia.actos.partials.sat_campos_dinamicos')
                        @if(!empty($esFedatario))
                            @include('atestia.actos.partials.fep_formatos')
                        @endif

                        <button type="submit" class="btn btn-primary w-100">Guardar, Evaluar y Generar XML</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="tab-pane fade {{ $openListActos ? 'show active' : '' }}" id="tab-listado-actos" role="tabpanel">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Listado de Actos</h5></div>
                <div class="card-body table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Instrumento</th>
                                <th>Tipo / Formato</th>
                                <th>Fecha</th>
                                <th>UMAs</th>
                                <th>Estado</th>
                                <th>Acciones, XML y Pagos</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($actos as $acto)
                                @php
                                    $badgeClass = match($acto->estado) {
                                        'bloqueado_efectivo' => 'bg-danger',
                                        'confirmado'         => 'bg-success',
                                        'avisado'            => 'bg-primary',
                                        'evaluado'           => 'bg-info text-dark',
                                        default              => 'bg-secondary',
                                    };
                                @endphp
                                <tr>
                                    <td>{{ $acto->instrumento_no ?? 'S/N' }}</td>
                                    <td>
                                        <div>{{ $acto->apartado }}-{{ $acto->tipo_inciso }}</div>
                                        @if($acto->subtipo)
                                            <small class="text-muted">{{ $acto->subtipo }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $acto->fecha_otorgamiento?->format('Y-m-d') }}</td>
                                    <td>
                                        <strong>{{ number_format($acto->valor_en_umas, 2) }}</strong>
                                        <div class="text-muted f-s-11">${{ number_format($acto->uma_valor_aplicado, 2) }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $badgeClass }}">{{ $acto->estado }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                            @if(! $acto->excepcion_art27_bis && $acto->estado !== 'bloqueado_efectivo' && ($acto->xml_generado || ($acto->subtipo && array_key_exists($acto->subtipo, $fepCatalogos['formatos'] ?? []))))
                                                <a href="{{ route('atestia.actos.xml', $acto->id) }}" class="btn btn-xs btn-outline-dark" title="Descargar XML UIF">
                                                    <i class="ti ti-file-code"></i> XML
                                                </a>
                                            @endif
                                            @if(in_array($acto->estado, ['borrador', 'evaluado']))
                                                <form method="POST" action="{{ route('atestia.actos.confirm', $acto->id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-xs btn-success">Confirmar</button>
                                                </form>
                                            @endif
                                            <button type="button" class="btn btn-xs btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#pago-form-{{ $acto->id }}">
                                                + Pago
                                            </button>
                                        </div>
                                        <div class="collapse mt-1" id="pago-form-{{ $acto->id }}">
                                            <form method="POST" action="{{ route('atestia.actos.pagos.store', $acto->id) }}" class="p-2 border rounded bg-light">
                                                @csrf
                                                <div class="row g-1">
                                                    <div class="col-6">
                                                        <select name="forma" class="form-select form-select-sm">
                                                            <option value="transferencia">Transferencia</option>
                                                            <option value="cheque_caja">Cheque Caja</option>
                                                            <option value="efectivo">Efectivo</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-6">
                                                        <input type="number" step="0.01" min="0.01" name="monto" class="form-control form-control-sm" placeholder="Monto" required>
                                                    </div>
                                                    <div class="col-7">
                                                        <input type="hidden" name="fecha" value="{{ date('Y-m-d') }}">
                                                        <input type="text" name="comprobante_ref" class="form-control form-control-sm" placeholder="Referencia / Comprobante">
                                                    </div>
                                                    <div class="col-5">
                                                        <button type="submit" class="btn btn-sm btn-primary w-100">Guardar</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    {{ $actos->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const subtipoSel = document.getElementById('select-subtipo');
    const incisoSel = document.getElementById('select-inciso');
    const apartadoInp = document.getElementById('input-apartado');
    const generalBox = document.getElementById('fep-general-box');
    const sections = document.querySelectorAll('.fep-section');
    const tplPersona = document.getElementById('tpl-persona-inner');
    let itemCounter = 0;

    function hydratePersonaBlocks(container) {
        container.querySelectorAll('.fep-persona-block').forEach(block => {
            if (block.dataset.hydrated) return;
            const prefix = block.dataset.prefix;
            const html = tplPersona.innerHTML.replaceAll('__PREFIX__', prefix);
            block.innerHTML = html;
            block.dataset.hydrated = '1';

            const tpSel = block.querySelector('.fep-tp-select');
            const pf = block.querySelector('.fep-tp-pf');
            const pm = block.querySelector('.fep-tp-pm');
            const fid = block.querySelector('.fep-tp-fid');

            const syncTp = () => {
                const v = tpSel.value;
                pf.style.display = v === 'PF' ? 'flex' : 'none';
                pm.style.display = v === 'PM' ? 'flex' : 'none';
                fid.style.display = v === 'FID' ? 'flex' : 'none';
                pf.querySelectorAll('input,select').forEach(el => el.disabled = (v !== 'PF'));
                pm.querySelectorAll('input,select').forEach(el => el.disabled = (v !== 'PM'));
                fid.querySelectorAll('input,select').forEach(el => el.disabled = (v !== 'FID'));
            };
            tpSel.addEventListener('change', syncTp);
            syncTp();
        });
    }

    function syncFormato() {
        const val = subtipoSel.value;
        const opt = subtipoSel.options[subtipoSel.selectedIndex];
        if (val && opt.dataset.inciso) {
            if (incisoSel.querySelector(`option[value="${opt.dataset.inciso}"]`)) {
                incisoSel.value = opt.dataset.inciso;
            }
            if (opt.dataset.apartado) {
                apartadoInp.value = opt.dataset.apartado;
            }
        }

        generalBox.style.display = val ? 'block' : 'none';
        generalBox.querySelectorAll('input,select').forEach(el => el.disabled = !val);

        sections.forEach(sec => {
            const active = sec.dataset.formato === val;
            sec.style.display = active ? 'block' : 'none';
            sec.querySelectorAll('input,select,textarea').forEach(el => {
                if (!active) {
                    el.disabled = true;
                } else {
                    el.disabled = false;
                }
            });
            if (active) {
                hydratePersonaBlocks(sec);
            }
        });
    }

    document.addEventListener('click', function (e) {
        const addBtn = e.target.closest('.fep-add-btn');
        if (addBtn) {
            const target = document.querySelector(addBtn.dataset.target);
            const tpl = document.querySelector(addBtn.dataset.tpl);
            if (!target || !tpl) return;
            const idx = itemCounter++;
            let html = tpl.innerHTML.replaceAll('__IDX__', idx);
            if (addBtn.dataset.prefix) {
                html = html.replaceAll('__PREFIX__', addBtn.dataset.prefix);
            }
            const wrap = document.createElement('div');
            wrap.innerHTML = html.trim();
            const node = wrap.firstElementChild;
            target.appendChild(node);
            hydratePersonaBlocks(node);
        }

        const rmBtn = e.target.closest('.fep-rm-btn');
        if (rmBtn) {
            rmBtn.closest('.fep-item')?.remove();
        }
    });

    // Precargar <persona_aviso> desde el cliente seleccionado (si es PF)
    const clienteSel = document.getElementById('select-cliente');
    clienteSel?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt || opt.dataset.tipo !== 'PF') return;
        const parts = (opt.dataset.nombre || '').trim().split(/\s+/);
        const paNom = document.getElementById('pa_nombre');
        const paPat = document.getElementById('pa_paterno');
        const paMat = document.getElementById('pa_materno');
        if (paNom && !paNom.value && parts.length >= 1) {
            if (parts.length >= 3) {
                paMat.value = parts.pop();
                paPat.value = parts.pop();
                paNom.value = parts.join(' ');
            } else if (parts.length === 2) {
                paNom.value = parts[0];
                paPat.value = parts[1];
            } else {
                paNom.value = parts[0];
            }
        }
    });

    subtipoSel.addEventListener('change', syncFormato);
    syncFormato();
});
</script>
@endsection
