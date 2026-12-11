@if(!empty($actividad?->tooltips_json))
    <div class="alert alert-light border mb-3">
        <div class="fw-bold mb-1"><i class="ti ti-info-circle me-1 text-primary"></i> Guía Rápida SAT ({{ $actividad->nombre }})</div>
        <div class="d-flex flex-wrap gap-2">
            @foreach($actividad->tooltips_json as $tipKey => $tipText)
                <span class="badge bg-light text-dark border"
                      tabindex="0"
                      data-bs-toggle="tooltip"
                      data-bs-placement="top"
                      data-bs-trigger="hover focus click"
                      title="{{ $tipText }}"
                      style="cursor: pointer;">
                    <i class="ti ti-help-circle me-1 text-primary"></i>{{ str_replace('_', ' ', ucfirst($tipKey)) }}
                </span>
            @endforeach
        </div>
    </div>
@endif

@if(($actividadClave ?? '') === '17-V')
    <div class="card border-info mb-3">
        <div class="card-body py-2">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="es_primera_venta" value="1" id="chk-primera-venta" {{ old('es_primera_venta') ? 'checked' : '' }}>
                <label class="form-check-label" for="chk-primera-venta">
                    Es primera venta de inmueble
                </label>
            </div>
            <div class="form-check mt-1">
                <input class="form-check-input" type="checkbox" name="excepcion_art27_bis" value="1" id="chk-art27bis" {{ old('excepcion_art27_bis') ? 'checked' : '' }}>
                <label class="form-check-label" for="chk-art27bis"
                       data-bs-toggle="tooltip"
                       title="{{ $actividad->tooltips_json['excepcion_27bis'] ?? 'Exento de aviso si hay recursos de banca de desarrollo/organismo de vivienda y 100% vía Sistema Financiero.' }}">
                    Excepción Art. 27 Bis fr. III (Banca de desarrollo / organismo de vivienda + 100% vía Sistema Financiero)
                    <i class="ti ti-help-circle text-info"></i>
                </label>
            </div>
        </div>
    </div>
@endif

@if(!empty($satCampos) && $satCampos->isNotEmpty())
    <div class="accordion mb-3" id="accordionSatCampos">
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSatCampos">
                    <i class="ti ti-file-spreadsheet me-2"></i>
                    Campos Oficiales Formato SAT
                </button>
            </h2>
            <div id="collapseSatCampos" class="accordion-collapse collapse" data-bs-parent="#accordionSatCampos">
                <div class="accordion-body">
                    <ul class="nav nav-pills mb-3" role="tablist">
                        @foreach($satCampos as $hoja => $campos)
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $loop->first ? 'active' : '' }}"
                                        data-bs-toggle="pill"
                                        data-bs-target="#sat-hoja-{{ \Illuminate\Support\Str::slug($hoja) }}"
                                        type="button">
                                    {{ $hoja }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    <div class="tab-content">
                        @php
                            $sectionTitles = [
                                'datos generales',
                                'los campos marcados con (*) son obligatorios.',
                                'acto u operación',
                                'tipo de operación',
                                'datos del o los desarrollos inmobiliarios',
                                'aportación a través de recursos propios',
                                'aportación a través de socios',
                                'aportación a través de terceros',
                                'aportación a través de préstamo financiero',
                                'aportación a través de préstamo no financiero',
                                'aportación a través de finaciamiento bursátil',
                                'aportación numerario',
                                'aportación especie',
                                'persona física',
                                'persona moral',
                                'fideicomiso',
                                'domicilio nacional',
                                'domicilio internacional',
                                'datos del préstamo',
                            ];
                        @endphp
                        @foreach($satCampos as $hoja => $campos)
                            <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="sat-hoja-{{ \Illuminate\Support\Str::slug($hoja) }}">
                                <div class="row">
                                    @foreach($campos as $campo)
                                        @php
                                            $etLower = mb_strtolower(trim($campo->etiqueta), 'UTF-8');
                                            $esSeccionReal = in_array($etLower, $sectionTitles, true)
                                                || str_starts_with($etLower, 'datos de la aportación')
                                                || str_starts_with($etLower, 'datos de contacto')
                                                || str_starts_with($etLower, 'datos del represent')
                                                || str_starts_with($etLower, 'datos del finacimiento');
                                        @endphp
                                        @if($esSeccionReal)
                                            <div class="col-12 mt-2 mb-1">
                                                <h6 class="text-primary border-bottom pb-1 mb-1">{{ $campo->etiqueta }}</h6>
                                            </div>
                                        @else
                                            <div class="col-md-6 mb-2">
                                                <label class="form-label small mb-1">
                                                    {{ $campo->etiqueta }}
                                                    @if($campo->tipo === 'Obligatorio')
                                                        <span class="text-danger">*</span>
                                                    @endif
                                                    @if($campo->tooltip)
                                                        <i class="ti ti-help-circle text-info" data-bs-toggle="tooltip" title="{{ $campo->tooltip }}"></i>
                                                    @endif
                                                </label>
                                                <input type="text"
                                                       name="datos_formato[v_des][{{ $hoja }}][{{ $campo->campo_key }}]"
                                                       class="form-control form-control-sm"
                                                       value="{{ old("datos_formato.v_des.{$hoja}.{$campo->campo_key}") }}"
                                                       placeholder="{{ $campo->tipo === 'Obligatorio' ? '' : (str_contains(strtolower($campo->tipo), 'opcional') ? 'Opcional' : $campo->tipo) }}">
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        if (window.bootstrap && bootstrap.Tooltip) {
            new bootstrap.Tooltip(el, { trigger: 'hover focus click' });
        }
    });

    const chk27 = document.getElementById('chk-art27bis');
    const chkPrimera = document.getElementById('chk-primera-venta');
    if (chk27 && chkPrimera) {
        chk27.addEventListener('change', function () {
            if (this.checked) chkPrimera.checked = true;
        });
    }
});
</script>
@endpush
